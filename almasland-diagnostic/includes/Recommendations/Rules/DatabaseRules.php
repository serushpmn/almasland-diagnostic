<?php
/**
 * Findings from a read-only database scan.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Recommendations\Rules;

use Almasland\Diagnostic\Recommendations\Finding;
use Almasland\Diagnostic\Support\Bytes;

defined( 'ABSPATH' ) || exit;

final class DatabaseRules {

	/**
	 * @param array<string,mixed> $database Scan payload.
	 * @return array<int,array<string,mixed>>
	 */
	public function evaluate( array $database ) {
		if ( empty( $database['available'] ) ) {
			return array();
		}
		$findings = array();
		foreach ( array( 'autoload', 'myisam', 'indexes', 'largeTables', 'revisions', 'transients', 'sessions', 'queue' ) as $method ) {
			$finding = $this->$method( $database );
			if ( $finding !== null ) {
				$findings[] = $finding;
			}
		}
		return $findings;
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function autoload( array $database ) {
		$autoload = isset( $database['autoload'] ) && is_array( $database['autoload'] ) ? $database['autoload'] : array();
		if ( empty( $autoload['available'] ) || ! isset( $autoload['bytes'] ) || ! is_numeric( $autoload['bytes'] ) ) {
			return null;
		}
		$bytes = (int) $autoload['bytes'];
		if ( $bytes < 500000 ) {
			return null;
		}
		if ( $bytes >= 3000000 ) {
			$severity = 'critical';
			$impact   = 35;
		} elseif ( $bytes >= 1000000 ) {
			$severity = 'warning';
			$impact   = 20;
		} else {
			$severity = 'notice';
			$impact   = 8;
		}
		$options = isset( $database['large_options'] ) && is_array( $database['large_options'] ) ? array_slice( $database['large_options'], 0, 8 ) : array();
		return Finding::make(
			array(
				'issue_id'       => 'db.autoload.size',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'Autoloaded options are ' . Bytes::format( $bytes ),
				'severity'       => $severity,
				'description'    => 'WordPress loaded ' . (int) $autoload['count'] . ' autoloaded options, totaling ' . $bytes . ' bytes of option values.',
				'why_it_matters' => 'Every front-end and admin request unserializes this payload before the page does its own work.',
				'evidence'       => array(
					'bytes'          => $bytes,
					'option_count'   => (int) $autoload['count'],
					'source'         => 'wp_load_alloptions',
					'largest_options'=> $options,
				),
				'root_cause'     => 'One or more options are marked to load on every request. The largest names are listed as evidence. Their values were not copied.',
				'confidence'     => 'high',
				'impact'         => 'Higher memory and bootstrap time on every request. This does not by itself prove these options are the main cause of a slow page.',
				'recommendation' => 'Review the largest autoloaded option names. Changing autoload flags is a maintenance change with a backup, and this plugin will not change them.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'options',
				'score_impact'   => $impact,
				'additional_information' => ! empty( $database['large_options_skipped'] ) ? 'The options table was too large to sort individual option sizes safely.' : '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function myisam( array $database ) {
		$tables = isset( $database['myisam_tables'] ) && is_array( $database['myisam_tables'] ) ? $database['myisam_tables'] : array();
		if ( $tables === array() ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'db.engine.myisam',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'MyISAM tables are still in use',
				'severity'       => 'warning',
				'description'    => count( $tables ) . ' MyISAM table(s) are at least 1 MB.',
				'why_it_matters' => 'MyISAM locks the whole table for writes and does not recover the way InnoDB does.',
				'evidence'       => array( 'tables' => array_slice( $tables, 0, 20 ) ),
				'root_cause'     => 'These tables were created with the MyISAM engine. Overhead bytes, when shown, are meaningful for MyISAM only.',
				'confidence'     => 'high',
				'impact'         => 'Writes can block reads on those tables.',
				'recommendation' => 'Converting a table to InnoDB is a maintenance operation that needs a backup and a lock window. This plugin will not alter engines or run OPTIMIZE.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'MyISAM',
				'score_impact'   => 12,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function indexes( array $database ) {
		if ( empty( $database['indexes_checked'] ) ) {
			return null;
		}
		$missing = isset( $database['missing_core_indexes'] ) && is_array( $database['missing_core_indexes'] ) ? $database['missing_core_indexes'] : array();
		if ( $missing === array() ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'db.index.core_missing',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'A stock WordPress index was not found',
				'severity'       => 'warning',
				'description'    => 'At least one core table has no index whose first column is the column WordPress normally indexes.',
				'why_it_matters' => 'Queries that filter on that column can scan more rows than they should.',
				'evidence'       => array(
					'missing' => $missing,
					'method'  => 'information_schema.STATISTICS first-column match',
				),
				'root_cause'     => 'The expected index is absent or does not start with the expected column. This check does not prove a specific query is slow.',
				'confidence'     => 'high',
				'impact'         => 'List and meta lookups on the affected table can be slower than on a stock schema.',
				'recommendation' => 'Restore the missing index during a maintenance window after a backup. This plugin will not add indexes.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'indexes',
				'score_impact'   => 15,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function largeTables( array $database ) {
		$largest = isset( $database['largest_bytes'] ) ? (int) $database['largest_bytes'] : 0;
		if ( $largest < 1073741824 ) {
			return null;
		}
		$big = array();
		if ( isset( $database['tables'] ) && is_array( $database['tables'] ) ) {
			foreach ( $database['tables'] as $table ) {
				if ( is_array( $table ) && isset( $table['total_bytes'] ) && (int) $table['total_bytes'] >= 1073741824 ) {
					$big[] = array(
						'name'  => $table['name'],
						'bytes' => (int) $table['total_bytes'],
					);
				}
			}
		}
		if ( $largest >= 5368709120 ) {
			$severity = 'warning';
			$impact   = 20;
		} elseif ( $largest >= 2147483648 ) {
			$severity = 'warning';
			$impact   = 12;
		} else {
			$severity = 'notice';
			$impact   = 6;
		}
		return Finding::make(
			array(
				'issue_id'       => 'db.table.large',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'A database table is over 1 GB',
				'severity'       => $severity,
				'description'    => 'The largest table with this site prefix is ' . Bytes::format( $largest ) . '.',
				'why_it_matters' => 'Large tables make backups, alters, and some admin reports slower. Size alone does not prove that table is why the storefront is slow.',
				'evidence'       => array(
					'largest_name'  => isset( $database['largest_name'] ) ? $database['largest_name'] : '',
					'largest_bytes' => $largest,
					'tables_over_1gb' => $big,
				),
				'root_cause'     => 'The table has grown. The scan does not attribute the growth to a plugin.',
				'confidence'     => 'high',
				'impact'         => 'Maintenance and unindexed lookups on this table cost more as it grows.',
				'recommendation' => 'Identify what is being retained (orders, logs, sessions, analytics) before deleting anything. This plugin does not delete rows.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => isset( $database['largest_name'] ) ? (string) $database['largest_name'] : '',
				'score_impact'   => $impact,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function revisions( array $database ) {
		$revisions = isset( $database['revisions'] ) && is_array( $database['revisions'] ) ? $database['revisions'] : array();
		if ( empty( $revisions['available'] ) || ! isset( $revisions['count'] ) ) {
			return null;
		}
		$count = (int) $revisions['count'];
		if ( $count < 5000 ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'db.posts.revisions',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'Post revisions are ' . $count,
				'severity'       => $count >= 20000 ? 'warning' : 'notice',
				'description'    => 'The posts table contains ' . $count . ' revision rows.',
				'why_it_matters' => 'Revisions increase backup size. They are not automatically the cause of slow front-end queries.',
				'evidence'       => array( 'revision_count' => $count ),
				'root_cause'     => 'WordPress stored an edit history. No plugin was singled out.',
				'confidence'     => 'high',
				'impact'         => 'Larger posts table and slower content exports.',
				'recommendation' => 'Limit future revisions in wp-config.php if you want fewer of them. Deleting old revisions is maintenance and needs a backup. This plugin will not delete them.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'revision',
				'score_impact'   => $count >= 20000 ? 10 : 6,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function transients( array $database ) {
		$transients = isset( $database['transients'] ) && is_array( $database['transients'] ) ? $database['transients'] : array();
		if ( empty( $transients['available'] ) || ! isset( $transients['count'] ) ) {
			return null;
		}
		$count = (int) $transients['count'];
		if ( $count < 10000 ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'db.options.transients',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'Transient rows are ' . $count,
				'severity'       => $count >= 50000 ? 'warning' : 'notice',
				'description'    => 'The options table contains ' . $count . ' transient rows, including site transients.',
				'why_it_matters' => 'Expired transients that are never cleaned make the options table larger. The count includes transients that are still valid.',
				'evidence'       => array( 'transient_rows' => $count ),
				'root_cause'     => 'Plugins and WordPress stored temporary values in the options table. Expired rows were not separated by this count.',
				'confidence'     => 'medium',
				'impact'         => 'A larger options table makes some maintenance queries slower.',
				'recommendation' => 'Cleaning expired transients is safe only with a backup and a tool that deletes expired rows, not all transients. This plugin will not delete them.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'transients',
				'score_impact'   => $count >= 50000 ? 10 : 6,
				'additional_information' => 'The count is all transient option names, not only expired ones.',
			)
		);
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function sessions( array $database ) {
		$woo = isset( $database['woocommerce'] ) && is_array( $database['woocommerce'] ) ? $database['woocommerce'] : array();
		if ( empty( $woo['active'] ) || ! isset( $woo['sessions_bytes'] ) || ! is_numeric( $woo['sessions_bytes'] ) ) {
			return null;
		}
		$bytes = (int) $woo['sessions_bytes'];
		if ( $bytes < 209715200 ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'db.woocommerce.sessions',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'WooCommerce sessions table is ' . Bytes::format( $bytes ),
				'severity'       => 'warning',
				'description'    => 'The WooCommerce sessions table is using ' . $bytes . ' bytes.',
				'why_it_matters' => 'Session rows are temporary. A table this large usually means they are not expiring, and cart lookups get heavier.',
				'evidence'       => array( 'sessions_bytes' => $bytes ),
				'root_cause'     => 'Session rows have accumulated. This scan did not read session contents.',
				'confidence'     => 'medium',
				'impact'         => 'Cart and session reads can get slower, and backups get larger.',
				'recommendation' => 'Use WooCommerce’s own session cleanup, or ask the host to clear expired sessions during maintenance. This plugin will not delete session rows.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'woocommerce_sessions',
				'score_impact'   => $bytes >= 524288000 ? 20 : 12,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @return array<string,mixed>|null
	 */
	private function queue( array $database ) {
		$woo = isset( $database['woocommerce'] ) && is_array( $database['woocommerce'] ) ? $database['woocommerce'] : array();
		$queue = isset( $woo['queue'] ) && is_array( $woo['queue'] ) ? $woo['queue'] : array();
		if ( empty( $queue['available'] ) || empty( $queue['counts_are_exact'] ) || ! is_array( isset( $queue['counts'] ) ? $queue['counts'] : null ) ) {
			return null;
		}
		$failed  = isset( $queue['counts']['failed'] ) ? (int) $queue['counts']['failed'] : 0;
		$overdue = isset( $queue['overdue_pending'] ) && is_numeric( $queue['overdue_pending'] ) ? (int) $queue['overdue_pending'] : null;
		if ( $failed < 50 && ( $overdue === null || $overdue < 25 ) ) {
			return null;
		}
		$severity = ( $failed >= 200 || ( $overdue !== null && $overdue >= 100 ) ) ? 'warning' : 'warning';
		return Finding::make(
			array(
				'issue_id'       => 'db.actionscheduler.backlog',
				'category'       => 'database',
				'score_category' => 'database',
				'title'          => 'Action Scheduler has a backlog',
				'severity'       => $severity,
				'description'    => 'Failed actions: ' . $failed . '. Overdue pending actions: ' . ( $overdue === null ? 'not available' : (string) $overdue ) . '.',
				'why_it_matters' => 'A stuck WooCommerce queue delays emails, webhooks, and stock updates. It is background work, not the same thing as a slow product page.',
				'evidence'       => array(
					'counts'          => $queue['counts'],
					'overdue_pending' => $overdue,
					'exact'           => true,
				),
				'root_cause'     => 'Scheduled actions are failing or their run time has passed. The originating plugin is not identified by the status count.',
				'confidence'     => 'high',
				'impact'         => 'Delayed store tasks and extra work each time the queue runner starts.',
				'recommendation' => 'Open WooCommerce > Status > Scheduled Actions and inspect the failed hook names. This plugin will not run, cancel, or reschedule them.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'actionscheduler_actions',
				'score_impact'   => 12,
				'additional_information' => '',
			)
		);
	}
}
