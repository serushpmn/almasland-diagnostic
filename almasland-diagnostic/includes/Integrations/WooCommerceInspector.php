<?php
/**
 * WooCommerce storage facts. HPOS and legacy tables are both reported when present.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Integrations;

use Almasland\Diagnostic\Support\Deadline;

defined( 'ABSPATH' ) || exit;

final class WooCommerceInspector {

	/**
	 * @param array<string,array<string,mixed>> $by_name  Tables from the schema scan.
	 * @param Deadline                          $deadline Time budget.
	 * @return array<string,mixed>
	 */
	public function inspect( array $by_name, Deadline $deadline ) {
		global $wpdb;

		$active = class_exists( 'WooCommerce' );
		$hpos   = 'unavailable';
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			$hpos = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? 'enabled' : 'disabled';
		}
		$sync_option = get_option( 'woocommerce_custom_orders_table_data_sync_enabled', null );
		if ( $sync_option === 'yes' ) {
			$sync = true;
		} elseif ( $sync_option === 'no' ) {
			$sync = false;
		} else {
			$sync = null;
		}

		$suffixes = array(
			'woocommerce_sessions',
			'woocommerce_order_items',
			'woocommerce_order_itemmeta',
			'wc_orders',
			'wc_order_addresses',
			'wc_order_operational_data',
			'wc_orders_meta',
			'wc_product_meta_lookup',
			'wc_order_stats',
			'wc_order_product_lookup',
			'actionscheduler_actions',
			'actionscheduler_logs',
		);
		$tables = array();
		foreach ( $suffixes as $suffix ) {
			$found = $this->find( $by_name, $wpdb->prefix . $suffix );
			if ( $found !== null ) {
				$tables[] = array(
					'suffix'        => $suffix,
					'name'          => $found['name'],
					'engine'        => $found['engine'],
					'total_bytes'   => $found['total_bytes'],
					'rows_estimate' => $found['rows_estimate'],
				);
			}
		}

		$sessions = $this->find( $by_name, $wpdb->prefix . 'woocommerce_sessions' );
		$actions  = $this->find( $by_name, $wpdb->prefix . 'actionscheduler_actions' );
		$queue    = array(
			'available'        => false,
			'counts'           => array(),
			'counts_are_exact' => false,
			'overdue_pending'  => null,
			'reason'           => $active ? 'Action Scheduler tables were not found.' : 'WooCommerce is not active.',
		);
		if ( $actions !== null && $deadline->expired() ) {
			$queue['reason'] = 'Action Scheduler counts were skipped because the scan time budget was reached.';
		} elseif ( $actions !== null ) {
			$queue = $this->queue( $actions );
		}

		return array(
			'active'         => $active,
			'version'        => defined( 'WC_VERSION' ) ? WC_VERSION : '',
			'hpos'           => $hpos,
			'hpos_sync'      => $sync,
			'tables'         => $tables,
			'sessions_bytes' => $sessions === null ? null : (int) $sessions['total_bytes'],
			'queue'          => $queue,
		);
	}

	/**
	 * @param array<string,mixed> $table Action Scheduler table stats.
	 * @return array<string,mixed>
	 */
	private function queue( array $table ) {
		global $wpdb;
		$rows = $table['rows_estimate'];
		if ( $rows !== null && $rows > 100000 ) {
			return array(
				'available'        => false,
				'counts'           => array(),
				'counts_are_exact' => false,
				'overdue_pending'  => null,
				'reason'           => 'Exact Action Scheduler counts were skipped because the table estimate is over 100,000 rows.',
			);
		}

		$name     = (string) $table['name'];
		if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $name ) ) {
			return array(
				'available'        => false,
				'counts'           => array(),
				'counts_are_exact' => false,
				'overdue_pending'  => null,
				'reason'           => 'Action Scheduler table name was not queried because it contained unexpected characters.',
			);
		}

		$previous = $wpdb->suppress_errors( true );
		$grouped  = $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM `{$name}` GROUP BY status", ARRAY_A );
		$error    = (string) $wpdb->last_error;
		$overdue  = null;
		if ( $error === '' ) {
			$overdue = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM `{$name}` WHERE status = %s AND scheduled_date_gmt > '1000-01-01 00:00:00' AND scheduled_date_gmt < %s",
					'pending',
					gmdate( 'Y-m-d H:i:s' )
				)
			);
			if ( $wpdb->last_error !== '' ) {
				$overdue = null;
				$error   = (string) $wpdb->last_error;
			}
		}
		$wpdb->suppress_errors( $previous );

		if ( $error !== '' || ! is_array( $grouped ) ) {
			return array(
				'available'        => false,
				'counts'           => array(),
				'counts_are_exact' => false,
				'overdue_pending'  => null,
				'reason'           => 'Action Scheduler counts failed: ' . substr( $error, 0, 160 ),
			);
		}

		$counts = array();
		foreach ( $grouped as $row ) {
			$counts[ (string) $row['status'] ] = (int) $row['total'];
		}
		return array(
			'available'        => true,
			'counts'           => $counts,
			'counts_are_exact' => true,
			'overdue_pending'  => is_numeric( $overdue ) ? (int) $overdue : null,
			'reason'           => '',
		);
	}

	/**
	 * @param array<string,array<string,mixed>> $by_name Tables.
	 * @param string                            $name    Expected name.
	 * @return array<string,mixed>|null
	 */
	private function find( array $by_name, $name ) {
		if ( isset( $by_name[ $name ] ) ) {
			return $by_name[ $name ];
		}
		$needle = strtolower( (string) $name );
		foreach ( $by_name as $table_name => $meta ) {
			if ( strtolower( (string) $table_name ) === $needle ) {
				return $meta;
			}
		}
		return null;
	}
}
