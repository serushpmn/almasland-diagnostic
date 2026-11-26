<?php
/**
 * One administrator-started scan. It does not run during normal front-end requests.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Reports;

use Almasland\Diagnostic\Cron\CronInspector;
use Almasland\Diagnostic\Database\HealthScan;
use Almasland\Diagnostic\Performance\PerformanceAggregator;
use Almasland\Diagnostic\Recommendations\Engine;
use Almasland\Diagnostic\Server\EnvironmentProbe;
use Almasland\Diagnostic\Storage\FindingRepository;
use Almasland\Diagnostic\Storage\RequestRepository;
use Almasland\Diagnostic\Storage\ScoreRepository;
use Almasland\Diagnostic\Storage\SnapshotRepository;
use Almasland\Diagnostic\Support\Deadline;

defined( 'ABSPATH' ) || exit;

final class ScanRunner {

	/**
	 * @return array<string,mixed>
	 */
	public function run() {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 30 );
		}

		$deadline    = new Deadline( 12 );
		$environment = ( new EnvironmentProbe() )->collect();
		$database    = ( new HealthScan() )->scan( $deadline );
		$cron        = ( new CronInspector() )->inspect();
		$rows        = ( new RequestRepository() )->recentMeasured( 200 );
		$performance = PerformanceAggregator::summarize( $rows );

		$environment['woocommerce']     = class_exists( 'WooCommerce' );
		$environment['observed_memory'] = array(
			'samples'     => isset( $performance['latency_sample_count'] ) ? (int) $performance['latency_sample_count'] : 0,
			'median_peak' => isset( $performance['median_peak_memory'] ) ? $performance['median_peak_memory'] : null,
			'max_peak'    => isset( $performance['max_peak_memory'] ) ? $performance['max_peak_memory'] : null,
		);

		$context  = array(
			'environment' => $environment,
			'database'    => $database,
			'performance' => $performance,
			'cron'        => $cron,
		);
		$findings = ( new Engine() )->evaluate( $context );
		$score    = $this->score( $environment, $database, $performance, $findings );

		if ( ! empty( $database['available'] ) ) {
			( new SnapshotRepository() )->insert( $database );
		}
		( new FindingRepository() )->sync( $findings, $this->categories( $database, $cron ) );
		( new ScoreRepository() )->insert( $score );

		return array(
			'score'    => $score,
			'findings' => $findings,
			'database' => ! empty( $database['available'] ),
		);
	}

	/**
	 * @param array<string,mixed>            $environment Probe.
	 * @param array<string,mixed>            $database    Scan.
	 * @param array<string,mixed>            $performance Aggregate.
	 * @param array<int,array<string,mixed>> $findings    Findings.
	 * @return array<string,mixed>
	 */
	private function score( array $environment, array $database, array $performance, array $findings ) {
		$latency = isset( $performance['latency_sample_count'] ) ? (int) $performance['latency_sample_count'] : 0;
		$available = array(
			'server'      => ! empty( $environment['php_version'] ),
			'database'    => ! empty( $database['available'] ),
			'performance' => $latency >= 5,
			'security'    => false,
			'reasons'     => array(
				'server'      => 'PHP version could not be read.',
				'database'    => ! empty( $database['error'] ) ? (string) $database['error'] : 'The database scan did not return table data.',
				'performance' => 'Fewer than 5 unprofiled sampled requests are stored, so a performance score would not be reliable.',
				'security'    => 'Security monitoring is not active in this version. Visitor IPs and access logs are not collected, so no security score is calculated.',
			),
		);
		return ( new ScoreCalculator() )->calculate( $available, $findings );
	}

	/**
	 * @param array<string,mixed> $database Scan.
	 * @param array<string,mixed> $cron     Cron inspection.
	 * @return array<int,string>
	 */
	private function categories( array $database, array $cron ) {
		$categories = array( 'server', 'performance' );
		if ( ! empty( $database['available'] ) ) {
			$categories[] = 'database';
		}
		if ( ! empty( $cron['available'] ) ) {
			$categories[] = 'cron';
		}
		return $categories;
	}
}
