<?php
/**
 * Same-host fetch. This measures PHP-to-server time, not browser rendering.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Speed;

use Almasland\Diagnostic\Storage\SpeedTestRepository;

defined( 'ABSPATH' ) || exit;

final class LoopbackTester {

	/**
	 * @param string $target     Target key.
	 * @param int    $product_id Product ID.
	 * @param int    $term_id    Category ID.
	 * @return array{ok:bool,message:string}
	 */
	public function run( $target, $product_id, $term_id ) {
		$resolved = ( new TargetResolver() )->resolve( $target, $product_id, $term_id );
		if ( empty( $resolved['ok'] ) ) {
			return array(
				'ok'      => false,
				'message' => $resolved['error'],
			);
		}

		$verify  = apply_filters( 'https_local_ssl_verify', false );
		$started = microtime( true );
		$response = wp_remote_get(
			$resolved['url'],
			array(
				'timeout'     => 15,
				'redirection' => 2,
				'sslverify'   => (bool) $verify,
				'user-agent'  => 'Almasland-Diagnostic/' . ALD_VERSION,
			)
		);
		$duration = round( ( microtime( true ) - $started ) * 1000, 3 );

		$row = array(
			'test_type'     => 'loopback',
			'strategy'      => '',
			'target_path'   => $resolved['path'],
			'duration_ms'   => $duration,
			'metrics'       => array(
				'source' => 'server_loopback',
				'note'   => 'Duration is the time for this server to request the page and receive the HTML. It is not Time to First Byte as a browser would measure, and it includes no rendering metrics.',
			),
			'error_message' => '',
		);

		if ( is_wp_error( $response ) ) {
			$row['error_message'] = substr( $response->get_error_code(), 0, 191 );
			$row['duration_ms']   = $duration;
			( new SpeedTestRepository() )->insert( $row );
			return array(
				'ok'      => false,
				'message' => 'The loopback request failed (' . $row['error_message'] . ').',
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$row['http_status'] = $code;
		$row['body_bytes']  = is_string( $body ) ? strlen( $body ) : 0;
		( new SpeedTestRepository() )->insert( $row );

		return array(
			'ok'      => $code >= 200 && $code < 400,
			'message' => 'Loopback to ' . $resolved['path'] . ' returned HTTP ' . $code . ' in ' . (int) round( $duration ) . ' ms.',
		);
	}
}
