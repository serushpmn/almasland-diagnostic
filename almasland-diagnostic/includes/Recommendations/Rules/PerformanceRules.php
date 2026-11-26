<?php
/**
 * Findings from sampled requests. Query time is never described as plugin CPU time.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Recommendations\Rules;

use Almasland\Diagnostic\Recommendations\Finding;

defined( 'ABSPATH' ) || exit;

final class PerformanceRules {

	/**
	 * @param array<string,mixed> $performance Aggregated samples.
	 * @return array<int,array<string,mixed>>
	 */
	public function evaluate( array $performance ) {
		$findings = array();
		foreach ( array( 'latency', 'queryVolume', 'queryShare', 'component', 'duplicates', 'http', 'collector' ) as $method ) {
			$finding = $this->$method( $performance );
			if ( $finding !== null ) {
				$findings[] = $finding;
			}
		}
		return $findings;
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array<string,mixed>|null
	 */
	private function latency( array $performance ) {
		$choice = $this->latencySet( $performance );
		if ( $choice === null ) {
			return null;
		}
		$stats  = $choice['stats'];
		$median = $stats['median_ms'];
		if ( $median === null || $median < 800 ) {
			return null;
		}
		if ( $median >= 3000 ) {
			$severity = 'critical';
			$impact   = 40;
		} elseif ( $median >= 1500 ) {
			$severity = 'warning';
			$impact   = 25;
		} else {
			$severity = 'notice';
			$impact   = 10;
		}

		$extra = '';
		if ( $choice['mixed'] ) {
			$extra = 'Fewer than 5 frontend samples were available, so this uses every unprofiled sample type in the window. Treat it as weaker evidence than a frontend-only figure.';
		}
		$query_samples = isset( $stats['query_time_samples'] ) ? (int) $stats['query_time_samples'] : 0;
		$query_median  = isset( $stats['median_query_time_ms'] ) ? $stats['median_query_time_ms'] : null;
		if ( $query_samples >= 3 && is_numeric( $query_median ) && $median > 0 && ( (float) $query_median / $median ) < 0.2 && $median >= 1500 ) {
			$extra .= ' Measured database time is under 20% of the median request time, so the database is not established as the main cause. Callback timing, external HTTP, object-cache misses, or host CPU would be needed to go further.';
		} elseif ( $query_samples < 3 ) {
			$extra .= ' Query execution time was not available for enough of these requests. Enable advanced profiling, or define SAVEQUERIES in wp-config.php, before concluding the database is responsible.';
		}

		return Finding::make(
			array(
				'issue_id'       => 'perf.latency.' . ( $choice['mixed'] ? 'mixed' : 'frontend' ),
				'category'       => 'performance',
				'score_category' => 'performance',
				'title'          => 'Median request time is ' . (int) round( $median ) . ' ms',
				'severity'       => $severity,
				'description'    => 'Unprofiled sampled requests have a median PHP duration of ' . round( (float) $median, 1 ) . ' ms. p95 is ' . ( $stats['p95_ms'] === null ? 'not available' : round( (float) $stats['p95_ms'], 1 ) . ' ms' ) . '.',
				'why_it_matters' => 'This is server-side time from request start to the end of PHP. It is not Time to First Byte as a browser would report, and it is not a rendering metric.',
				'evidence'       => array(
					'scope'      => $choice['mixed'] ? 'all_unprofiled_types' : 'frontend',
					'samples'    => (int) $stats['samples'],
					'median_ms'  => round( (float) $median, 3 ),
					'p95_ms'     => $stats['p95_ms'],
					'window'     => array(
						'start' => isset( $performance['window_start'] ) ? $performance['window_start'] : null,
						'end'   => isset( $performance['window_end'] ) ? $performance['window_end'] : null,
					),
				),
				'root_cause'     => 'The duration is the whole PHP request. It has not been attributed to one plugin.',
				'confidence'     => $choice['mixed'] || (int) $stats['samples'] < 10 ? 'low' : ( (int) $stats['samples'] >= 30 ? 'high' : 'medium' ),
				'impact'         => 'Shoppers and editors wait at least this long for PHP to finish. Network and browser time are additional.',
				'recommendation' => 'Compare this figure with database time and external HTTP time on the Performance screen before disabling a plugin. Profiled requests are excluded here because capturing stacks adds its own cost.',
				'fix_safety'     => 'safe_diagnostic',
				'subject'        => $choice['mixed'] ? 'mixed requests' : 'frontend',
				'score_impact'   => $impact,
				'additional_information' => trim( $extra ),
			)
		);
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array<string,mixed>|null
	 */
	private function queryVolume( array $performance ) {
		$choice = $this->latencySet( $performance );
		if ( $choice === null || $choice['stats']['median_queries'] === null ) {
			return null;
		}
		$queries = (float) $choice['stats']['median_queries'];
		if ( $queries < 150 ) {
			return null;
		}
		$timed = isset( $choice['stats']['query_time_samples'] ) ? (int) $choice['stats']['query_time_samples'] : 0;
		$time  = isset( $choice['stats']['median_query_time_ms'] ) ? $choice['stats']['median_query_time_ms'] : null;
		$fast  = $timed >= 3 && is_numeric( $time ) && (float) $time < 100;
		return Finding::make(
			array(
				'issue_id'       => $fast ? 'perf.queries.many_but_fast' : 'perf.queries.volume',
				'category'       => 'performance',
				'score_category' => 'performance',
				'title'          => $fast ? 'Query count is high, and measured query time is low' : 'Sampled requests run a high number of database queries',
				'severity'       => 'notice',
				'description'    => 'Median query count is ' . round( $queries, 1 ) . ' on ' . (int) $choice['stats']['samples'] . ' unprofiled samples.',
				'why_it_matters' => 'A high count costs overhead even when each query is quick, but it should not be called the cause of a slow page when the measured query time is small.',
				'evidence'       => array(
					'median_queries'       => round( $queries, 1 ),
					'median_query_time_ms' => $time,
					'query_time_samples'   => $timed,
					'samples'              => (int) $choice['stats']['samples'],
				),
				'root_cause'     => $fast ? 'Many queries run, and their total measured time stays under 100 ms. The caller is not established as the primary latency source.' : 'Many queries run. Their total time was not measured on enough requests to judge impact.',
				'confidence'     => $fast ? 'high' : 'low',
				'impact'         => $fast ? 'Limited. Database time is a small part of these requests.' : 'Unknown until query time is measured.',
				'recommendation' => $fast ? 'Look for repeated queries in a profiled sample, but do not disable a plugin on count alone.' : 'Turn on advanced profiling for a short period, or set SAVEQUERIES in wp-config.php, then sample again.',
				'fix_safety'     => 'safe_diagnostic',
				'subject'        => 'database queries',
				'score_impact'   => $fast ? 3 : 4,
				'additional_information' => $timed < 3 ? 'SAVEQUERIES was not covering these samples, so query time is Not available.' : '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array<string,mixed>|null
	 */
	private function queryShare( array $performance ) {
		$choice = $this->latencySet( $performance );
		if ( $choice === null ) {
			return null;
		}
		$stats = $choice['stats'];
		if ( (int) $stats['query_time_samples'] < 5 || ! is_numeric( $stats['median_ms'] ) || (float) $stats['median_ms'] <= 0 || ! is_numeric( $stats['median_query_time_ms'] ) ) {
			return null;
		}
		$share = (float) $stats['median_query_time_ms'] / (float) $stats['median_ms'];
		if ( $share < 0.4 || (float) $stats['median_ms'] < 800 ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'perf.database.share',
				'category'       => 'performance',
				'score_category' => 'performance',
				'title'          => 'Database time is a large share of request time',
				'severity'       => 'warning',
				'description'    => 'Median measured query time is ' . round( (float) $stats['median_query_time_ms'], 1 ) . ' ms, about ' . (int) round( $share * 100 ) . '% of median request time.',
				'why_it_matters' => 'When database time is a large share of a slow request, SQL is a plausible major contributor. It still does not name a single plugin unless the profiler attributes the queries.',
				'evidence'       => array(
					'median_ms'            => $stats['median_ms'],
					'median_query_time_ms' => $stats['median_query_time_ms'],
					'share'                => round( $share, 3 ),
					'query_time_samples'   => (int) $stats['query_time_samples'],
					'scope'                => 'full query log only',
				),
				'root_cause'     => 'Database work accounts for a large fraction of measured PHP time. The responsible component is a separate measurement.',
				'confidence'     => 'medium',
				'impact'         => 'Reducing slow or repeated SQL is likely to move the request time. How much is not predicted here.',
				'recommendation' => 'Use the Plugin Profiler on profiled requests to see which component’s queries consume that time. Do not treat the share as CPU time.',
				'fix_safety'     => 'safe_diagnostic',
				'subject'        => 'database',
				'score_impact'   => 15,
				'additional_information' => 'Partial logs that start at plugin load are excluded from this percentage.',
			)
		);
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array<string,mixed>|null
	 */
	private function component( array $performance ) {
		$components = isset( $performance['components'] ) && is_array( $performance['components'] ) ? $performance['components'] : array();
		if ( $components === array() ) {
			return null;
		}
		$top = $components[0];
		if ( ! is_array( $top ) || (int) $top['requests'] < 3 || ! is_numeric( $top['median_share'] ) || ! is_numeric( $top['median_time_ms'] ) ) {
			return null;
		}
		$share = (float) $top['median_share'];
		$time  = (float) $top['median_time_ms'];
		if ( $share < 0.35 ) {
			return null;
		}
		$material = $time >= 100;
		$strong   = $material && (int) $top['requests'] >= 10 && $share >= 0.5;
		return Finding::make(
			array(
				'issue_id'       => 'perf.component.' . substr( preg_replace( '/[^a-z0-9_.:-]+/i', '', (string) $top['key'] ), 0, 40 ),
				'category'       => 'performance',
				'score_category' => 'performance',
				'title'          => $material
					? $top['label'] . ' accounts for a large share of attributed database time'
					: $top['label'] . ' runs many of the queries, but those queries are fast',
				'severity'       => $material ? 'warning' : 'notice',
				'description'    => 'Across ' . (int) $top['requests'] . ' requests with a query log, the median share of attributed query time is ' . (int) round( $share * 100 ) . '% and the median attributed time is ' . round( $time, 1 ) . ' ms.',
				'why_it_matters' => 'This is the component whose code called $wpdb. It is not a measurement of that component’s CPU time, and it does not include work done before this plugin could see the query.',
				'evidence'       => array(
					'component'      => $top['key'],
					'type'           => $top['type'],
					'requests'       => (int) $top['requests'],
					'median_share'   => round( $share, 3 ),
					'median_time_ms' => round( $time, 3 ),
					'median_count'   => $top['median_count'],
				),
				'root_cause'     => $material ? 'This component is a plausible contributor to database time. Other components may still matter.' : 'The component dominates a small amount of database time, so it is not identified as the primary cause of slow pages.',
				'confidence'     => $strong ? 'high' : 'medium',
				'impact'         => $material ? 'Database time on profiled requests is concentrated here.' : 'Low database-time impact despite the share.',
				'recommendation' => $material ? 'Inspect the slowest redacted queries for this component on the Plugin Profiler screen. Confirm on more than one profiled request before disabling anything.' : 'No plugin change is justified by this share alone.',
				'fix_safety'     => 'safe_diagnostic',
				'subject'        => (string) $top['label'],
				'score_impact'   => $material ? ( $strong ? 15 : 12 ) : 3,
				'additional_information' => 'Attribution uses the file that called the database, or the WordPress caller string when the file trace was not captured.',
			)
		);
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array<string,mixed>|null
	 */
	private function duplicates( array $performance ) {
		$dupes = isset( $performance['duplicates'] ) && is_array( $performance['duplicates'] ) ? $performance['duplicates'] : array();
		if ( $dupes === array() || ! is_array( $dupes[0] ) ) {
			return null;
		}
		$top = $dupes[0];
		if ( (int) $top['max_count'] < 15 ) {
			return null;
		}
		$material = (int) $top['requests'] >= 2 && (float) $top['time_ms'] >= 50;
		return Finding::make(
			array(
				'issue_id'       => 'perf.queries.duplicate',
				'category'       => 'performance',
				'score_category' => 'performance',
				'title'          => 'The same query shape runs repeatedly',
				'severity'       => $material ? 'warning' : 'notice',
				'description'    => 'A redacted query shape ran up to ' . (int) $top['max_count'] . ' times in a single logged request and appeared in ' . (int) $top['requests'] . ' stored request(s).',
				'why_it_matters' => 'Repeated identical queries usually mean a missing cache around a lookup.',
				'evidence'       => array(
					'sql'       => $top['sql'],
					'max_count' => (int) $top['max_count'],
					'requests'  => (int) $top['requests'],
					'time_ms'   => round( (float) $top['time_ms'], 3 ),
					'component' => $top['component'],
				),
				'root_cause'     => 'The same statement shape was executed repeatedly. Literals were removed before storage, so the original values are not available.',
				'confidence'     => 'medium',
				'impact'         => $material ? 'The repeated work is large enough to show up in query time.' : 'The repetition is real, but the recorded time is small.',
				'recommendation' => 'Find the caller in the Plugin Profiler and cache the lookup in that plugin’s own code. This plugin will not rewrite the query.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => (string) $top['component'],
				'score_impact'   => $material ? 8 : 3,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array<string,mixed>|null
	 */
	private function http( array $performance ) {
		$failures = isset( $performance['http_failures'] ) ? (int) $performance['http_failures'] : 0;
		if ( $failures < 3 ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'perf.http.failures',
				'category'       => 'performance',
				'score_category' => 'performance',
				'title'          => 'External HTTP calls are failing in sampled requests',
				'severity'       => $failures >= 5 ? 'warning' : 'notice',
				'description'    => $failures . ' HTTP API failures (transport errors or HTTP status 400 and above) were counted in the loaded sample window.',
				'why_it_matters' => 'A slow or failing remote call blocks the PHP request until it times out.',
				'evidence'       => array(
					'failures' => $failures,
					'window'   => array(
						'start' => isset( $performance['window_start'] ) ? $performance['window_start'] : null,
						'end'   => isset( $performance['window_end'] ) ? $performance['window_end'] : null,
					),
				),
				'root_cause'     => 'At least one wp_remote_* call failed. Host names are stored per request, not in this total, and query strings are discarded.',
				'confidence'     => 'medium',
				'impact'         => 'Requests wait on the failure. The remote service, not the database, is the suspect until the host list says otherwise.',
				'recommendation' => 'Open recent sampled requests and read the HTTP host totals. Fix or defer the integration that calls a failing host.',
				'fix_safety'     => 'safe_diagnostic',
				'subject'        => 'HTTP API',
				'score_impact'   => $failures >= 5 ? 10 : 5,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array<string,mixed>|null
	 */
	private function collector( array $performance ) {
		$median = isset( $performance['median_collector_ms'] ) ? $performance['median_collector_ms'] : null;
		if ( ! is_numeric( $median ) || (float) $median <= 25 ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'perf.collector.overhead',
				'category'       => 'performance',
				'score_category' => 'performance',
				'title'          => 'This plugin’s sample write is slower than expected',
				'severity'       => 'notice',
				'description'    => 'The median time spent summarizing and preparing a sample is ' . round( (float) $median, 1 ) . ' ms. That time is not included in the stored request duration.',
				'why_it_matters' => 'The diagnostic tool should stay cheap. A slow sample write means the history insert or the query summary is costing real time.',
				'evidence'       => array( 'median_collector_ms' => round( (float) $median, 3 ) ),
				'root_cause'     => 'Work done by this plugin after the request duration was captured.',
				'confidence'     => 'high',
				'impact'         => 'Extra time on the fraction of requests that are sampled.',
				'recommendation' => 'Raise the sample divisor, or turn monitoring off, if this overhead is not acceptable on this host.',
				'fix_safety'     => 'safe_diagnostic',
				'subject'        => 'Almasland Diagnostic',
				'score_impact'   => 5,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $performance Aggregate.
	 * @return array{stats:array<string,mixed>,mixed:bool}|null
	 */
	private function latencySet( array $performance ) {
		$frontend = isset( $performance['frontend'] ) && is_array( $performance['frontend'] ) ? $performance['frontend'] : array();
		if ( isset( $frontend['samples'] ) && (int) $frontend['samples'] >= 5 ) {
			return array(
				'stats' => $frontend,
				'mixed' => false,
			);
		}
		$combined = isset( $performance['combined'] ) && is_array( $performance['combined'] ) ? $performance['combined'] : array();
		if ( isset( $combined['samples'] ) && (int) $combined['samples'] >= 5 ) {
			return array(
				'stats' => $combined,
				'mixed' => true,
			);
		}
		return null;
	}
}
