<?php
/**
 * Optional MySQL status. Failure is reported; it is not turned into a zero.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Server;

defined( 'ABSPATH' ) || exit;

final class DatabaseServerProbe {

	/**
	 * @return array<string,mixed>
	 */
	public function collect() {
		global $wpdb;

		$version = '';
		if ( method_exists( $wpdb, 'db_server_info' ) ) {
			$version = (string) $wpdb->db_server_info();
		} elseif ( ! empty( $wpdb->db_version ) ) {
			$version = (string) $wpdb->db_version();
		}

		$previous = $wpdb->suppress_errors( true );
		$status   = $wpdb->get_results(
			"SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_connected','Max_used_connections','Slow_queries','Questions','Uptime','Aborted_connects')",
			ARRAY_A
		);
		$status_error = (string) $wpdb->last_error;
		$wpdb->last_error = '';
		$variables = $wpdb->get_results(
			"SHOW GLOBAL VARIABLES WHERE Variable_name IN ('max_connections','slow_query_log')",
			ARRAY_A
		);
		$variable_error = (string) $wpdb->last_error;
		$wpdb->suppress_errors( $previous );

		return array(
			'version'         => $version,
			'status'          => $this->pairs( is_array( $status ) ? $status : array() ),
			'status_error'    => $status_error !== '' ? substr( $status_error, 0, 180 ) : '',
			'variables'       => $this->pairs( is_array( $variables ) ? $variables : array() ),
			'variables_error' => $variable_error !== '' ? substr( $variable_error, 0, 180 ) : '',
			'host'            => defined( 'DB_HOST' ) ? (string) DB_HOST : '',
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $rows Status rows.
	 * @return array<string,string>
	 */
	private function pairs( array $rows ) {
		$map = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name = '';
			$value = '';
			if ( isset( $row['Variable_name'] ) ) {
				$name  = (string) $row['Variable_name'];
				$value = isset( $row['Value'] ) ? (string) $row['Value'] : '';
			} else {
				$values = array_values( $row );
				if ( isset( $values[0], $values[1] ) ) {
					$name  = (string) $values[0];
					$value = (string) $values[1];
				}
			}
			if ( $name !== '' ) {
				$map[ $name ] = $value;
			}
		}
		return $map;
	}
}
