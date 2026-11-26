<?php
/**
 * Sampled request history.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

defined( 'ABSPATH' ) || exit;

final class RequestRepository {

	/**
	 * @param array<string,mixed> $row Insert row.
	 * @return bool
	 */
	public function insert( array $row ) {
		global $wpdb;
		$table = Schema::table( 'requests' );
		if ( $table === '' ) {
			return false;
		}

		$data = array(
			'created_at'         => isset( $row['created_at'] ) ? (string) $row['created_at'] : gmdate( 'Y-m-d H:i:s' ),
			'request_type'       => substr( (string) $row['request_type'], 0, 20 ),
			'duration_ms'        => (float) $row['duration_ms'],
			'peak_memory_bytes'  => (int) $row['peak_memory_bytes'],
			'memory_limit_bytes' => (int) $row['memory_limit_bytes'],
			'is_woocommerce'     => ! empty( $row['is_woocommerce'] ) ? 1 : 0,
			'wc_context'         => substr( (string) $row['wc_context'], 0, 32 ),
			'is_self'            => ! empty( $row['is_self'] ) ? 1 : 0,
			'profiled'           => ! empty( $row['profiled'] ) ? 1 : 0,
			'query_log_scope'    => substr( (string) $row['query_log_scope'], 0, 32 ),
			'url_path'           => substr( (string) $row['url_path'], 0, 191 ),
			'collector_ms'       => (float) $row['collector_ms'],
			'summary'            => isset( $row['summary'] ) ? (string) $row['summary'] : '{}',
		);
		$format = array( '%s', '%s', '%f', '%d', '%d', '%d', '%s', '%d', '%d', '%s', '%s', '%f', '%s' );

		$optional = array(
			'query_time_ms'      => '%f',
			'query_count'        => '%d',
			'slow_query_count'   => '%d',
			'http_time_ms'       => '%f',
			'http_request_count' => '%d',
			'http_failure_count' => '%d',
		);
		foreach ( $optional as $column => $placeholder ) {
			if ( ! array_key_exists( $column, $row ) || $row[ $column ] === null ) {
				continue;
			}
			$data[ $column ]   = $column === 'query_time_ms' || $column === 'http_time_ms' ? (float) $row[ $column ] : (int) $row[ $column ];
			$format[]          = $placeholder;
		}

		$previous = $wpdb->suppress_errors( true );
		$ok       = $wpdb->insert( $table, $data, $format );
		if ( $wpdb->last_error ) {
			set_transient( 'ald_collector_error', substr( (string) $wpdb->last_error, 0, 180 ), HOUR_IN_SECONDS );
		}
		$wpdb->suppress_errors( $previous );
		return $ok !== false;
	}

	/**
	 * Recent rows used for scores. Self rows are omitted.
	 *
	 * @param int $limit Maximum rows.
	 * @return array<int,array<string,mixed>>
	 */
	public function recentMeasured( $limit ) {
		global $wpdb;
		$table = Schema::table( 'requests' );
		$limit = max( 1, min( 500, (int) $limit ) );
		$sql   = $wpdb->prepare(
			"SELECT id, created_at, request_type, duration_ms, query_time_ms, query_count, slow_query_count, peak_memory_bytes, memory_limit_bytes, http_time_ms, http_request_count, http_failure_count, is_woocommerce, wc_context, is_self, profiled, query_log_scope, url_path, collector_ms, summary
			FROM {$table}
			WHERE is_self = 0
			ORDER BY id DESC
			LIMIT %d",
			$limit
		);
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * @param int    $page     1-based page.
	 * @param int    $per_page Page size.
	 * @param string $type     Request type or empty.
	 * @return array{rows:array<int,array<string,mixed>>,total:int}
	 */
	public function paginate( $page, $per_page, $type ) {
		global $wpdb;
		$table    = Schema::table( 'requests' );
		$page     = max( 1, (int) $page );
		$per_page = max( 10, min( 100, (int) $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;
		$allowed  = array( 'frontend', 'admin', 'ajax', 'rest', 'cron', 'cli' );

		if ( in_array( $type, $allowed, true ) ) {
			$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE request_type = %s", $type ) );
			$sql   = $wpdb->prepare(
				"SELECT id, created_at, request_type, duration_ms, query_time_ms, query_count, slow_query_count, peak_memory_bytes, http_failure_count, is_woocommerce, wc_context, is_self, profiled, query_log_scope, url_path, collector_ms
				FROM {$table}
				WHERE request_type = %s
				ORDER BY id DESC
				LIMIT %d OFFSET %d",
				$type,
				$per_page,
				$offset
			);
		} else {
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
			$sql   = $wpdb->prepare(
				"SELECT id, created_at, request_type, duration_ms, query_time_ms, query_count, slow_query_count, peak_memory_bytes, http_failure_count, is_woocommerce, wc_context, is_self, profiled, query_log_scope, url_path, collector_ms
				FROM {$table}
				ORDER BY id DESC
				LIMIT %d OFFSET %d",
				$per_page,
				$offset
			);
		}

		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'total' => $total,
		);
	}
}
