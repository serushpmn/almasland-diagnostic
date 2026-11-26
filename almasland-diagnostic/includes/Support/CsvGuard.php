<?php
/**
 * Stops spreadsheet formula injection in exported cells.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class CsvGuard {

	/**
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function cell( $value ) {
		if ( $value === null ) {
			return '';
		}
		if ( is_bool( $value ) ) {
			$value = $value ? '1' : '0';
		} elseif ( is_array( $value ) ) {
			$value = Json::encode( $value );
		} else {
			$value = (string) $value;
		}
		if ( $value !== '' && preg_match( '/^[=+\-@\t\r]/', $value ) ) {
			return "'" . $value;
		}
		return $value;
	}
}
