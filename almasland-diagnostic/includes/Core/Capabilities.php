<?php
/**
 * Capability used by every diagnostic screen and action.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

defined( 'ABSPATH' ) || exit;

final class Capabilities {

	/**
	 * @return string
	 */
	public static function capability() {
		$capability = 'manage_options';
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'ald_capability', $capability );
			if ( is_string( $filtered ) && $filtered !== '' ) {
				$capability = $filtered;
			}
		}
		return $capability;
	}

	/**
	 * @return bool
	 */
	public static function currentUserCan() {
		return current_user_can( self::capability() );
	}

	public static function deny() {
		wp_die(
			esc_html__( 'You do not have permission to view these diagnostics.', 'almasland-diagnostic' ),
			esc_html__( 'Forbidden', 'almasland-diagnostic' ),
			array( 'response' => 403 )
		);
	}
}
