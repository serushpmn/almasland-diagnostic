<?php
/**
 * Detects stock WordPress indexes that are absent. Renamed indexes still count.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Database;

defined( 'ABSPATH' ) || exit;

final class IndexAudit {

	/**
	 * @param array<int,array<string,mixed>> $stat_rows     STATISTICS rows.
	 * @param array<string,array<string,mixed>> $tables_by_name Tables keyed by actual name.
	 * @param string                         $prefix        WordPress prefix.
	 * @return array<int,array{table:string,column:string}>
	 */
	public static function missing( array $stat_rows, array $tables_by_name, $prefix ) {
		$expected = array(
			'postmeta'            => array( 'post_id', 'meta_key' ),
			'usermeta'            => array( 'user_id', 'meta_key' ),
			'posts'               => array( 'post_type' ),
			'options'             => array( 'autoload' ),
			'comments'            => array( 'comment_post_ID' ),
			'commentmeta'         => array( 'comment_id', 'meta_key' ),
			'term_relationships'  => array( 'term_taxonomy_id' ),
		);

		$first = array();
		foreach ( $stat_rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$seq = isset( $row['seq_in_index'] ) ? (int) $row['seq_in_index'] : 0;
			if ( $seq !== 1 || empty( $row['table_name'] ) || empty( $row['column_name'] ) ) {
				continue;
			}
			$table              = strtolower( (string) $row['table_name'] );
			$column             = strtolower( (string) $row['column_name'] );
			$first[ $table ][ $column ] = true;
		}

		$lookup = array();
		foreach ( $tables_by_name as $name => $meta ) {
			$lookup[ strtolower( (string) $name ) ] = array(
				'name' => (string) $name,
				'meta' => $meta,
			);
		}

		$missing = array();
		foreach ( $expected as $suffix => $columns ) {
			$key = strtolower( (string) $prefix . $suffix );
			if ( ! isset( $lookup[ $key ] ) ) {
				continue;
			}
			$real = $lookup[ $key ]['name'];
			$size = isset( $lookup[ $key ]['meta']['data_bytes'] ) ? (int) $lookup[ $key ]['meta']['data_bytes'] : 0;
			foreach ( $columns as $column ) {
				if ( $suffix === 'options' && $column === 'autoload' && $size < 1048576 ) {
					continue;
				}
				$needle = strtolower( $column );
				if ( isset( $first[ $key ][ $needle ] ) ) {
					continue;
				}
				$missing[] = array(
					'table'  => $real,
					'column' => $column,
				);
			}
		}
		return $missing;
	}
}
