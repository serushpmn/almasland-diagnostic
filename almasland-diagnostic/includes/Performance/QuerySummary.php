<?php
/**
 * Summarizes a WordPress query log without keeping raw SQL.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

use Almasland\Diagnostic\Support\SqlRedactor;

defined( 'ABSPATH' ) || exit;

final class QuerySummary {

	/**
	 * @param array<int,mixed>     $queries Query log rows.
	 * @param int                  $slow_ms Slow-query threshold in milliseconds.
	 * @param array<string,string> $roots   Path roots for file traces already resolved, unused here.
	 * @param int                  $limit   Maximum queries to inspect.
	 * @return array<string,mixed>
	 */
	public static function build( array $queries, $slow_ms, array $roots = array(), $limit = 2000 ) {
		unset( $roots );
		$limit     = max( 1, (int) $limit );
		$slow_ms   = max( 1, (int) $slow_ms );
		$inspected = 0;
		$truncated = count( $queries ) > $limit;
		$total_ms  = 0.0;
		$timed     = 0;
		$slow      = 0;
		$self      = 0;
		$components = array();
		$dupes      = array();
		$slowest    = array();

		foreach ( $queries as $query ) {
			if ( $inspected >= $limit ) {
				break;
			}
			if ( ! is_array( $query ) ) {
				continue;
			}
			$inspected++;
			$sql     = isset( $query[0] ) ? (string) $query[0] : '';
			$seconds = isset( $query[1] ) && is_numeric( $query[1] ) ? (float) $query[1] : null;
			$caller  = isset( $query[2] ) ? (string) $query[2] : '';
			$custom  = ( isset( $query[4] ) && is_array( $query[4] ) ) ? $query[4] : array();
			$ms      = $seconds === null ? null : round( $seconds * 1000, 3 );

			if ( isset( $custom['ald_component'] ) && is_array( $custom['ald_component'] ) && isset( $custom['ald_component']['key'] ) ) {
				$component = $custom['ald_component'];
			} else {
				$component = ComponentResolver::fromCaller( $caller );
			}
			if ( ! isset( $component['type'], $component['key'], $component['label'] ) ) {
				$component = array(
					'key'   => 'unknown',
					'label' => 'Unattributed',
					'type'  => 'unknown',
					'via'   => 'invalid',
				);
			}
			if ( $component['type'] === 'self' ) {
				$self++;
				continue;
			}

			if ( $ms !== null ) {
				$total_ms += $ms;
				$timed++;
				if ( $ms >= $slow_ms ) {
					$slow++;
				}
			}

			$key = (string) $component['key'];
			if ( ! isset( $components[ $key ] ) ) {
				$components[ $key ] = array(
					'key'           => $key,
					'label'         => (string) $component['label'],
					'type'          => (string) $component['type'],
					'query_count'   => 0,
					'query_time_ms' => 0.0,
					'slow_count'    => 0,
					'slowest_ms'    => 0.0,
					'via'           => isset( $component['via'] ) ? (string) $component['via'] : '',
				);
			}
			$components[ $key ]['query_count']++;
			if ( $ms !== null ) {
				$components[ $key ]['query_time_ms'] += $ms;
				if ( $ms >= $slow_ms ) {
					$components[ $key ]['slow_count']++;
				}
				if ( $ms > $components[ $key ]['slowest_ms'] ) {
					$components[ $key ]['slowest_ms'] = $ms;
				}
			}

			$fingerprint = SqlRedactor::fingerprint( $sql );
			if ( $fingerprint !== '' ) {
				if ( ! isset( $dupes[ $fingerprint ] ) ) {
					$dupes[ $fingerprint ] = array(
						'sql'       => SqlRedactor::redact( $sql ),
						'count'     => 0,
						'time_ms'   => 0.0,
						'component' => $key,
					);
				}
				$dupes[ $fingerprint ]['count']++;
				if ( $ms !== null ) {
					$dupes[ $fingerprint ]['time_ms'] += $ms;
				}
			}

			if ( $ms !== null ) {
				$slowest[] = array(
					'sql'       => SqlRedactor::redact( $sql ),
					'time_ms'   => $ms,
					'component' => $key,
				);
			}
		}

		usort(
			$components,
			static function ( $a, $b ) {
				if ( $a['query_time_ms'] === $b['query_time_ms'] ) {
					return $b['query_count'] - $a['query_count'];
				}
				return ( $a['query_time_ms'] < $b['query_time_ms'] ) ? 1 : -1;
			}
		);
		usort(
			$dupes,
			static function ( $a, $b ) {
				if ( $a['count'] === $b['count'] ) {
					if ( $a['time_ms'] === $b['time_ms'] ) {
						return 0;
					}
					return ( $a['time_ms'] < $b['time_ms'] ) ? 1 : -1;
				}
				return $b['count'] - $a['count'];
			}
		);
		usort(
			$slowest,
			static function ( $a, $b ) {
				if ( $a['time_ms'] === $b['time_ms'] ) {
					return 0;
				}
				return ( $a['time_ms'] < $b['time_ms'] ) ? 1 : -1;
			}
		);

		$repeated = array();
		foreach ( array_slice( array_values( $dupes ), 0, 8 ) as $dupe ) {
			if ( $dupe['count'] < 2 ) {
				continue;
			}
			$dupe['time_ms'] = round( (float) $dupe['time_ms'], 3 );
			$repeated[]      = $dupe;
		}

		$component_rows = array();
		foreach ( array_slice( array_values( $components ), 0, 12 ) as $component ) {
			$component['query_time_ms'] = round( (float) $component['query_time_ms'], 3 );
			$component['slowest_ms']    = round( (float) $component['slowest_ms'], 3 );
			$component_rows[]           = $component;
		}

		return array(
			'inspected_queries'   => $inspected,
			'truncated'           => $truncated,
			'total_query_time_ms' => $timed > 0 ? round( $total_ms, 3 ) : null,
			'timed_queries'       => $timed,
			'slow_query_count'    => $slow,
			'self_queries_excluded' => $self,
			'components'          => $component_rows,
			'duplicates'          => $repeated,
			'slowest_queries'     => array_slice( $slowest, 0, 8 ),
		);
	}
}
