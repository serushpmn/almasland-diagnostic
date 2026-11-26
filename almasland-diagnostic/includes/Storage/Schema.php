<?php
/**
 * Custom table definitions.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

defined( 'ABSPATH' ) || exit;

final class Schema {

	/**
	 * @return array<string,string>
	 */
	public static function names() {
		global $wpdb;
		$prefix = $wpdb->prefix;
		return array(
			'requests'  => $prefix . 'ald_requests',
			'findings'  => $prefix . 'ald_findings',
			'snapshots' => $prefix . 'ald_snapshots',
			'scores'    => $prefix . 'ald_scores',
			'speed'     => $prefix . 'ald_speed_tests',
		);
	}

	/**
	 * @param string $key Table key.
	 * @return string
	 */
	public static function table( $key ) {
		$names = self::names();
		if ( ! isset( $names[ $key ] ) ) {
			return '';
		}
		$table = $names[ $key ];
		if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $table ) ) {
			return '';
		}
		return $table;
	}

	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset   = $wpdb->get_charset_collate();
		$requests  = self::table( 'requests' );
		$findings  = self::table( 'findings' );
		$snapshots = self::table( 'snapshots' );
		$scores    = self::table( 'scores' );
		$speed     = self::table( 'speed' );

		$sql = array();

		$sql[] = "CREATE TABLE {$requests} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			request_type varchar(20) NOT NULL DEFAULT '',
			duration_ms decimal(12,3) NOT NULL DEFAULT 0.000,
			query_time_ms decimal(12,3) NULL,
			query_count int(10) unsigned NULL,
			slow_query_count int(10) unsigned NULL,
			peak_memory_bytes bigint(20) unsigned NOT NULL DEFAULT 0,
			memory_limit_bytes bigint(20) NOT NULL DEFAULT 0,
			http_time_ms decimal(12,3) NULL,
			http_request_count int(10) unsigned NULL,
			http_failure_count int(10) unsigned NULL,
			is_woocommerce tinyint(1) NOT NULL DEFAULT 0,
			wc_context varchar(32) NOT NULL DEFAULT '',
			is_self tinyint(1) NOT NULL DEFAULT 0,
			profiled tinyint(1) NOT NULL DEFAULT 0,
			query_log_scope varchar(32) NOT NULL DEFAULT '',
			url_path varchar(191) NOT NULL DEFAULT '',
			collector_ms decimal(12,3) NOT NULL DEFAULT 0.000,
			summary longtext NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY self_id (is_self, id),
			KEY profiled_id (profiled, id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$findings} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			issue_key varchar(64) NOT NULL DEFAULT '',
			category varchar(32) NOT NULL DEFAULT '',
			score_category varchar(32) NOT NULL DEFAULT '',
			severity varchar(16) NOT NULL DEFAULT '',
			title varchar(191) NOT NULL DEFAULT '',
			score_impact smallint(5) unsigned NOT NULL DEFAULT 0,
			status varchar(16) NOT NULL DEFAULT 'open',
			occurrence_count int(10) unsigned NOT NULL DEFAULT 1,
			first_seen datetime NOT NULL,
			last_seen datetime NOT NULL,
			details longtext NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY issue_key (issue_key),
			KEY status_category (status, category)
		) {$charset};";

		$sql[] = "CREATE TABLE {$snapshots} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			total_bytes bigint(20) unsigned NOT NULL DEFAULT 0,
			table_count int(10) unsigned NOT NULL DEFAULT 0,
			autoload_bytes bigint(20) unsigned NOT NULL DEFAULT 0,
			payload longtext NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) {$charset};";

		$sql[] = "CREATE TABLE {$scores} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			overall_score tinyint(3) unsigned NULL,
			performance_score tinyint(3) unsigned NULL,
			database_score tinyint(3) unsigned NULL,
			security_score tinyint(3) unsigned NULL,
			server_score tinyint(3) unsigned NULL,
			critical_count int(10) unsigned NOT NULL DEFAULT 0,
			warning_count int(10) unsigned NOT NULL DEFAULT 0,
			evidence longtext NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) {$charset};";

		$sql[] = "CREATE TABLE {$speed} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			test_type varchar(20) NOT NULL DEFAULT '',
			strategy varchar(10) NOT NULL DEFAULT '',
			target_path varchar(191) NOT NULL DEFAULT '',
			http_status smallint(5) unsigned NULL,
			duration_ms decimal(12,3) NULL,
			body_bytes int(10) unsigned NULL,
			lab_score smallint(5) unsigned NULL,
			metrics longtext NULL,
			error_message varchar(191) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) {$charset};";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}

		update_option( 'ald_schema_version', ALD_DB_VERSION, true );
	}
}
