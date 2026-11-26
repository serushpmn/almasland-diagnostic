<?php
/**
 * Admin notices.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Admin;

use Almasland\Diagnostic\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

final class Notices {

	/**
	 * @param string $type    success, warning, or error.
	 * @param string $message Plain text.
	 */
	public static function flash( $type, $message ) {
		$allowed = array( 'success', 'warning', 'error' );
		if ( ! in_array( $type, $allowed, true ) ) {
			$type = 'success';
		}
		set_transient(
			'ald_flash_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => (string) $message,
			),
			60
		);
	}

	public static function render() {
		if ( ! Capabilities::currentUserCan() ) {
			return;
		}
		$key   = 'ald_flash_' . get_current_user_id();
		$flash = get_transient( $key );
		if ( is_array( $flash ) && isset( $flash['message'] ) ) {
			delete_transient( $key );
			$type = isset( $flash['type'] ) && in_array( $flash['type'], array( 'success', 'warning', 'error' ), true ) ? $flash['type'] : 'success';
			echo '<div class="notice notice-' . esc_attr( $type ) . '"><p>' . esc_html( (string) $flash['message'] ) . '</p></div>';
		}

		$error = get_transient( 'ald_collector_error' );
		if ( is_string( $error ) && $error !== '' ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'A diagnostic sample could not be saved:', 'almasland-diagnostic' ) . ' ' . esc_html( $error ) . '</p></div>';
		}

		if ( get_user_meta( get_current_user_id(), 'ald_welcome_dismissed', true ) ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=ald_dismiss_welcome' ), 'ald_dismiss_welcome' );
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Monitoring records about 1 in 20 requests by default. It does not enable full query logging. Run a database scan when you are ready. You can turn monitoring off in Settings.', 'almasland-diagnostic' ) . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Dismiss', 'almasland-diagnostic' ) . '</a></p></div>';
	}
}
