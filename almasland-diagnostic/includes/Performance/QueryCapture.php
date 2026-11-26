<?php
/**
 * Adds a file-level component to query log rows while a sampled profile is active.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

defined( 'ABSPATH' ) || exit;

final class QueryCapture {

	const TRACE_CAP = 400;

	/** @var bool */
	private static $started = false;

	/** @var bool */
	private static $active = false;

	/** @var int */
	private static $seen = 0;

	/** @var bool */
	private static $truncated = false;

	/** @var string */
	private static $scope = '';

	/** @var bool */
	private static $preexisting = false;

	/**
	 * @param string               $scope       full or after_plugin_load.
	 * @param bool                 $preexisting Whether SAVEQUERIES was already defined.
	 * @param array<string,string> $roots       Path roots.
	 */
	public static function start( $scope, $preexisting, array $roots ) {
		self::$started      = true;
		self::$active       = true;
		self::$scope        = (string) $scope;
		self::$preexisting  = (bool) $preexisting;
		self::$seen         = 0;
		self::$truncated    = false;
		QueryCaptureContext::setRoots( $roots );
		add_filter( 'log_query_custom_data', array( __CLASS__, 'onQuery' ), 10, 5 );
	}

	public static function stop() {
		self::$active = false;
		remove_filter( 'log_query_custom_data', array( __CLASS__, 'onQuery' ), 10 );
	}

	/**
	 * @return bool
	 */
	public static function wasStarted() {
		return self::$started;
	}

	/**
	 * @return string
	 */
	public static function scope() {
		return self::$scope;
	}

	/**
	 * @return bool
	 */
	public static function preexistingConstant() {
		return self::$preexisting;
	}

	/**
	 * @return bool
	 */
	public static function truncated() {
		return self::$truncated;
	}

	/**
	 * @param mixed $data      Custom log data.
	 * @param mixed $query     SQL.
	 * @param mixed $time      Seconds.
	 * @param mixed $callstack Caller string.
	 * @param mixed $start     Start time.
	 * @return array<string,mixed>
	 */
	public static function onQuery( $data, $query, $time, $callstack, $start ) {
		unset( $query, $time, $callstack, $start );
		if ( ! is_array( $data ) ) {
			$data = array();
		}
		if ( ! self::$active || self::$truncated ) {
			return $data;
		}
		self::$seen++;
		if ( self::$seen > self::TRACE_CAP ) {
			self::$truncated = true;
			return $data;
		}
		if ( ! function_exists( 'debug_backtrace' ) ) {
			return $data;
		}
		$trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 40 );
		$data['ald_component'] = ComponentResolver::fromTrace( $trace, QueryCaptureContext::roots() );
		return $data;
	}
}
