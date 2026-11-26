<?php
/**
 * Holds path roots for the query-capture filter, which cannot close over them on PHP 7.4 easily.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

defined( 'ABSPATH' ) || exit;

final class QueryCaptureContext {

	/** @var array<string,string> */
	private static $roots = array();

	/**
	 * @param array<string,string> $roots Path roots.
	 */
	public static function setRoots( array $roots ) {
		self::$roots = $roots;
	}

	/**
	 * @return array<string,string>
	 */
	public static function roots() {
		return self::$roots;
	}
}
