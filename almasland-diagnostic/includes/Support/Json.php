<?php
/**
 * JSON helpers that work with or without WordPress.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class Json {

	/**
	 * @param mixed $data JSON-serializable value.
	 * @return string
	 */
	public static function encode( $data ) {
		$flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
		if ( function_exists( 'wp_json_encode' ) ) {
			$json = wp_json_encode( $data, $flags );
		} else {
			$json = json_encode( $data, $flags );
		}
		return is_string( $json ) ? $json : '{}';
	}

	/**
	 * @param mixed $json Raw JSON.
	 * @return array<mixed>
	 */
	public static function decode( $json ) {
		if ( ! is_string( $json ) || $json === '' ) {
			return array();
		}
		$data = json_decode( $json, true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Shrink a summary until it fits the history column.
	 *
	 * @param array<string,mixed> $data  Summary.
	 * @param int                 $limit Maximum bytes.
	 * @return string
	 */
	public static function encodeLimited( array $data, $limit = 30000 ) {
		$json = self::encode( $data );
		if ( strlen( $json ) <= $limit ) {
			return $json;
		}
		unset( $data['slowest_queries'], $data['duplicates'] );
		$data['truncated_for_storage'] = true;
		$json = self::encode( $data );
		if ( strlen( $json ) <= $limit ) {
			return $json;
		}
		$data['components'] = array();
		$data['http_hosts'] = array();
		$data['note']       = 'Summary was too large to store. Totals were kept when present.';
		return self::encode( $data );
	}
}
