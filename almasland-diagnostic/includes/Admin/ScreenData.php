<?php
/**
 * View data for diagnostic screens.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Admin;

use Almasland\Diagnostic\Core\Config;
use Almasland\Diagnostic\Core\RuntimeFlags;
use Almasland\Diagnostic\Cron\CronInspector;
use Almasland\Diagnostic\Performance\PerformanceAggregator;
use Almasland\Diagnostic\Server\DatabaseServerProbe;
use Almasland\Diagnostic\Server\EnvironmentProbe;
use Almasland\Diagnostic\Storage\FindingRepository;
use Almasland\Diagnostic\Storage\RequestRepository;
use Almasland\Diagnostic\Storage\ScoreRepository;
use Almasland\Diagnostic\Storage\SnapshotRepository;
use Almasland\Diagnostic\Storage\SpeedTestRepository;

defined( 'ABSPATH' ) || exit;

final class ScreenData {

	/**
	 * @param string $page Page slug.
	 * @return array<string,mixed>
	 */
	public static function build( $page ) {
		$builders = array(
			'almasland-diagnostic'             => 'overview',
			'almasland-diagnostic-performance' => 'performance',
			'almasland-diagnostic-profiler'    => 'profiler',
			'almasland-diagnostic-database'    => 'database',
			'almasland-diagnostic-security'    => 'security',
			'almasland-diagnostic-server'      => 'server',
			'almasland-diagnostic-cron'        => 'cron',
			'almasland-diagnostic-speed'       => 'speed',
			'almasland-diagnostic-reports'     => 'reports',
			'almasland-diagnostic-settings'    => 'settings',
		);
		if ( ! isset( $builders[ $page ] ) ) {
			throw new \UnexpectedValueException( 'Unknown diagnostic page.' );
		}
		$method = $builders[ $page ];
		return self::$method();
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function overview() {
		$score   = ( new ScoreRepository() )->latest();
		$rows    = ( new RequestRepository() )->recentMeasured( 200 );
		$summary = PerformanceAggregator::summarize( $rows );
		return array(
			'score'       => $score,
			'findings'    => ( new FindingRepository() )->open(),
			'performance' => $summary,
			'snapshot'    => ( new SnapshotRepository() )->latest(),
			'runtime'     => Config::runtime(),
			'php'         => \Almasland\Diagnostic\Server\PhpSupport::assess( PHP_VERSION, gmdate( 'Y-m-d' ) ),
			'php_version' => PHP_VERSION,
			'chart'       => self::scoreChart( ( new ScoreRepository() )->recent( 20 ) ),
			'multisite'   => function_exists( 'is_multisite' ) && is_multisite(),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function performance() {
		$type = ( isset( $_GET['type'] ) && is_string( $_GET['type'] ) ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		$page = ( isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;
		$list = ( new RequestRepository() )->paginate( $page, 25, $type );
		$rows = ( new RequestRepository() )->recentMeasured( 200 );
		return array(
			'type'        => $type,
			'paged'       => max( 1, $page ),
			'list'        => $list,
			'performance' => PerformanceAggregator::summarize( $rows ),
			'runtime'     => Config::runtime(),
			'chart'       => self::durationChart( $rows ),
			'savequeries' => defined( 'SAVEQUERIES' ) && SAVEQUERIES,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function profiler() {
		$rows = ( new RequestRepository() )->recentMeasured( 200 );
		$summary = PerformanceAggregator::summarize( $rows );
		return array(
			'performance' => $summary,
			'runtime'     => Config::runtime(),
			'marker'      => defined( 'ALD_PATH' ) && is_file( ALD_PATH . 'storage/advanced.on' ),
			'savequeries' => defined( 'SAVEQUERIES' ) && SAVEQUERIES,
			'samples'     => self::profiledSamples( $rows ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function database() {
		return array(
			'snapshot' => ( new SnapshotRepository() )->latest(),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function security() {
		return array(
			'available' => false,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function server() {
		return array(
			'environment' => ( new EnvironmentProbe() )->collect(),
			'database'    => ( new DatabaseServerProbe() )->collect(),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function cron() {
		return array(
			'cron' => ( new CronInspector() )->inspect(),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function speed() {
		return array(
			'tests'        => ( new SpeedTestRepository() )->recent( 20 ),
			'woocommerce'  => class_exists( 'WooCommerce' ),
			'has_api_key'  => Config::settings()['pagespeed_api_key'] !== '',
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function reports() {
		$score = ( new ScoreRepository() )->latest();
		return array(
			'has_score'    => is_array( $score ),
			'has_snapshot' => ( new SnapshotRepository() )->latest() !== null,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function settings() {
		$settings = Config::settings();
		$days     = (int) $settings['retention_days'];
		$preset   = in_array( $days, array( 7, 30, 90 ), true ) ? (string) $days : 'custom';
		$flags    = defined( 'ALD_PATH' ) ? RuntimeFlags::read( ALD_PATH . 'storage/' ) : null;
		return array(
			'settings' => $settings,
			'preset'   => $preset,
			'writable' => defined( 'ALD_PATH' ) && is_writable( ALD_PATH . 'storage' ),
			'marker'   => defined( 'ALD_PATH' ) && is_file( ALD_PATH . 'storage/advanced.on' ),
			'flags'    => $flags,
			'blocked'  => defined( 'SAVEQUERIES' ) && ! SAVEQUERIES,
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $rows Score rows, newest first.
	 * @return array<int,array<string,mixed>>
	 */
	private static function scoreChart( array $rows ) {
		$points = array();
		foreach ( array_reverse( $rows ) as $row ) {
			if ( ! isset( $row['overall_score'] ) || $row['overall_score'] === null || $row['overall_score'] === '' ) {
				continue;
			}
			$points[] = array(
				'label' => (string) $row['created_at'],
				'value' => (int) $row['overall_score'],
			);
		}
		return $points;
	}

	/**
	 * @param array<int,array<string,mixed>> $rows Request rows.
	 * @return array<int,array<string,mixed>>
	 */
	private static function durationChart( array $rows ) {
		$points = array();
		$slice  = array_reverse( array_slice( $rows, 0, 40 ) );
		foreach ( $slice as $row ) {
			if ( ! empty( $row['profiled'] ) || ! isset( $row['duration_ms'] ) || ! is_numeric( $row['duration_ms'] ) ) {
				continue;
			}
			$points[] = array(
				'label' => (string) $row['created_at'],
				'value' => round( (float) $row['duration_ms'], 1 ),
			);
		}
		return $points;
	}

	/**
	 * @param array<int,array<string,mixed>> $rows Request rows.
	 * @return array<int,array<string,mixed>>
	 */
	private static function profiledSamples( array $rows ) {
		$samples = array();
		foreach ( $rows as $row ) {
			$scope = isset( $row['query_log_scope'] ) ? (string) $row['query_log_scope'] : '';
			if ( $scope === '' || $scope === 'unavailable' ) {
				continue;
			}
			$samples[] = array(
				'created_at' => $row['created_at'],
				'type'       => $row['request_type'],
				'path'       => $row['url_path'],
				'scope'      => $scope,
				'profiled'   => ! empty( $row['profiled'] ),
				'query_ms'   => $row['query_time_ms'],
				'queries'    => $row['query_count'],
				'summary'    => \Almasland\Diagnostic\Support\Json::decode( isset( $row['summary'] ) ? $row['summary'] : '' ),
			);
			if ( count( $samples ) >= 15 ) {
				break;
			}
		}
		return $samples;
	}
}
