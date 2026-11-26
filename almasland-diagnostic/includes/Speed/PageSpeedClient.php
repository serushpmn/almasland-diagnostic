<?php
/**
 * Optional PageSpeed Insights lab request. It runs only when an administrator starts it.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Speed;

use Almasland\Diagnostic\Core\Config;
use Almasland\Diagnostic\Storage\SpeedTestRepository;

defined( 'ABSPATH' ) || exit;

final class PageSpeedClient {

	/**
	 * @param string $target     Target key.
	 * @param string $strategy   mobile or desktop.
	 * @param int    $product_id Product ID.
	 * @param int    $term_id    Category ID.
	 * @return array{ok:bool,message:string}
	 */
	public function run( $target, $strategy, $product_id, $term_id ) {
		$settings = Config::settings();
		$key      = isset( $settings['pagespeed_api_key'] ) ? (string) $settings['pagespeed_api_key'] : '';
		if ( $key === '' ) {
			return array(
				'ok'      => false,
				'message' => 'PageSpeed is not available until an API key is saved in Settings.',
			);
		}
		if ( $strategy !== 'mobile' && $strategy !== 'desktop' ) {
			$strategy = 'mobile';
		}

		$resolved = ( new TargetResolver() )->resolve( $target, $product_id, $term_id );
		if ( empty( $resolved['ok'] ) ) {
			return array(
				'ok'      => false,
				'message' => $resolved['error'],
			);
		}

		$endpoint = add_query_arg(
			array(
				'url'      => $resolved['url'],
				'strategy' => $strategy,
				'category' => 'performance',
				'key'      => $key,
			),
			'https://www.googleapis.com/pagespeedonline/v5/runPagespeed'
		);

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 50,
			)
		);

		$row = array(
			'test_type'     => 'pagespeed',
			'strategy'      => $strategy,
			'target_path'   => $resolved['path'],
			'metrics'       => array(
				'source' => 'google_pagespeed_lab',
			),
			'error_message' => '',
		);

		if ( is_wp_error( $response ) ) {
			$row['error_message'] = substr( $response->get_error_code(), 0, 191 );
			( new SpeedTestRepository() )->insert( $row );
			return array(
				'ok'      => false,
				'message' => 'PageSpeed request failed (' . $row['error_message'] . ').',
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$row['http_status'] = $code;
		if ( $code !== 200 || ! is_array( $data ) ) {
			$row['error_message'] = 'HTTP ' . $code;
			( new SpeedTestRepository() )->insert( $row );
			return array(
				'ok'      => false,
				'message' => 'PageSpeed did not return a result (HTTP ' . $code . ').',
			);
		}

		$parsed             = $this->parse( $data );
		$row['lab_score']   = $parsed['lab_score'];
		$row['metrics']     = $parsed;
		( new SpeedTestRepository() )->insert( $row );

		$score = $parsed['lab_score'] === null ? 'not available' : (string) $parsed['lab_score'];
		return array(
			'ok'      => true,
			'message' => 'PageSpeed lab result saved for ' . $resolved['path'] . ' (' . $strategy . '). Lab score: ' . $score . '.',
		);
	}

	/**
	 * @param array<string,mixed> $data API payload.
	 * @return array<string,mixed>
	 */
	private function parse( array $data ) {
		$audits = array();
		if ( isset( $data['lighthouseResult']['audits'] ) && is_array( $data['lighthouseResult']['audits'] ) ) {
			$audits = $data['lighthouseResult']['audits'];
		}
		$wanted = array(
			'first-contentful-paint',
			'largest-contentful-paint',
			'cumulative-layout-shift',
			'total-blocking-time',
			'speed-index',
			'server-response-time',
		);
		$lab = array();
		foreach ( $wanted as $id ) {
			if ( ! isset( $audits[ $id ] ) || ! is_array( $audits[ $id ] ) || ! isset( $audits[ $id ]['numericValue'] ) ) {
				continue;
			}
			$lab[ $id ] = array(
				'numeric_value' => $audits[ $id ]['numericValue'],
				'display'       => isset( $audits[ $id ]['displayValue'] ) ? (string) $audits[ $id ]['displayValue'] : '',
			);
		}

		$score = null;
		if ( isset( $data['lighthouseResult']['categories']['performance']['score'] ) && is_numeric( $data['lighthouseResult']['categories']['performance']['score'] ) ) {
			$score = (int) round( (float) $data['lighthouseResult']['categories']['performance']['score'] * 100 );
		}

		$field = array();
		$experience = isset( $data['loadingExperience'] ) && is_array( $data['loadingExperience'] ) ? $data['loadingExperience'] : array();
		if ( isset( $experience['metrics'] ) && is_array( $experience['metrics'] ) ) {
			foreach ( $experience['metrics'] as $name => $metric ) {
				if ( ! is_array( $metric ) ) {
					continue;
				}
				$field[ (string) $name ] = array(
					'percentile' => isset( $metric['percentile'] ) ? $metric['percentile'] : null,
					'category'   => isset( $metric['category'] ) ? (string) $metric['category'] : '',
				);
			}
		}

		return array(
			'source'           => 'google_pagespeed',
			'lab_score'        => $score,
			'lab_metrics'      => $lab,
			'field_metrics'    => $field,
			'field_origin_fallback' => ! empty( $experience['origin_fallback'] ),
			'note'             => 'Lab metrics come from a Lighthouse run. Field metrics, when present, are Chrome UX Report data and are not the same measurement.',
		);
	}
}
