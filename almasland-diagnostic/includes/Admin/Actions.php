<?php
/**
 * Admin actions. Each one checks capability, nonce, and a rate limit.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Admin;

use Almasland\Diagnostic\Core\Capabilities;
use Almasland\Diagnostic\Core\RateLimit;
use Almasland\Diagnostic\Reports\Exporter;
use Almasland\Diagnostic\Reports\ScanRunner;
use Almasland\Diagnostic\Speed\LoopbackTester;
use Almasland\Diagnostic\Speed\PageSpeedClient;

defined( 'ABSPATH' ) || exit;

final class Actions {

	public function register() {
		add_action( 'admin_post_ald_run_scan', array( $this, 'scan' ) );
		add_action( 'admin_post_ald_export', array( $this, 'export' ) );
		add_action( 'admin_post_ald_loopback', array( $this, 'loopback' ) );
		add_action( 'admin_post_ald_pagespeed', array( $this, 'pagespeed' ) );
		add_action( 'admin_post_ald_dismiss_welcome', array( $this, 'dismiss' ) );
	}

	public function scan() {
		$this->guard( 'ald_run_scan' );
		if ( get_transient( 'ald_scan_lock' ) ) {
			Notices::flash( 'warning', __( 'A scan was started less than 30 seconds ago. Wait, then try again.', 'almasland-diagnostic' ) );
			$this->back( 'almasland-diagnostic-database' );
		}
		if ( ! RateLimit::allow( 'scan', 6, HOUR_IN_SECONDS ) ) {
			Notices::flash( 'warning', __( 'Scan rate limit reached. Try again in an hour.', 'almasland-diagnostic' ) );
			$this->back( 'almasland-diagnostic-database' );
		}
		set_transient( 'ald_scan_lock', 1, 30 );
		try {
			$result = ( new ScanRunner() )->run();
			$message = __( 'Read-only scan finished.', 'almasland-diagnostic' );
			if ( empty( $result['database'] ) ) {
				$message = __( 'The scan finished, but database table data was not available. The message is on the Database screen.', 'almasland-diagnostic' );
			}
			Notices::flash( empty( $result['database'] ) ? 'warning' : 'success', $message );
		} catch ( \Throwable $exception ) {
			Notices::flash( 'error', __( 'The scan stopped before it could finish.', 'almasland-diagnostic' ) . ' ' . substr( $exception->getMessage(), 0, 180 ) );
		}
		$this->back( 'almasland-diagnostic' );
	}

	public function export() {
		$this->guard( 'ald_export' );
		if ( ! RateLimit::allow( 'export', 10, HOUR_IN_SECONDS ) ) {
			Notices::flash( 'warning', __( 'Export rate limit reached. Try again in an hour.', 'almasland-diagnostic' ) );
			$this->back( 'almasland-diagnostic-reports' );
		}
		$format   = isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : 'json';
		$exporter = new Exporter();
		$payload  = $exporter->payload();
		if ( $format === 'csv' ) {
			$exporter->sendFindingsCsv( $payload );
		}
		if ( $format === 'html' ) {
			$exporter->sendHtml( $payload );
		}
		$exporter->sendJson( $payload );
	}

	public function loopback() {
		$this->guard( 'ald_loopback' );
		if ( ! RateLimit::allow( 'loopback', 12, HOUR_IN_SECONDS ) ) {
			Notices::flash( 'warning', __( 'Loopback test rate limit reached.', 'almasland-diagnostic' ) );
			$this->back( 'almasland-diagnostic-speed' );
		}
		$result = ( new LoopbackTester() )->run( $this->target(), $this->intParam( 'product_id' ), $this->intParam( 'term_id' ) );
		Notices::flash( $result['ok'] ? 'success' : 'warning', $result['message'] );
		$this->back( 'almasland-diagnostic-speed' );
	}

	public function pagespeed() {
		$this->guard( 'ald_pagespeed' );
		if ( ! RateLimit::allow( 'pagespeed', 5, HOUR_IN_SECONDS ) ) {
			Notices::flash( 'warning', __( 'PageSpeed rate limit reached. Automatic tests are not run, and manual tests are limited to five an hour.', 'almasland-diagnostic' ) );
			$this->back( 'almasland-diagnostic-speed' );
		}
		$strategy = isset( $_POST['strategy'] ) ? sanitize_key( wp_unslash( $_POST['strategy'] ) ) : 'mobile';
		$result   = ( new PageSpeedClient() )->run( $this->target(), $strategy, $this->intParam( 'product_id' ), $this->intParam( 'term_id' ) );
		Notices::flash( $result['ok'] ? 'success' : 'warning', $result['message'] );
		$this->back( 'almasland-diagnostic-speed' );
	}

	public function dismiss() {
		$this->guard( 'ald_dismiss_welcome' );
		update_user_meta( get_current_user_id(), 'ald_welcome_dismissed', 1 );
		$this->back( 'almasland-diagnostic' );
	}

	/**
	 * @param string $action Nonce action.
	 */
	private function guard( $action ) {
		if ( ! Capabilities::currentUserCan() ) {
			Capabilities::deny();
		}
		check_admin_referer( $action );
	}

	/**
	 * @param string $slug Page slug.
	 */
	private function back( $slug ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . $slug ) );
		exit;
	}

	/**
	 * @return string
	 */
	private function target() {
		$target = isset( $_POST['target'] ) ? sanitize_key( wp_unslash( $_POST['target'] ) ) : 'homepage';
		$allowed = array( 'homepage', 'shop', 'cart', 'checkout', 'account', 'product', 'category' );
		return in_array( $target, $allowed, true ) ? $target : 'homepage';
	}

	/**
	 * @param string $key Posted integer field.
	 * @return int
	 */
	private function intParam( $key ) {
		if ( ! isset( $_POST[ $key ] ) || is_array( $_POST[ $key ] ) ) {
			return 0;
		}
		return absint( wp_unslash( $_POST[ $key ] ) );
	}
}
