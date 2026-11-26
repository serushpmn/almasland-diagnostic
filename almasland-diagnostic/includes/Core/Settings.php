<?php
/**
 * Settings defaults and sanitization. Pure enough to test without WordPress.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

defined( 'ABSPATH' ) || exit;

final class Settings {

	/**
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'monitoring_enabled'        => 1,
			'sample_divisor'            => 20,
			'skip_heartbeat'            => 1,
			'advanced_profiling'        => 0,
			'advanced_divisor'          => 100,
			'slow_ms'                   => 50,
			'retention_days'            => 30,
			'delete_data_on_uninstall'  => 0,
			'pagespeed_api_key'         => '',
		);
	}

	/**
	 * Keys read on the front end. Kept small and autoloaded.
	 *
	 * @param array<string,mixed> $settings Full settings.
	 * @return array<string,int>
	 */
	public static function runtimeFrom( array $settings ) {
		return array(
			'monitoring_enabled' => ! empty( $settings['monitoring_enabled'] ) ? 1 : 0,
			'sample_divisor'     => self::intRange( isset( $settings['sample_divisor'] ) ? $settings['sample_divisor'] : 20, 1, 500, 20 ),
			'skip_heartbeat'     => ! empty( $settings['skip_heartbeat'] ) ? 1 : 0,
			'advanced_profiling' => ! empty( $settings['advanced_profiling'] ) ? 1 : 0,
			'advanced_divisor'   => self::intRange( isset( $settings['advanced_divisor'] ) ? $settings['advanced_divisor'] : 100, 20, 1000, 100 ),
			'slow_ms'            => self::intRange( isset( $settings['slow_ms'] ) ? $settings['slow_ms'] : 50, 10, 5000, 50 ),
			'retention_days'     => self::intRange( isset( $settings['retention_days'] ) ? $settings['retention_days'] : 30, 1, 3650, 30 ),
		);
	}

	/**
	 * @param mixed $input Raw option value.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$source   = is_array( $input ) ? $input : array();

		$clean                         = $defaults;
		$clean['monitoring_enabled']   = self::boolish( isset( $source['monitoring_enabled'] ) ? $source['monitoring_enabled'] : 0 );
		$clean['sample_divisor']       = self::intRange( isset( $source['sample_divisor'] ) ? $source['sample_divisor'] : 20, 1, 500, 20 );
		$clean['skip_heartbeat']       = self::boolish( isset( $source['skip_heartbeat'] ) ? $source['skip_heartbeat'] : 0 );
		$clean['advanced_divisor']     = self::intRange( isset( $source['advanced_divisor'] ) ? $source['advanced_divisor'] : 100, 20, 1000, 100 );
		$clean['slow_ms']              = self::intRange( isset( $source['slow_ms'] ) ? $source['slow_ms'] : 50, 10, 5000, 50 );
		$clean['retention_days']       = self::retentionDays( $source );
		$clean['delete_data_on_uninstall'] = self::boolish( isset( $source['delete_data_on_uninstall'] ) ? $source['delete_data_on_uninstall'] : 0 );
		$clean['pagespeed_api_key']    = self::resolveApiKey( $source );

		$wants_advanced = self::boolish( isset( $source['advanced_profiling'] ) ? $source['advanced_profiling'] : 0 ) === 1;
		$confirmed      = isset( $source['advanced_confirm'] ) && (string) $source['advanced_confirm'] === '1';
		$was_on         = false;
		if ( function_exists( 'get_option' ) ) {
			$previous = get_option( 'ald_settings', array() );
			$was_on   = is_array( $previous ) && ! empty( $previous['advanced_profiling'] );
		}
		if ( $wants_advanced && ! $was_on && ! $confirmed ) {
			$clean['advanced_profiling'] = 0;
			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error(
					'ald_settings',
					'ald_advanced_confirm',
					__( 'Advanced profiling stayed off because the overhead confirmation was not checked.', 'almasland-diagnostic' )
				);
			}
		} else {
			$clean['advanced_profiling'] = $wants_advanced ? 1 : 0;
		}

		if ( empty( $clean['monitoring_enabled'] ) ) {
			$clean['advanced_profiling'] = 0;
		}

		if ( function_exists( 'update_option' ) ) {
			update_option( 'ald_runtime', self::runtimeFrom( $clean ), true );
		}
		if ( defined( 'ALD_PATH' ) ) {
			RuntimeFlags::sync( ALD_PATH . 'storage/', $clean );
		}

		return $clean;
	}

	/**
	 * @param array<string,mixed> $source Posted settings.
	 * @return int
	 */
	public static function retentionDays( array $source ) {
		$preset = isset( $source['retention_preset'] ) ? (string) $source['retention_preset'] : '30';
		if ( $preset === '7' || $preset === '30' || $preset === '90' ) {
			return (int) $preset;
		}
		return self::intRange( isset( $source['retention_custom'] ) ? $source['retention_custom'] : 30, 1, 3650, 30 );
	}

	/**
	 * @param mixed $value Raw value.
	 * @return int 1 or 0.
	 */
	public static function boolish( $value ) {
		if ( $value === true || $value === 1 || $value === '1' || $value === 'yes' || $value === 'on' ) {
			return 1;
		}
		return 0;
	}

	/**
	 * @param mixed $value   Raw number.
	 * @param int   $min     Inclusive minimum.
	 * @param int   $max     Inclusive maximum.
	 * @param int   $default Fallback.
	 * @return int
	 */
	public static function intRange( $value, $min, $max, $default ) {
		if ( ! is_numeric( $value ) ) {
			return (int) $default;
		}
		$int = (int) $value;
		if ( $int < $min ) {
			return (int) $min;
		}
		if ( $int > $max ) {
			return (int) $max;
		}
		return $int;
	}

	/**
	 * Empty input keeps the stored key. "Clear" removes it. Invalid input keeps the stored key.
	 *
	 * @param array<string,mixed> $source Posted settings.
	 * @return string
	 */
	public static function resolveApiKey( array $source ) {
		$existing = '';
		if ( function_exists( 'get_option' ) ) {
			$previous = get_option( 'ald_settings', array() );
			if ( is_array( $previous ) && isset( $previous['pagespeed_api_key'] ) && is_string( $previous['pagespeed_api_key'] ) ) {
				$existing = $previous['pagespeed_api_key'];
			}
		}

		if ( self::boolish( isset( $source['pagespeed_clear_key'] ) ? $source['pagespeed_clear_key'] : 0 ) === 1 ) {
			return '';
		}

		$posted = isset( $source['pagespeed_api_key'] ) && is_string( $source['pagespeed_api_key'] ) ? trim( $source['pagespeed_api_key'] ) : '';
		if ( $posted === '' ) {
			return $existing;
		}
		if ( ! preg_match( '/^[A-Za-z0-9_\-]{8,128}$/', $posted ) ) {
			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error(
					'ald_settings',
					'ald_pagespeed_key',
					__( 'The PageSpeed API key was rejected. Use 8–128 letters, numbers, underscores, or hyphens. The saved key was left unchanged.', 'almasland-diagnostic' )
				);
			}
			return $existing;
		}
		return $posted;
	}
}
