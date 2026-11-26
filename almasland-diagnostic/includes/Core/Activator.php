<?php
/**
 * Activation creates tables and default options. It does not scan the site.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

use Almasland\Diagnostic\Monitoring\Maintenance;
use Almasland\Diagnostic\Storage\Schema;

defined( 'ABSPATH' ) || exit;

final class Activator {

	public static function activate() {
		if ( PHP_VERSION_ID < 70400 ) {
			wp_die(
				esc_html__( 'Almasland Diagnostic requires PHP 7.4 or newer. PHP 7.4 is already end of life; upgrading the host is strongly recommended.', 'almasland-diagnostic' )
			);
		}

		global $wp_version;
		if ( isset( $wp_version ) && version_compare( (string) $wp_version, '5.8', '<' ) ) {
			wp_die(
				esc_html__( 'Almasland Diagnostic requires WordPress 5.8 or newer.', 'almasland-diagnostic' )
			);
		}

		if ( defined( 'ALD_PATH' ) ) {
			$storage = ALD_PATH . 'storage';
			if ( ! is_dir( $storage ) ) {
				wp_mkdir_p( $storage );
			}
		}

		Schema::install();

		if ( get_option( 'ald_settings', null ) === null ) {
			add_option( 'ald_settings', Settings::defaults(), '', 'no' );
		}
		if ( get_option( 'ald_runtime', null ) === null ) {
			add_option( 'ald_runtime', Settings::runtimeFrom( Settings::defaults() ), '', 'yes' );
		}

		$settings = get_option( 'ald_settings', Settings::defaults() );
		if ( ! is_array( $settings ) ) {
			$settings = Settings::defaults();
		}
		if ( defined( 'ALD_PATH' ) ) {
			RuntimeFlags::sync( ALD_PATH . 'storage/', $settings );
		}

		Maintenance::schedule();
	}

	/**
	 * @param \WP_Site $site New site.
	 */
	public static function onNewSite( $site ) {
		if ( ! is_object( $site ) || empty( $site->blog_id ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		Schema::install();
		if ( get_option( 'ald_runtime', null ) === null ) {
			add_option( 'ald_runtime', Settings::runtimeFrom( Settings::defaults() ), '', 'yes' );
		}
		restore_current_blog();
	}
}
