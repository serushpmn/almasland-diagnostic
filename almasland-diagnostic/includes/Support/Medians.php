<?php
/**
 * Small numeric summaries over samples already loaded into PHP.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class Medians {

	/**
	 * @param array<int,mixed> $values Numbers. Nulls are ignored.
	 * @return float|null
	 */
	public static function median( array $values ) {
		$nums = self::numbers( $values );
		$count = count( $nums );
		if ( $count === 0 ) {
			return null;
		}
		sort( $nums, SORT_NUMERIC );
		$mid = intdiv( $count, 2 );
		if ( $count % 2 === 1 ) {
			return (float) $nums[ $mid ];
		}
		return ( (float) $nums[ $mid - 1 ] + (float) $nums[ $mid ] ) / 2;
	}

	/**
	 * Nearest-rank percentile. $percentile is 0–100.
	 *
	 * @param array<int,mixed> $values     Sample values.
	 * @param float            $percentile Percentile from 0 to 100.
	 * @return float|null
	 */
	public static function percentile( array $values, $percentile ) {
		$nums = self::numbers( $values );
		$count = count( $nums );
		if ( $count === 0 ) {
			return null;
		}
		sort( $nums, SORT_NUMERIC );
		$rank = (int) ceil( ( max( 0, min( 100, (float) $percentile ) ) / 100 ) * $count );
		$rank = max( 1, min( $count, $rank ) );
		return (float) $nums[ $rank - 1 ];
	}

	/**
	 * @param array<int,mixed> $values Raw values.
	 * @return array<int,float>
	 */
	private static function numbers( array $values ) {
		$nums = array();
		foreach ( $values as $value ) {
			if ( is_int( $value ) || is_float( $value ) || ( is_string( $value ) && is_numeric( $value ) ) ) {
				$nums[] = (float) $value;
			}
		}
		return $nums;
	}
}
