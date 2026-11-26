<?php
/**
 * Makes SQL safe to store and to show to an administrator.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class SqlRedactor {

	/**
	 * Replace literals so a saved statement cannot carry emails, names, or ids.
	 *
	 * @param string $sql Raw SQL.
	 * @return string
	 */
	public static function redact( $sql ) {
		$sql = (string) $sql;
		$sql = str_replace( array( "\r", "\n", "\t" ), ' ', $sql );
		$sql = preg_replace( "/'(?:''|[^'])*'/", "'?'", $sql );
		if ( ! is_string( $sql ) ) {
			return '';
		}
		$sql = preg_replace( '/"(?:\\\\"|[^"])*"/', '"?"', $sql );
		if ( ! is_string( $sql ) ) {
			return '';
		}
		$sql = preg_replace( '/\b\d+(?:\.\d+)?\b/', '?', $sql );
		if ( ! is_string( $sql ) ) {
			return '';
		}
		$sql = preg_replace( '/\s+/', ' ', $sql );
		if ( ! is_string( $sql ) ) {
			return '';
		}
		$sql = trim( $sql );
		if ( strlen( $sql ) > 400 ) {
			$sql = substr( $sql, 0, 400 ) . '...';
		}
		return $sql;
	}

	/**
	 * Fingerprint used only to count repeated shapes.
	 *
	 * @param string $sql Raw SQL.
	 * @return string
	 */
	public static function fingerprint( $sql ) {
		return strtolower( self::redact( $sql ) );
	}
}
