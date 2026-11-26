<?php
/**
 * Uninstall. History is kept unless the site option says otherwise.
 *
 * @package AlmaslandDiagnostic
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clear the maintenance event. Drop data only when this site opted in.
 */
function ald_uninstall_current_site() {
	wp_clear_scheduled_hook( 'ald_daily_maintenance' );

	$settings = get_option( 'ald_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;

	$suffixes = array(
		'ald_requests',
		'ald_findings',
		'ald_snapshots',
		'ald_scores',
		'ald_speed_tests',
	);

	foreach ( $suffixes as $suffix ) {
		$table = $wpdb->prefix . $suffix;
		if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $table ) ) {
			continue;
		}
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	delete_option( 'ald_settings' );
	delete_option( 'ald_runtime' );
	delete_option( 'ald_schema_version' );
	delete_metadata( 'user', 0, 'ald_welcome_dismissed', '', true );

	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ald\_%' OR option_name LIKE '\_transient\_timeout\_ald\_%'"
	);
}

if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 500,
		)
	);
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		ald_uninstall_current_site();
		restore_current_blog();
	}
} else {
	ald_uninstall_current_site();
}
