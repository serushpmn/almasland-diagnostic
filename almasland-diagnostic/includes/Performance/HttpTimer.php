<?php
/**
 * Totals external HTTP calls by host. Query strings are never stored.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

use Almasland\Diagnostic\Support\UrlPolicy;

defined( 'ABSPATH' ) || exit;

final class HttpTimer {

	/** @var array<int,float> */
	private $stack = array();

	/** @var array<string,array{count:int,time_ms:float,failures:int}> */
	private $hosts = array();

	public function register() {
		add_filter( 'pre_http_request', array( $this, 'start' ), 9999, 3 );
		add_action( 'http_api_debug', array( $this, 'finish' ), 10, 5 );
	}

	/**
	 * @param mixed  $preempt Short-circuit response.
	 * @param mixed  $args    Request args.
	 * @param string $url     URL.
	 * @return mixed
	 */
	public function start( $preempt, $args, $url ) {
		unset( $args, $url );
		if ( false !== $preempt ) {
			return $preempt;
		}
		$this->stack[] = microtime( true );
		return $preempt;
	}

	/**
	 * @param mixed  $response Response or error.
	 * @param string $context  Debug context.
	 * @param string $class    Transport class.
	 * @param mixed  $args     Args.
	 * @param string $url      URL.
	 */
	public function finish( $response, $context, $class, $args, $url ) {
		unset( $class, $args );
		if ( $context !== 'response' ) {
			return;
		}
		$started = array_pop( $this->stack );
		$elapsed = is_float( $started ) ? ( microtime( true ) - $started ) * 1000 : 0.0;
		$host    = $this->host( (string) $url );
		if ( ! isset( $this->hosts[ $host ] ) ) {
			if ( count( $this->hosts ) >= 8 ) {
				$host = '*other';
			}
			if ( ! isset( $this->hosts[ $host ] ) ) {
				$this->hosts[ $host ] = array(
					'count'    => 0,
					'time_ms'  => 0.0,
					'failures' => 0,
				);
			}
		}
		$this->hosts[ $host ]['count']++;
		$this->hosts[ $host ]['time_ms'] += $elapsed;
		if ( $this->failed( $response ) ) {
			$this->hosts[ $host ]['failures']++;
		}
	}

	/**
	 * @return array<string,mixed>
	 */
	public function summary() {
		$hosts    = array();
		$count    = 0;
		$time     = 0.0;
		$failures = 0;
		foreach ( $this->hosts as $host => $row ) {
			$count    += $row['count'];
			$time     += $row['time_ms'];
			$failures += $row['failures'];
			$hosts[]   = array(
				'host'     => $host,
				'count'    => $row['count'],
				'time_ms'  => round( $row['time_ms'], 3 ),
				'failures' => $row['failures'],
			);
		}
		usort(
			$hosts,
			static function ( $a, $b ) {
				if ( $a['time_ms'] === $b['time_ms'] ) {
					return 0;
				}
				return ( $a['time_ms'] < $b['time_ms'] ) ? 1 : -1;
			}
		);
		return array(
			'request_count' => $count,
			'time_ms'       => round( $time, 3 ),
			'failure_count' => $failures,
			'hosts'         => $hosts,
		);
	}

	/**
	 * @param string $url Request URL.
	 * @return string
	 */
	private function host( $url ) {
		$parts = UrlPolicy::parse( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return 'unknown-host';
		}
		return strtolower( (string) $parts['host'] );
	}

	/**
	 * @param mixed $response HTTP response.
	 * @return bool
	 */
	private function failed( $response ) {
		if ( is_wp_error( $response ) ) {
			return true;
		}
		if ( ! is_array( $response ) ) {
			return false;
		}
		$code = isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 0;
		return $code >= 400;
	}
}
