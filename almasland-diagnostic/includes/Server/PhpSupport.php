<?php
/**
 * PHP version support, based on published php.net dates.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Server;

defined( 'ABSPATH' ) || exit;

final class PhpSupport {

	/**
	 * Security-support end dates, inclusive. Newer versions are reported as unlisted.
	 *
	 * @return array<string,string>
	 */
	public static function calendar() {
		return array(
			'7.4' => '2022-11-28',
			'8.0' => '2023-11-26',
			'8.1' => '2025-12-31',
			'8.2' => '2026-12-31',
			'8.3' => '2027-12-31',
			'8.4' => '2028-12-31',
			'8.5' => '2029-12-31',
		);
	}

	/**
	 * @param string $version PHP version string.
	 * @param string $today   Date Y-m-d used for the comparison.
	 * @return array{status:string,branch:string,eol:string,days_remaining:int|null}
	 */
	public static function assess( $version, $today ) {
		$branch = self::branch( $version );
		if ( $branch === '' ) {
			return array(
				'status'          => 'invalid',
				'branch'          => '',
				'eol'             => '',
				'days_remaining'  => null,
			);
		}

		$calendar = self::calendar();
		if ( ! isset( $calendar[ $branch ] ) ) {
			if ( version_compare( $branch . '.0', '8.5.0', '>' ) ) {
				return array(
					'status'         => 'unlisted',
					'branch'         => $branch,
					'eol'            => '',
					'days_remaining' => null,
				);
			}
			return array(
				'status'         => 'eol',
				'branch'         => $branch,
				'eol'            => '',
				'days_remaining' => null,
			);
		}

		$eol  = $calendar[ $branch ];
		$days = self::daysBetween( $today, $eol );
		if ( $days < 0 ) {
			$status = 'eol';
		} elseif ( $days <= 90 ) {
			$status = 'ending_soon';
		} else {
			$status = 'supported';
		}
		return array(
			'status'         => $status,
			'branch'         => $branch,
			'eol'            => $eol,
			'days_remaining' => $days,
		);
	}

	/**
	 * @param string $version Version.
	 * @return string Major.minor, or empty.
	 */
	public static function branch( $version ) {
		if ( ! is_string( $version ) || ! preg_match( '/^(\d+)\.(\d+)/', $version, $match ) ) {
			return '';
		}
		return $match[1] . '.' . $match[2];
	}

	/**
	 * @param string $today Y-m-d.
	 * @param string $eol   Y-m-d.
	 * @return int Days until eol. Negative when past.
	 */
	private static function daysBetween( $today, $eol ) {
		$from = strtotime( $today . ' 00:00:00 UTC' );
		$to   = strtotime( $eol . ' 00:00:00 UTC' );
		if ( $from === false || $to === false ) {
			return 0;
		}
		return (int) floor( ( $to - $from ) / 86400 );
	}
}
