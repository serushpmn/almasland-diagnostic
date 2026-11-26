<?php
/**
 * Scores are deductions from findings. Missing categories stay null.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Reports;

defined( 'ABSPATH' ) || exit;

final class ScoreCalculator {

	/**
	 * @return array<string,int>
	 */
	public static function weights() {
		return array(
			'performance' => 35,
			'database'    => 25,
			'server'      => 25,
			'security'    => 15,
		);
	}

	/**
	 * @param int|null $score Score, or null when unavailable.
	 * @return string
	 */
	public static function label( $score ) {
		if ( $score === null ) {
			return 'Not available';
		}
		$score = (int) $score;
		if ( $score >= 90 ) {
			return 'Excellent';
		}
		if ( $score >= 75 ) {
			return 'Good';
		}
		if ( $score >= 60 ) {
			return 'Fair';
		}
		if ( $score >= 40 ) {
			return 'Poor';
		}
		return 'Critical';
	}

	/**
	 * @param array<string,mixed>            $available Availability flags and reasons.
	 * @param array<int,array<string,mixed>> $findings  Findings.
	 * @return array<string,mixed>
	 */
	public function calculate( array $available, array $findings ) {
		$impacts    = array(
			'performance' => 0,
			'database'    => 0,
			'server'      => 0,
			'security'    => 0,
		);
		$deductions = array();
		$critical   = 0;
		$warnings   = 0;

		foreach ( $findings as $finding ) {
			if ( ! is_array( $finding ) ) {
				continue;
			}
			if ( isset( $finding['severity'] ) && $finding['severity'] === 'critical' ) {
				$critical++;
			}
			if ( isset( $finding['severity'] ) && $finding['severity'] === 'warning' ) {
				$warnings++;
			}
			$bucket = isset( $finding['score_category'] ) ? (string) $finding['score_category'] : '';
			if ( ! isset( $impacts[ $bucket ] ) || empty( $available[ $bucket ] ) ) {
				continue;
			}
			$impact = isset( $finding['score_impact'] ) ? (int) $finding['score_impact'] : 0;
			if ( $impact <= 0 ) {
				continue;
			}
			$impacts[ $bucket ] += $impact;
			$deductions[]        = array(
				'category' => $bucket,
				'issue_id' => isset( $finding['issue_id'] ) ? (string) $finding['issue_id'] : '',
				'impact'   => $impact,
				'title'    => isset( $finding['title'] ) ? (string) $finding['title'] : '',
			);
		}

		$scores      = array();
		$unavailable = array();
		foreach ( array_keys( $impacts ) as $bucket ) {
			if ( empty( $available[ $bucket ] ) ) {
				$scores[ $bucket ]      = null;
				$unavailable[ $bucket ] = isset( $available['reasons'][ $bucket ] ) ? (string) $available['reasons'][ $bucket ] : 'Not available';
				continue;
			}
			$scores[ $bucket ] = max( 0, 100 - $impacts[ $bucket ] );
		}

		$weight_total = 0;
		$weighted     = 0.0;
		$coverage     = array();
		foreach ( self::weights() as $bucket => $weight ) {
			if ( $scores[ $bucket ] === null ) {
				continue;
			}
			$weight_total += $weight;
			$weighted     += $scores[ $bucket ] * $weight;
			$coverage[]    = $bucket;
		}

		return array(
			'overall'        => $weight_total > 0 ? (int) round( $weighted / $weight_total ) : null,
			'performance'    => $scores['performance'],
			'database'       => $scores['database'],
			'security'       => $scores['security'],
			'server'         => $scores['server'],
			'critical_count' => $critical,
			'warning_count'  => $warnings,
			'deductions'     => $deductions,
			'unavailable'    => $unavailable,
			'coverage'       => $coverage,
			'weights'        => self::weights(),
			'note'           => 'Scores start at 100 and subtract finding impacts. A score uses only categories that were measured. 100 means no deductions in those categories, not that the shop is fast.',
		);
	}
}
