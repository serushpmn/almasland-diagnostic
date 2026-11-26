<?php
/**
 * Finding history. Re-checks update the same issue instead of inserting duplicates.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

use Almasland\Diagnostic\Support\Json;

defined( 'ABSPATH' ) || exit;

final class FindingRepository {

	/**
	 * @param array<int,array<string,mixed>> $findings   Finding arrays.
	 * @param array<int,string>              $categories Display categories that were evaluated.
	 */
	public function sync( array $findings, array $categories ) {
		global $wpdb;
		$table = Schema::table( 'findings' );
		if ( $table === '' ) {
			return;
		}

		$now      = gmdate( 'Y-m-d H:i:s' );
		$seen     = array();
		$previous = $wpdb->suppress_errors( true );

		foreach ( $findings as $finding ) {
			$key = isset( $finding['issue_id'] ) ? substr( (string) $finding['issue_id'], 0, 64 ) : '';
			if ( $key === '' ) {
				continue;
			}
			$category = isset( $finding['category'] ) ? substr( (string) $finding['category'], 0, 32 ) : '';
			$seen[ $category ][] = $key;

			$existing = $wpdb->get_row(
				$wpdb->prepare( "SELECT id, occurrence_count, first_seen FROM {$table} WHERE issue_key = %s", $key ),
				ARRAY_A
			);

			$data = array(
				'issue_key'         => $key,
				'category'          => $category,
				'score_category'    => substr( (string) $finding['score_category'], 0, 32 ),
				'severity'          => substr( (string) $finding['severity'], 0, 16 ),
				'title'             => substr( (string) $finding['title'], 0, 191 ),
				'score_impact'      => max( 0, (int) $finding['score_impact'] ),
				'status'            => 'open',
				'occurrence_count'  => is_array( $existing ) ? ( (int) $existing['occurrence_count'] + 1 ) : 1,
				'first_seen'        => is_array( $existing ) ? (string) $existing['first_seen'] : $now,
				'last_seen'         => $now,
				'details'           => Json::encode( $this->details( $finding ) ),
			);

			if ( is_array( $existing ) && isset( $existing['id'] ) ) {
				$wpdb->update( $table, $data, array( 'id' => (int) $existing['id'] ) );
			} else {
				$wpdb->insert( $table, $data );
			}
		}

		foreach ( $categories as $category ) {
			$category = substr( (string) $category, 0, 32 );
			$keys     = isset( $seen[ $category ] ) ? $seen[ $category ] : array();
			if ( $keys === array() ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$table} SET status = 'resolved', last_seen = %s WHERE status = 'open' AND category = %s",
						$now,
						$category
					)
				);
				continue;
			}
			$placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
			$params       = array_merge( array( $now, $category ), $keys );
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET status = 'resolved', last_seen = %s WHERE status = 'open' AND category = %s AND issue_key NOT IN ({$placeholders})",
					$params
				)
			);
		}

		$wpdb->suppress_errors( $previous );
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public function open() {
		global $wpdb;
		$table = Schema::table( 'findings' );
		if ( $table === '' ) {
			return array();
		}
		$rows = $wpdb->get_results(
			"SELECT issue_key, category, score_category, severity, title, score_impact, status, occurrence_count, first_seen, last_seen, details
			FROM {$table}
			WHERE status = 'open'
			ORDER BY FIELD(severity, 'critical', 'warning', 'notice', 'info'), score_impact DESC, title ASC",
			ARRAY_A
		);
		return $this->hydrate( is_array( $rows ) ? $rows : array() );
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public function all() {
		global $wpdb;
		$table = Schema::table( 'findings' );
		if ( $table === '' ) {
			return array();
		}
		$rows = $wpdb->get_results(
			"SELECT issue_key, category, score_category, severity, title, score_impact, status, occurrence_count, first_seen, last_seen, details
			FROM {$table}
			ORDER BY last_seen DESC
			LIMIT 500",
			ARRAY_A
		);
		return $this->hydrate( is_array( $rows ) ? $rows : array() );
	}

	/**
	 * @param array<string,mixed> $finding Finding.
	 * @return array<string,mixed>
	 */
	private function details( array $finding ) {
		$copy = $finding;
		unset( $copy['issue_id'], $copy['category'], $copy['score_category'], $copy['severity'], $copy['title'], $copy['score_impact'] );
		return $copy;
	}

	/**
	 * @param array<int,array<string,mixed>> $rows Database rows.
	 * @return array<int,array<string,mixed>>
	 */
	private function hydrate( array $rows ) {
		$findings = array();
		foreach ( $rows as $row ) {
			$details = Json::decode( isset( $row['details'] ) ? $row['details'] : '' );
			$findings[] = array_merge(
				$details,
				array(
					'issue_id'         => $row['issue_key'],
					'category'         => $row['category'],
					'score_category'   => $row['score_category'],
					'severity'         => $row['severity'],
					'title'            => $row['title'],
					'score_impact'     => (int) $row['score_impact'],
					'status'           => $row['status'],
					'occurrence_count' => (int) $row['occurrence_count'],
					'first_seen'       => $row['first_seen'],
					'last_seen'        => $row['last_seen'],
				)
			);
		}
		return $findings;
	}
}
