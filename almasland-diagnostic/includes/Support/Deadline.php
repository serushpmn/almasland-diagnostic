<?php
/**
 * Wall-clock budget used between diagnostic queries. It cannot cancel a query already sent.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class Deadline {

	/** @var float */
	private $end;

	/**
	 * @param float $seconds Seconds from now.
	 */
	public function __construct( $seconds ) {
		$this->end = microtime( true ) + (float) $seconds;
	}

	/**
	 * @return bool
	 */
	public function expired() {
		return microtime( true ) >= $this->end;
	}
}
