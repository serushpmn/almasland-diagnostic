<?php
/**
 * Interprets information_schema table rows. No database connection.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Database;

defined( 'ABSPATH' ) || exit;

final class TableStats {

	/**
	 * @param array<int,array<string,mixed>> $rows Schema rows.
	 * @return array<string,mixed>
	 */
	public static function summarize( array $rows ) {
		$tables = array();
		$total  = 0;
		$myisam = array();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['table_name'] ) ) {
				continue;
			}
			$data   = isset( $row['data_bytes'] ) && is_numeric( $row['data_bytes'] ) ? (int) $row['data_bytes'] : 0;
			$index  = isset( $row['index_bytes'] ) && is_numeric( $row['index_bytes'] ) ? (int) $row['index_bytes'] : 0;
			$bytes  = $data + $index;
			$total += $bytes;
			$engine = strtoupper( (string) ( isset( $row['engine'] ) ? $row['engine'] : '' ) );
			$item   = array(
				'name'                => (string) $row['table_name'],
				'engine'              => $engine,
				'rows_estimate'       => isset( $row['table_rows'] ) && is_numeric( $row['table_rows'] ) ? (int) $row['table_rows'] : null,
				'rows_are_estimate'   => $engine === 'INNODB',
				'data_bytes'          => $data,
				'index_bytes'         => $index,
				'total_bytes'         => $bytes,
				'free_bytes'          => isset( $row['free_bytes'] ) && is_numeric( $row['free_bytes'] ) ? (int) $row['free_bytes'] : 0,
				'free_bytes_reliable' => $engine === 'MYISAM',
			);
			$tables[] = $item;
			if ( $engine === 'MYISAM' && $bytes >= 1048576 ) {
				$myisam[] = array(
					'name'       => $item['name'],
					'bytes'      => $bytes,
					'free_bytes' => $item['free_bytes'],
				);
			}
		}

		usort(
			$tables,
			static function ( $a, $b ) {
				return $b['total_bytes'] - $a['total_bytes'];
			}
		);

		$by_name = array();
		foreach ( $tables as $table ) {
			$by_name[ $table['name'] ] = $table;
		}

		return array(
			'total_bytes'   => $total,
			'table_count'   => count( $tables ),
			'tables'        => array_slice( $tables, 0, 50 ),
			'by_name'       => $by_name,
			'myisam_tables' => $myisam,
			'largest_bytes' => $tables === array() ? 0 : $tables[0]['total_bytes'],
			'largest_name'  => $tables === array() ? '' : $tables[0]['name'],
		);
	}
}
