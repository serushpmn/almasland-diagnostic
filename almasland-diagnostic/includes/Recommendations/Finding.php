<?php
/**
 * Validates a finding so a rule cannot omit evidence.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Recommendations;

defined( 'ABSPATH' ) || exit;

final class Finding {

	/**
	 * @param array<string,mixed> $args Finding fields.
	 * @return array<string,mixed>
	 */
	public static function make( array $args ) {
		$required = array( 'issue_id', 'category', 'score_category', 'title', 'severity', 'description', 'why_it_matters', 'evidence', 'root_cause', 'confidence', 'impact', 'recommendation', 'fix_safety', 'subject', 'score_impact' );
		foreach ( $required as $key ) {
			if ( ! array_key_exists( $key, $args ) ) {
				throw new \InvalidArgumentException( 'Finding is missing ' . $key );
			}
		}
		if ( ! in_array( $args['severity'], array( 'critical', 'warning', 'notice', 'info' ), true ) ) {
			throw new \InvalidArgumentException( 'Finding severity is not recognized.' );
		}
		if ( ! in_array( $args['confidence'], array( 'high', 'medium', 'low' ), true ) ) {
			throw new \InvalidArgumentException( 'Finding confidence is not recognized.' );
		}
		if ( ! in_array( $args['fix_safety'], array( 'safe_diagnostic', 'admin_maintenance', 'hosting_required' ), true ) ) {
			throw new \InvalidArgumentException( 'Finding fix safety is not recognized.' );
		}
		if ( ! is_array( $args['evidence'] ) || $args['evidence'] === array() ) {
			throw new \InvalidArgumentException( 'Finding evidence is required.' );
		}
		if ( ! in_array( $args['score_category'], array( 'server', 'database', 'performance', 'security' ), true ) ) {
			throw new \InvalidArgumentException( 'Finding score category is not recognized.' );
		}
		$args['issue_id'] = substr( (string) $args['issue_id'], 0, 64 );
		$args['score_impact'] = max( 0, (int) $args['score_impact'] );
		if ( ! isset( $args['additional_information'] ) ) {
			$args['additional_information'] = '';
		}
		return $args;
	}
}
