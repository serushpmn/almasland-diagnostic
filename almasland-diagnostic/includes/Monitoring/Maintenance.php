<?php
/**
 * Daily retention. Deletes in batches so one cron run cannot lock a large table for long.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Monitoring;

use Almasland\Diagnostic\Core\Config;
use Almasland\Diagnostic\Storage\Retention;
use Almasland\Diagnostic\Storage\Schema;

defined( 'ABSPATH' ) || exit;

final class Maintenance {

	const HOOK = 'ald_daily_maintenance';

	public function register() {
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	public function run() {
		$runtime = Config::runtime();
		$days    = isset( $runtime['retention_days'] ) ? (int) $runtime['retention_days'] : 30;
		$cutoff  = Retention::cutoff( $days, time() );

		$this->deleteOlderThan( 'requests', $cutoff );
		$this->deleteOlderThan( 'snapshots', $cutoff );
		$this->deleteOlderThan( 'scores', $cutoff );
		$this->deleteOlderThan( 'speed', $cutoff );
		$this->deleteResolvedFindings( $cutoff );

		$this->trimToCap( 'requests', Retention::MAX_REQUEST_ROWS );
		$this->trimToCap( 'snapshots', Retention::MAX_SNAPSHOT_ROWS );
		$this->trimToCap( 'scores', Retention::MAX_SCORE_ROWS );
		$this->trimToCap( 'speed', Retention::MAX_SPEED_ROWS );
	}

	/**
	 * @param string $key    Table key.
	 * @param string $cutoff GMT datetime.
	 */
	private function deleteOlderThan( $key, $cutoff ) {
		global $wpdb;
		$table = Schema::table( $key );
		if ( $table === '' ) {
			return;
		}
		for ( $pass = 0; $pass < 5; $pass++ ) {
			$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s LIMIT 1000", $cutoff ) );
			if ( ! is_int( $deleted ) || $deleted < 1000 ) {
				return;
			}
		}
	}

	/**
	 * @param string $cutoff GMT datetime.
	 */
	private function deleteResolvedFindings( $cutoff ) {
		global $wpdb;
		$table = Schema::table( 'findings' );
		if ( $table === '' ) {
			return;
		}
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE status = 'resolved' AND last_seen < %s LIMIT 1000",
				$cutoff
			)
		);
	}

	/**
	 * @param string $key Table key.
	 * @param int    $cap Newest rows to keep.
	 */
	private function trimToCap( $key, $cap ) {
		global $wpdb;
		$table = Schema::table( $key );
		if ( $table === '' ) {
			return;
		}
		$max = $wpdb->get_var( "SELECT MAX(id) FROM {$table}" );
		if ( ! is_numeric( $max ) ) {
			return;
		}
		$cut = (int) $max - (int) $cap;
		if ( $cut <= 0 ) {
			return;
		}
		for ( $pass = 0; $pass < 10; $pass++ ) {
			$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id < %d LIMIT 2000", $cut ) );
			if ( ! is_int( $deleted ) || $deleted < 2000 ) {
				return;
			}
		}
	}
}
