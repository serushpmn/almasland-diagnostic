<?php
/**
 * Admin-only rate limit backed by a transient.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

defined( 'ABSPATH' ) || exit;

final class RateLimit {

	/**
	 * @param string $bucket         Stable action name.
	 * @param int    $max            Maximum hits in the window.
	 * @param int    $window_seconds Window length.
	 * @return bool True when the action is allowed.
	 */
	public static function allow( $bucket, $max, $window_seconds ) {
		$user = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$key  = 'ald_rl_' . md5( (string) $bucket . '|' . $user );
		$hits = get_transient( $key );
		$count = is_numeric( $hits ) ? (int) $hits : 0;
		if ( $count >= (int) $max ) {
			return false;
		}
		set_transient( $key, $count + 1, max( 1, (int) $window_seconds ) );
		return true;
	}
}
