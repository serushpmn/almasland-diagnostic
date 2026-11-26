<?php
/**
 * Byte and ini-size conversions.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class Bytes {

	/**
	 * Convert a php.ini size to bytes. -1 means unlimited.
	 *
	 * @param mixed $value Ini value.
	 * @return int|null
	 */
	public static function fromIni( $value ) {
		if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
			return null;
		}
		$value = trim( (string) $value );
		if ( $value === '' ) {
			return null;
		}
		if ( $value === '-1' ) {
			return -1;
		}
		$unit   = strtolower( substr( $value, -1 ) );
		$number = (float) $value;
		if ( $unit === 'g' ) {
			return (int) round( $number * 1073741824 );
		}
		if ( $unit === 'm' ) {
			return (int) round( $number * 1048576 );
		}
		if ( $unit === 'k' ) {
			return (int) round( $number * 1024 );
		}
		return (int) round( $number );
	}

	/**
	 * @param int|float|null $bytes Byte count.
	 * @return string
	 */
	public static function format( $bytes ) {
		if ( $bytes === null ) {
			return 'Not available';
		}
		$bytes = (float) $bytes;
		if ( $bytes < 0 ) {
			return 'Unlimited';
		}
		$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
		$index = 0;
		while ( $bytes >= 1024 && $index < count( $units ) - 1 ) {
			$bytes /= 1024;
			$index++;
		}
		$precision = $index === 0 ? 0 : 1;
		return number_format( $bytes, $precision ) . ' ' . $units[ $index ];
	}
}
