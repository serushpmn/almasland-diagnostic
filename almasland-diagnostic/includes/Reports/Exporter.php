<?php
/**
 * Hosting report built only from stored measurements.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Reports;

use Almasland\Diagnostic\Core\Config;
use Almasland\Diagnostic\Performance\PerformanceAggregator;
use Almasland\Diagnostic\Server\DatabaseServerProbe;
use Almasland\Diagnostic\Server\EnvironmentProbe;
use Almasland\Diagnostic\Storage\FindingRepository;
use Almasland\Diagnostic\Storage\RequestRepository;
use Almasland\Diagnostic\Storage\ScoreRepository;
use Almasland\Diagnostic\Storage\SnapshotRepository;
use Almasland\Diagnostic\Support\CsvGuard;

defined( 'ABSPATH' ) || exit;

final class Exporter {

	/**
	 * @return array<string,mixed>
	 */
	public function payload() {
		$environment = ( new EnvironmentProbe() )->collect();
		$database_server = ( new DatabaseServerProbe() )->collect();
		unset( $environment['object_cache_class'] );
		$rows = ( new RequestRepository() )->recentMeasured( 200 );
		return array(
			'generated_at' => gmdate( 'c' ),
			'plugin'       => array(
				'name'    => 'Almasland Performance & Security Diagnostic',
				'version' => ALD_VERSION,
			),
			'site_host'    => $this->host(),
			'scores'       => ( new ScoreRepository() )->recent( 15 ),
			'findings'     => ( new FindingRepository() )->all(),
			'environment'  => $environment,
			'database_server' => array(
				'version' => $database_server['version'],
				'status'  => $database_server['status'],
				'status_error' => $database_server['status_error'],
			),
			'database_scan' => ( new SnapshotRepository() )->latest(),
			'performance' => PerformanceAggregator::summarize( $rows ),
			'monitoring'  => Config::runtime(),
			'not_measured' => array(
				'Security score and IP risk. This version does not record visitor IPs or parse access logs.',
				'Per-plugin CPU time. Query attribution is caller identification only.',
				'Browser FCP, LCP, CLS, and TBT, unless a saved PageSpeed row is attached separately.',
				'CPU, system RAM, disk I/O, and PHP-FPM status when the host does not expose them.',
				'Raw SQL text. Stored statements have literals removed.',
			),
		);
	}

	/**
	 * @param array<string,mixed> $payload Report payload.
	 */
	public function sendJson( array $payload ) {
		$this->headers( 'application/json; charset=utf-8', 'almasland-diagnostic.json' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * @param array<string,mixed> $payload Report payload.
	 */
	public function sendFindingsCsv( array $payload ) {
		$this->headers( 'text/csv; charset=utf-8', 'almasland-diagnostic-findings.csv' );
		$out = fopen( 'php://output', 'w' );
		if ( $out === false ) {
			exit;
		}
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv(
			$out,
			array( 'issue_id', 'status', 'category', 'severity', 'confidence', 'title', 'subject', 'score_impact', 'first_seen', 'last_seen', 'occurrences', 'description', 'root_cause', 'recommendation', 'fix_safety', 'evidence' )
		);
		$findings = isset( $payload['findings'] ) && is_array( $payload['findings'] ) ? $payload['findings'] : array();
		foreach ( $findings as $finding ) {
			if ( ! is_array( $finding ) ) {
				continue;
			}
			fputcsv(
				$out,
				array(
					CsvGuard::cell( isset( $finding['issue_id'] ) ? $finding['issue_id'] : '' ),
					CsvGuard::cell( isset( $finding['status'] ) ? $finding['status'] : '' ),
					CsvGuard::cell( isset( $finding['category'] ) ? $finding['category'] : '' ),
					CsvGuard::cell( isset( $finding['severity'] ) ? $finding['severity'] : '' ),
					CsvGuard::cell( isset( $finding['confidence'] ) ? $finding['confidence'] : '' ),
					CsvGuard::cell( isset( $finding['title'] ) ? $finding['title'] : '' ),
					CsvGuard::cell( isset( $finding['subject'] ) ? $finding['subject'] : '' ),
					CsvGuard::cell( isset( $finding['score_impact'] ) ? $finding['score_impact'] : '' ),
					CsvGuard::cell( isset( $finding['first_seen'] ) ? $finding['first_seen'] : '' ),
					CsvGuard::cell( isset( $finding['last_seen'] ) ? $finding['last_seen'] : '' ),
					CsvGuard::cell( isset( $finding['occurrence_count'] ) ? $finding['occurrence_count'] : '' ),
					CsvGuard::cell( isset( $finding['description'] ) ? $finding['description'] : '' ),
					CsvGuard::cell( isset( $finding['root_cause'] ) ? $finding['root_cause'] : '' ),
					CsvGuard::cell( isset( $finding['recommendation'] ) ? $finding['recommendation'] : '' ),
					CsvGuard::cell( isset( $finding['fix_safety'] ) ? $finding['fix_safety'] : '' ),
					CsvGuard::cell( isset( $finding['evidence'] ) ? $finding['evidence'] : '' ),
				)
			);
		}
		fclose( $out );
		exit;
	}

	/**
	 * @param array<string,mixed> $payload Report payload.
	 */
	public function sendHtml( array $payload ) {
		$this->headers( 'text/html; charset=utf-8', 'almasland-diagnostic-report.html' );
		include ALD_PATH . 'templates/report/hosting.php';
		exit;
	}

	/**
	 * @param string $type     Content type.
	 * @param string $filename Fixed filename.
	 */
	private function headers( $type, $filename ) {
		nocache_headers();
		header( 'Content-Type: ' . $type );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );
	}

	/**
	 * @return string
	 */
	private function host() {
		$parts = wp_parse_url( home_url( '/' ) );
		return is_array( $parts ) && isset( $parts['host'] ) ? (string) $parts['host'] : '';
	}
}
