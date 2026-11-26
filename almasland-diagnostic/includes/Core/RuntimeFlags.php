<?php
/**
 * Early-load marker for advanced profiling.
 *
 * The marker is JSON, not PHP, so a torn write cannot become a parse error
 * on every front-end request.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

defined( 'ABSPATH' ) || exit;

final class RuntimeFlags {

	/**
	 * @param string              $directory Storage directory.
	 * @param array<string,mixed> $settings  Sanitized settings.
	 */
	public static function sync( $directory, array $settings ) {
		$directory = rtrim( (string) $directory, '/\\' ) . DIRECTORY_SEPARATOR;
		if ( ! is_dir( $directory ) && function_exists( 'wp_mkdir_p' ) ) {
			wp_mkdir_p( $directory );
		}
		if ( ! is_dir( $directory ) || ! is_writable( $directory ) ) {
			return;
		}

		$advanced = ! empty( $settings['monitoring_enabled'] ) && ! empty( $settings['advanced_profiling'] );
		$payload  = array(
			'monitoring_enabled' => ! empty( $settings['monitoring_enabled'] ),
			'advanced_profiling' => (bool) $advanced,
			'advanced_divisor'   => Settings::intRange(
				isset( $settings['advanced_divisor'] ) ? $settings['advanced_divisor'] : 100,
				20,
				1000,
				100
			),
		);

		$json = json_encode( $payload );
		if ( ! is_string( $json ) ) {
			return;
		}

		$flags = $directory . 'runtime-flags.json';
		file_put_contents( $flags, $json, LOCK_EX );

		$marker = $directory . 'advanced.on';
		if ( $advanced ) {
			file_put_contents( $marker, "on\n", LOCK_EX );
			return;
		}
		if ( is_file( $marker ) ) {
			unlink( $marker );
		}
	}

	/**
	 * @param string $directory Storage directory.
	 * @return array<string,mixed>|null
	 */
	public static function read( $directory ) {
		$path = rtrim( (string) $directory, '/\\' ) . DIRECTORY_SEPARATOR . 'runtime-flags.json';
		if ( ! is_readable( $path ) ) {
			return null;
		}
		$raw = file_get_contents( $path, false, null, 0, 4096 );
		if ( ! is_string( $raw ) || $raw === '' ) {
			return null;
		}
		$data = json_decode( $raw, true );
		return is_array( $data ) ? $data : null;
	}
}
