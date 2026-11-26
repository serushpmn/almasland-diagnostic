<?php
/**
 * Turns stored request rows into the numbers the rules are allowed to use.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

use Almasland\Diagnostic\Support\Json;
use Almasland\Diagnostic\Support\Medians;

defined( 'ABSPATH' ) || exit;

final class PerformanceAggregator {

	/**
	 * @param array<int,array<string,mixed>> $rows Measured, non-self request rows.
	 * @return array<string,mixed>
	 */
	public static function summarize( array $rows ) {
		$latency_rows = array();
		$by_type      = array();
		$components   = array();
		$duplicates   = array();
		$failures     = 0;
		$collector    = array();
		$memory       = array();
		$profiled     = 0;
		$starts       = array();
		$ends         = array();

		foreach ( $rows as $row ) {
			if ( isset( $row['created_at'] ) ) {
				$starts[] = (string) $row['created_at'];
				$ends[]   = (string) $row['created_at'];
			}
			$summary = Json::decode( isset( $row['summary'] ) ? $row['summary'] : '' );
			$reliable = ! isset( $summary['duration_reliable'] ) || ! empty( $summary['duration_reliable'] );
			$is_profiled = ! empty( $row['profiled'] );
			if ( $is_profiled ) {
				$profiled++;
			}
			if ( isset( $row['collector_ms'] ) && is_numeric( $row['collector_ms'] ) ) {
				$collector[] = (float) $row['collector_ms'];
			}
			if ( isset( $row['http_failure_count'] ) && is_numeric( $row['http_failure_count'] ) ) {
				$failures += (int) $row['http_failure_count'];
			}

			if ( $reliable && ! $is_profiled && isset( $row['duration_ms'] ) && is_numeric( $row['duration_ms'] ) ) {
				$latency_rows[] = $row;
				$type = isset( $row['request_type'] ) ? (string) $row['request_type'] : 'unknown';
				if ( ! isset( $by_type[ $type ] ) ) {
					$by_type[ $type ] = array();
				}
				$by_type[ $type ][] = $row;
				if ( isset( $row['peak_memory_bytes'] ) && is_numeric( $row['peak_memory_bytes'] ) ) {
					$memory[] = (float) $row['peak_memory_bytes'];
				}
			}

			self::collectComponents( $summary, $components );
			self::collectDuplicates( $summary, $duplicates );
		}

		$component_rows = array();
		foreach ( $components as $component ) {
			if ( $component['requests'] < 1 ) {
				continue;
			}
			$component_rows[] = array(
				'key'             => $component['key'],
				'label'           => $component['label'],
				'type'            => $component['type'],
				'requests'        => $component['requests'],
				'median_share'    => Medians::median( $component['shares'] ),
				'median_time_ms'  => Medians::median( $component['times'] ),
				'median_count'    => Medians::median( $component['counts'] ),
			);
		}
		usort(
			$component_rows,
			static function ( $a, $b ) {
				$left  = $a['median_time_ms'] === null ? -1 : $a['median_time_ms'];
				$right = $b['median_time_ms'] === null ? -1 : $b['median_time_ms'];
				if ( $left === $right ) {
					return 0;
				}
				return ( $left < $right ) ? 1 : -1;
			}
		);

		$dupe_rows = array_values( $duplicates );
		usort(
			$dupe_rows,
			static function ( $a, $b ) {
				return $b['requests'] - $a['requests'];
			}
		);

		sort( $starts );
		sort( $ends );

		return array(
			'sample_count'          => count( $rows ),
			'latency_sample_count'  => count( $latency_rows ),
			'profiled_requests'     => $profiled,
			'window_start'          => $starts === array() ? null : $starts[0],
			'window_end'            => $ends === array() ? null : $ends[ count( $ends ) - 1 ],
			'by_type'               => self::typeStats( $by_type ),
			'combined'              => self::statsFor( $latency_rows ),
			'frontend'              => self::statsFor( isset( $by_type['frontend'] ) ? $by_type['frontend'] : array() ),
			'components'            => $component_rows,
			'duplicates'            => array_slice( $dupe_rows, 0, 5 ),
			'http_failures'         => $failures,
			'median_collector_ms'   => Medians::median( $collector ),
			'median_peak_memory'    => Medians::median( $memory ),
			'max_peak_memory'       => $memory === array() ? null : max( $memory ),
		);
	}

	/**
	 * @param array<string,array<int,array<string,mixed>>> $by_type Rows grouped by type.
	 * @return array<string,array<string,mixed>>
	 */
	private static function typeStats( array $by_type ) {
		$stats = array();
		foreach ( $by_type as $type => $rows ) {
			$stats[ $type ] = self::statsFor( $rows );
		}
		return $stats;
	}

	/**
	 * @param array<int,array<string,mixed>> $rows Rows of one type.
	 * @return array<string,mixed>
	 */
	private static function statsFor( array $rows ) {
		$duration = array();
		$queries  = array();
		$qtime    = array();
		$partial  = 0;
		foreach ( $rows as $row ) {
			if ( isset( $row['duration_ms'] ) && is_numeric( $row['duration_ms'] ) ) {
				$duration[] = (float) $row['duration_ms'];
			}
			if ( isset( $row['query_count'] ) && is_numeric( $row['query_count'] ) ) {
				$queries[] = (float) $row['query_count'];
			}
			$scope = isset( $row['query_log_scope'] ) ? (string) $row['query_log_scope'] : '';
			if ( isset( $row['query_time_ms'] ) && is_numeric( $row['query_time_ms'] ) && ( $scope === 'full' || $scope === 'full_preexisting' ) ) {
				$qtime[] = (float) $row['query_time_ms'];
			} elseif ( isset( $row['query_time_ms'] ) && is_numeric( $row['query_time_ms'] ) ) {
				$partial++;
			}
		}
		return array(
			'samples'                     => count( $rows ),
			'median_ms'                   => Medians::median( $duration ),
			'p95_ms'                      => Medians::percentile( $duration, 95 ),
			'median_queries'              => Medians::median( $queries ),
			'median_query_time_ms'        => Medians::median( $qtime ),
			'query_time_samples'          => count( $qtime ),
			'partial_query_time_samples'  => $partial,
		);
	}

	/**
	 * @param array<string,mixed>                                    $summary    Decoded summary.
	 * @param array<string,array<string,mixed>>                      $components Accumulator.
	 */
	private static function collectComponents( array $summary, array &$components ) {
		if ( empty( $summary['components'] ) || ! is_array( $summary['components'] ) ) {
			return;
		}
		$total = 0.0;
		foreach ( $summary['components'] as $component ) {
			if ( is_array( $component ) && isset( $component['query_time_ms'] ) && is_numeric( $component['query_time_ms'] ) ) {
				$total += (float) $component['query_time_ms'];
			}
		}
		foreach ( $summary['components'] as $component ) {
			if ( ! is_array( $component ) || empty( $component['key'] ) ) {
				continue;
			}
			$key = (string) $component['key'];
			if ( ! isset( $components[ $key ] ) ) {
				$components[ $key ] = array(
					'key'      => $key,
					'label'    => isset( $component['label'] ) ? (string) $component['label'] : $key,
					'type'     => isset( $component['type'] ) ? (string) $component['type'] : 'unknown',
					'requests' => 0,
					'shares'   => array(),
					'times'    => array(),
					'counts'   => array(),
				);
			}
			$components[ $key ]['requests']++;
			$time = isset( $component['query_time_ms'] ) && is_numeric( $component['query_time_ms'] ) ? (float) $component['query_time_ms'] : null;
			if ( $time !== null ) {
				$components[ $key ]['times'][] = $time;
				if ( $total > 0 ) {
					$components[ $key ]['shares'][] = $time / $total;
				}
			}
			if ( isset( $component['query_count'] ) && is_numeric( $component['query_count'] ) ) {
				$components[ $key ]['counts'][] = (float) $component['query_count'];
			}
		}
	}

	/**
	 * @param array<string,mixed>               $summary Decoded summary.
	 * @param array<string,array<string,mixed>> $dupes   Accumulator.
	 */
	private static function collectDuplicates( array $summary, array &$dupes ) {
		if ( empty( $summary['duplicates'] ) || ! is_array( $summary['duplicates'] ) ) {
			return;
		}
		foreach ( $summary['duplicates'] as $dupe ) {
			if ( ! is_array( $dupe ) || empty( $dupe['sql'] ) || empty( $dupe['count'] ) ) {
				continue;
			}
			$sql = (string) $dupe['sql'];
			if ( ! isset( $dupes[ $sql ] ) ) {
				$dupes[ $sql ] = array(
					'sql'       => $sql,
					'requests'  => 0,
					'max_count' => 0,
					'time_ms'   => 0.0,
					'component' => isset( $dupe['component'] ) ? (string) $dupe['component'] : '',
				);
			}
			$dupes[ $sql ]['requests']++;
			$dupes[ $sql ]['max_count'] = max( $dupes[ $sql ]['max_count'], (int) $dupe['count'] );
			if ( isset( $dupe['time_ms'] ) && is_numeric( $dupe['time_ms'] ) ) {
				$dupes[ $sql ]['time_ms'] += (float) $dupe['time_ms'];
			}
		}
	}
}
