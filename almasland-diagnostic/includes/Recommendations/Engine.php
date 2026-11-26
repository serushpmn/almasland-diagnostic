<?php
/**
 * Runs the rule classes.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Recommendations;

use Almasland\Diagnostic\Recommendations\Rules\BackgroundRules;
use Almasland\Diagnostic\Recommendations\Rules\DatabaseRules;
use Almasland\Diagnostic\Recommendations\Rules\EnvironmentRules;
use Almasland\Diagnostic\Recommendations\Rules\PerformanceRules;

defined( 'ABSPATH' ) || exit;

final class Engine {

	/**
	 * @param array<string,mixed> $context Scan context.
	 * @return array<int,array<string,mixed>>
	 */
	public function evaluate( array $context ) {
		$findings = ( new EnvironmentRules() )->evaluate( isset( $context['environment'] ) && is_array( $context['environment'] ) ? $context['environment'] : array() );
		if ( ! empty( $context['database']['available'] ) && is_array( $context['database'] ) ) {
			$findings = array_merge( $findings, ( new DatabaseRules() )->evaluate( $context['database'] ) );
		}
		$findings = array_merge(
			$findings,
			( new PerformanceRules() )->evaluate( isset( $context['performance'] ) && is_array( $context['performance'] ) ? $context['performance'] : array() )
		);
		$findings = array_merge(
			$findings,
			( new BackgroundRules() )->evaluate( isset( $context['cron'] ) && is_array( $context['cron'] ) ? $context['cron'] : array() )
		);
		return $findings;
	}
}
