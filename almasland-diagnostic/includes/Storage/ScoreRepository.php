<?php
/**
 * Score history. Null scores are omitted so the column stays NULL.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

use Almasland\Diagnostic\Support\Json;

defined( 'ABSPATH' ) || exit;

final class ScoreRepository {

	/**
	 * @param array<string,mixed> $score Score payload.
	 */
	public function insert( array $score ) {
		global $wpdb;
		$table = Schema::table( 'scores' );
		if ( $table === '' ) {
			return;
		}

		$data   = array(
			'created_at'      => gmdate( 'Y-m-d H:i:s' ),
			'critical_count'  => isset( $score['critical_count'] ) ? (int) $score['critical_count'] : 0,
			'warning_count'   => isset( $score['warning_count'] ) ? (int) $score['warning_count'] : 0,
			'evidence'        => Json::encode( $score ),
		);
		$format = array( '%s', '%d', '%d', '%s' );

		$map = array(
			'overall'     => 'overall_score',
			'performance' => 'performance_score',
			'database'    => 'database_score',
			'security'    => 'security_score',
			'server'      => 'server_score',
		);
		foreach ( $map as $key => $column ) {
			if ( ! isset( $score[ $key ] ) || $score[ $key ] === null ) {
				continue;
			}
			$data[ $column ] = max( 0, min( 100, (int) $score[ $key ] ) );
			$format[]        = '%d';
		}

		$wpdb->insert( $table, $data, $format );
	}

	/**
	 * @param int $limit Row limit.
	 * @return array<int,array<string,mixed>>
	 */
	public function recent( $limit ) {
		global $wpdb;
		$table = Schema::table( 'scores' );
		if ( $table === '' ) {
			return array();
		}
		$limit = max( 1, min( 90, (int) $limit ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT created_at, overall_score, performance_score, database_score, security_score, server_score, critical_count, warning_count FROM {$table} ORDER BY id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public function latest() {
		global $wpdb;
		$table = Schema::table( 'scores' );
		if ( $table === '' ) {
			return null;
		}
		$row = $wpdb->get_row(
			"SELECT created_at, overall_score, performance_score, database_score, security_score, server_score, critical_count, warning_count, evidence FROM {$table} ORDER BY id DESC LIMIT 1",
			ARRAY_A
		);
		if ( ! is_array( $row ) ) {
			return null;
		}
		$row['evidence'] = Json::decode( isset( $row['evidence'] ) ? $row['evidence'] : '' );
		return $row;
	}
}
