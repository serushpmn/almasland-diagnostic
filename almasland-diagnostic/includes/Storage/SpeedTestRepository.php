<?php
/**
 * Loopback and PageSpeed results.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

use Almasland\Diagnostic\Support\Json;

defined( 'ABSPATH' ) || exit;

final class SpeedTestRepository {

	/**
	 * @param array<string,mixed> $row Result.
	 */
	public function insert( array $row ) {
		global $wpdb;
		$table = Schema::table( 'speed' );
		if ( $table === '' ) {
			return;
		}

		$data   = array(
			'created_at'    => gmdate( 'Y-m-d H:i:s' ),
			'test_type'     => substr( (string) $row['test_type'], 0, 20 ),
			'strategy'      => substr( (string) ( isset( $row['strategy'] ) ? $row['strategy'] : '' ), 0, 10 ),
			'target_path'   => substr( (string) $row['target_path'], 0, 191 ),
			'error_message' => substr( (string) ( isset( $row['error_message'] ) ? $row['error_message'] : '' ), 0, 191 ),
			'metrics'       => Json::encode( isset( $row['metrics'] ) && is_array( $row['metrics'] ) ? $row['metrics'] : array() ),
		);
		$format = array( '%s', '%s', '%s', '%s', '%s', '%s' );

		$optional = array(
			'http_status' => '%d',
			'duration_ms' => '%f',
			'body_bytes'  => '%d',
			'lab_score'   => '%d',
		);
		foreach ( $optional as $column => $placeholder ) {
			if ( ! isset( $row[ $column ] ) || $row[ $column ] === null || $row[ $column ] === '' ) {
				continue;
			}
			$data[ $column ] = $column === 'duration_ms' ? (float) $row[ $column ] : (int) $row[ $column ];
			$format[]        = $placeholder;
		}

		$wpdb->insert( $table, $data, $format );
	}

	/**
	 * @param int $limit Row limit.
	 * @return array<int,array<string,mixed>>
	 */
	public function recent( $limit ) {
		global $wpdb;
		$table = Schema::table( 'speed' );
		if ( $table === '' ) {
			return array();
		}
		$limit = max( 1, min( 50, (int) $limit ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT created_at, test_type, strategy, target_path, http_status, duration_ms, body_bytes, lab_score, metrics, error_message FROM {$table} ORDER BY id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);
		if ( ! is_array( $rows ) ) {
			return array();
		}
		foreach ( $rows as $index => $row ) {
			$rows[ $index ]['metrics'] = Json::decode( isset( $row['metrics'] ) ? $row['metrics'] : '' );
		}
		return $rows;
	}
}
