<?php
/**
 * Decides, at plugin load, whether this request should capture queries.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

defined( 'ABSPATH' ) || exit;

final class QueryLogGate {

	/**
	 * @param string $storage Directory that holds advanced.on and runtime-flags.json.
	 */
	public static function maybeStart( $storage ) {
		$storage = rtrim( (string) $storage, '/\\' ) . DIRECTORY_SEPARATOR;
		if ( ! is_file( $storage . 'advanced.on' ) ) {
			return;
		}

		$action = ( isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ) ? $_REQUEST['action'] : '';
		if ( $action === 'heartbeat' || strpos( $action, 'ald_' ) === 0 ) {
			return;
		}

		$raw = file_get_contents( $storage . 'runtime-flags.json', false, null, 0, 4096 );
		if ( ! is_string( $raw ) ) {
			return;
		}
		$flags = json_decode( $raw, true );
		if ( ! is_array( $flags ) || empty( $flags['monitoring_enabled'] ) || empty( $flags['advanced_profiling'] ) ) {
			return;
		}

		$divisor = isset( $flags['advanced_divisor'] ) ? (int) $flags['advanced_divisor'] : 100;
		if ( $divisor < 20 ) {
			$divisor = 20;
		}
		if ( $divisor > 1000 ) {
			$divisor = 1000;
		}
		if ( mt_rand( 1, $divisor ) !== 1 ) {
			return;
		}

		$preexisting = defined( 'SAVEQUERIES' );
		if ( $preexisting && ! SAVEQUERIES ) {
			return;
		}
		if ( ! $preexisting ) {
			define( 'SAVEQUERIES', true );
		}

		$scope = $preexisting ? 'full' : 'after_plugin_load';
		QueryCapture::start( $scope, $preexisting, self::roots() );
	}

	/**
	 * @return array<string,string>
	 */
	private static function roots() {
		$theme_root = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR . '/themes' : '';
		if ( function_exists( 'get_theme_root' ) ) {
			$theme_root = (string) get_theme_root();
		}
		return array(
			'self'    => defined( 'ALD_PATH' ) ? ALD_PATH : '',
			'plugins' => defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : '',
			'mu'      => defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : '',
			'content' => defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : '',
			'themes'  => $theme_root,
		);
	}
}
