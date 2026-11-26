<?php
/**
 * Reads the autoloaded runtime flags.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

defined( 'ABSPATH' ) || exit;

final class Config {

	/**
	 * @return array<string,int>
	 */
	public static function runtime() {
		$stored = get_option( 'ald_runtime', array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( Settings::runtimeFrom( Settings::defaults() ), array_map( 'intval', $stored ) );
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function settings() {
		$stored = get_option( 'ald_settings', array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( Settings::defaults(), $stored );
	}

	/**
	 * @return bool
	 */
	public static function monitoringEnabled() {
		$runtime = self::runtime();
		return ! empty( $runtime['monitoring_enabled'] );
	}
}
