<?php
/**
 * Saved database scans and score snapshots.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

use Almasland\Diagnostic\Support\Json;

defined( 'ABSPATH' ) || exit;

final class SnapshotRepository {

	/**
	 * @param array<string,mixed> $scan Scan payload.
	 */
	public function insert( array $scan ) {
		global $wpdb;
		$table = Schema::table( 'snapshots' );
		if ( $table === '' ) {
			return;
		}
		$wpdb->insert(
			$table,
			array(
				'created_at'     => gmdate( 'Y-m-d H:i:s' ),
				'total_bytes'    => isset( $scan['total_bytes'] ) ? (int) $scan['total_bytes'] : 0,
				'table_count'    => isset( $scan['table_count'] ) ? (int) $scan['table_count'] : 0,
				'autoload_bytes' => isset( $scan['autoload_bytes'] ) ? (int) $scan['autoload_bytes'] : 0,
				'payload'        => Json::encodeLimited( $scan, 500000 ),
			),
			array( '%s', '%d', '%d', '%d', '%s' )
		);
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public function latest() {
		global $wpdb;
		$table = Schema::table( 'snapshots' );
		if ( $table === '' ) {
			return null;
		}
		$row = $wpdb->get_row( "SELECT created_at, total_bytes, table_count, autoload_bytes, payload FROM {$table} ORDER BY id DESC LIMIT 1", ARRAY_A );
		if ( ! is_array( $row ) ) {
			return null;
		}
		$payload = Json::decode( $row['payload'] );
		$payload['saved_at'] = $row['created_at'];
		return $payload;
	}
}
