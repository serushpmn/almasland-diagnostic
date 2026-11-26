<?php
/**
 * Read-only database scan. Exact counts are skipped when a table is large.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Database;

use Almasland\Diagnostic\Integrations\WooCommerceInspector;
use Almasland\Diagnostic\Support\Deadline;

defined( 'ABSPATH' ) || exit;

final class HealthScan {

	/**
	 * @param Deadline $deadline Budget between queries.
	 * @return array<string,mixed>
	 */
	public function scan( Deadline $deadline ) {
		global $wpdb;

		$result = array(
			'available'    => false,
			'error'        => '',
			'prefix'       => $wpdb->prefix,
			'notes'        => array(),
			'total_bytes'  => 0,
			'table_count'  => 0,
			'tables'       => array(),
			'myisam_tables' => array(),
			'largest_bytes' => 0,
			'largest_name' => '',
			'autoload'     => array(
				'available' => false,
				'bytes'     => null,
				'count'     => null,
			),
			'large_options' => array(),
			'large_options_skipped' => false,
			'transients'   => array( 'available' => false, 'count' => null, 'reason' => '' ),
			'revisions'    => array( 'available' => false, 'count' => null, 'reason' => '' ),
			'post_types'   => array(),
			'missing_core_indexes' => array(),
			'indexes_checked' => false,
		);

		if ( $wpdb->dbname === '' ) {
			$result['error'] = 'The database name is not available to WordPress.';
			return $result;
		}

		$previous = $wpdb->suppress_errors( true );
		$like     = $wpdb->esc_like( $wpdb->prefix ) . '%';
		$tables   = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT TABLE_NAME AS table_name, ENGINE AS engine, TABLE_ROWS AS table_rows, DATA_LENGTH AS data_bytes, INDEX_LENGTH AS index_bytes, DATA_FREE AS free_bytes
				FROM information_schema.TABLES
				WHERE TABLE_SCHEMA = %s AND TABLE_NAME LIKE %s',
				$wpdb->dbname,
				$like
			),
			ARRAY_A
		);

		if ( ! is_array( $tables ) || $wpdb->last_error ) {
			$result['error'] = $wpdb->last_error !== '' ? substr( (string) $wpdb->last_error, 0, 180 ) : 'information_schema did not return table sizes.';
			$wpdb->suppress_errors( $previous );
			return $result;
		}

		$summary = TableStats::summarize( $tables );
		$result['available']     = true;
		$result['total_bytes']   = $summary['total_bytes'];
		$result['table_count']   = $summary['table_count'];
		$result['tables']        = $summary['tables'];
		$result['myisam_tables'] = $summary['myisam_tables'];
		$result['largest_bytes'] = $summary['largest_bytes'];
		$result['largest_name']  = $summary['largest_name'];
		if ( $summary['table_count'] > 50 ) {
			$result['notes'][] = 'The table list shows the 50 largest tables. Totals include every table with this site prefix.';
		}
		$result['notes'][] = 'InnoDB row counts from information_schema are estimates, not exact counts. InnoDB free space is not treated as fragmentation.';

		$this->autoload( $result );
		if ( ! $deadline->expired() ) {
			$this->largeOptions( $result, $summary['by_name'] );
		} else {
			$result['large_options_skipped'] = true;
			$result['notes'][] = 'Large-option inspection was skipped because the scan time budget was reached.';
		}
		if ( ! $deadline->expired() ) {
			$this->transients( $result, $summary['by_name'] );
		} else {
			$result['transients']['reason'] = 'Skipped because the scan time budget was reached.';
		}
		if ( ! $deadline->expired() ) {
			$this->posts( $result, $summary['by_name'] );
		} else {
			$result['revisions']['reason'] = 'Skipped because the scan time budget was reached.';
		}
		if ( ! $deadline->expired() ) {
			$this->indexes( $result, $summary['by_name'] );
		} else {
			$result['notes'][] = 'Index inspection was skipped because the scan time budget was reached.';
		}

		$result['woocommerce']    = ( new WooCommerceInspector() )->inspect( $summary['by_name'], $deadline );
		$result['autoload_bytes'] = ! empty( $result['autoload']['available'] ) ? (int) $result['autoload']['bytes'] : 0;
		$wpdb->suppress_errors( $previous );
		return $result;
	}

	/**
	 * @param array<string,mixed> $result Scan result.
	 */
	private function autoload( array &$result ) {
		if ( ! function_exists( 'wp_load_alloptions' ) ) {
			$result['autoload']['reason'] = 'wp_load_alloptions() is not available.';
			return;
		}
		$all = wp_load_alloptions();
		if ( ! is_array( $all ) ) {
			$result['autoload']['reason'] = 'Autoloaded options could not be read.';
			return;
		}
		$bytes = 0;
		foreach ( $all as $value ) {
			$bytes += strlen( is_string( $value ) ? $value : (string) $value );
		}
		$result['autoload'] = array(
			'available' => true,
			'bytes'     => $bytes,
			'count'     => count( $all ),
			'source'    => 'wp_load_alloptions',
		);
	}

	/**
	 * @param array<string,mixed>                $result Scan result.
	 * @param array<string,array<string,mixed>>  $by_name Tables.
	 */
	private function largeOptions( array &$result, array $by_name ) {
		global $wpdb;
		$table = $this->find( $by_name, $wpdb->options );
		$size  = $table === null ? 0 : (int) $table['data_bytes'];
		if ( $size > 33554432 ) {
			$result['large_options_skipped'] = true;
			$result['notes'][] = 'The largest options were not sorted because the options table is over 32 MB. Sorting it would scan the whole table.';
			return;
		}
		$rows = $wpdb->get_results(
			"SELECT option_name, LENGTH(option_value) AS bytes, autoload FROM {$wpdb->options} ORDER BY LENGTH(option_value) DESC LIMIT 15",
			ARRAY_A
		);
		if ( ! is_array( $rows ) || $wpdb->last_error ) {
			$result['large_options_skipped'] = true;
			$result['notes'][] = 'The largest options could not be listed.';
			$wpdb->last_error  = '';
			return;
		}
		$clean = array();
		foreach ( $rows as $row ) {
			$clean[] = array(
				'name'     => (string) $row['option_name'],
				'bytes'    => (int) $row['bytes'],
				'autoload' => (string) $row['autoload'],
			);
		}
		$result['large_options'] = $clean;
	}

	/**
	 * @param array<string,mixed>               $result Scan result.
	 * @param array<string,array<string,mixed>> $by_name Tables.
	 */
	private function transients( array &$result, array $by_name ) {
		global $wpdb;
		$table = $this->find( $by_name, $wpdb->options );
		$size  = $table === null ? 0 : (int) $table['data_bytes'];
		if ( $size > 67108864 ) {
			$result['transients']['reason'] = 'Transient count was skipped because the options table is over 64 MB.';
			return;
		}
		$count = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_%' OR option_name LIKE '\_site\_transient\_%'"
		);
		if ( $wpdb->last_error || ! is_numeric( $count ) ) {
			$result['transients']['reason'] = 'Transient count query failed.';
			$wpdb->last_error               = '';
			return;
		}
		$result['transients'] = array(
			'available' => true,
			'count'     => (int) $count,
			'reason'    => '',
		);
	}

	/**
	 * @param array<string,mixed>               $result Scan result.
	 * @param array<string,array<string,mixed>> $by_name Tables.
	 */
	private function posts( array &$result, array $by_name ) {
		global $wpdb;
		$table = $this->find( $by_name, $wpdb->posts );
		if ( $table === null ) {
			$result['revisions']['reason'] = 'The posts table was not found under this prefix.';
			return;
		}
		$rows = $table['rows_estimate'];
		if ( (int) $table['data_bytes'] > 209715200 || ( $rows !== null && $rows > 200000 ) ) {
			$result['revisions']['reason'] = 'Exact post counts were skipped because the posts table is large. The size shown above is the measurement.';
			return;
		}
		$counts = $wpdb->get_results(
			"SELECT post_type, COUNT(*) AS total FROM {$wpdb->posts} GROUP BY post_type",
			ARRAY_A
		);
		if ( ! is_array( $counts ) || $wpdb->last_error ) {
			$result['revisions']['reason'] = 'Exact post counts failed.';
			$wpdb->last_error              = '';
			return;
		}
		$map = array();
		foreach ( $counts as $count ) {
			$map[ (string) $count['post_type'] ] = (int) $count['total'];
		}
		$result['post_types'] = $map;
		$result['revisions']  = array(
			'available' => true,
			'count'     => isset( $map['revision'] ) ? $map['revision'] : 0,
			'reason'    => '',
		);
	}

	/**
	 * @param array<string,mixed>               $result Scan result.
	 * @param array<string,array<string,mixed>> $by_name Tables.
	 */
	private function indexes( array &$result, array $by_name ) {
		global $wpdb;
		$suffixes = array( 'postmeta', 'usermeta', 'posts', 'options', 'comments', 'commentmeta', 'term_relationships' );
		$names    = array();
		foreach ( $suffixes as $suffix ) {
			$names[] = $wpdb->prefix . $suffix;
		}
		$placeholders = implode( ',', array_fill( 0, count( $names ), '%s' ) );
		$params       = array_merge( array( $wpdb->dbname ), $names );
		$rows         = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT TABLE_NAME AS table_name, INDEX_NAME AS index_name, COLUMN_NAME AS column_name, SEQ_IN_INDEX AS seq_in_index
				FROM information_schema.STATISTICS
				WHERE TABLE_SCHEMA = %s AND TABLE_NAME IN ({$placeholders})",
				$params
			),
			ARRAY_A
		);
		if ( ! is_array( $rows ) || $wpdb->last_error ) {
			$result['notes'][] = 'Index inspection failed: ' . substr( (string) $wpdb->last_error, 0, 160 );
			$wpdb->last_error  = '';
			return;
		}
		$result['indexes_checked']     = true;
		$result['missing_core_indexes'] = IndexAudit::missing( $rows, $by_name, $wpdb->prefix );
	}

	/**
	 * @param array<string,array<string,mixed>> $by_name Tables.
	 * @param string                            $name    Expected table name.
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
