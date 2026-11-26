<?php
/**
 * Retention cutoff and history caps.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

defined( 'ABSPATH' ) || exit;

final class Retention {

	const MAX_REQUEST_ROWS = 50000;

	const MAX_SNAPSHOT_ROWS = 400;

	const MAX_SCORE_ROWS = 400;

	const MAX_SPEED_ROWS = 200;

	/**
	 * @param int $days Retention length.
	 * @param int $now  Unix timestamp.
	 * @return string GMT datetime.
	 */
	public static function cutoff( $days, $now ) {
		$days = max( 1, min( 3650, (int) $days ) );
		$now  = (int) $now;
		return gmdate( 'Y-m-d H:i:s', $now - ( $days * 86400 ) );
	}
}
