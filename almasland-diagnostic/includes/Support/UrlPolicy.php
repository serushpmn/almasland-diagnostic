<?php
/**
 * Rejects speed-test targets that are not this site.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class UrlPolicy {

	/**
	 * @param string $url          Absolute URL to fetch.
	 * @param string $expectedHost Hostname of the WordPress home URL.
	 * @return bool
	 */
	public static function isHttpUrlOnHost( $url, $expectedHost ) {
		$parts = self::parse( (string) $url );
		if ( ! is_array( $parts ) ) {
			return false;
		}
		$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
		$host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
		if ( $scheme !== 'http' && $scheme !== 'https' ) {
			return false;
		}
		if ( $host === '' || strtolower( (string) $expectedHost ) !== $host ) {
			return false;
		}
		return true;
	}

	/**
	 * @param string $url URL.
	 * @return array<string,mixed>|null
	 */
	public static function parse( $url ) {
		if ( function_exists( 'wp_parse_url' ) ) {
			$parsed = wp_parse_url( $url );
			return is_array( $parsed ) ? $parsed : null;
		}
		$parsed = parse_url( $url );
		return is_array( $parsed ) ? $parsed : null;
	}
}
