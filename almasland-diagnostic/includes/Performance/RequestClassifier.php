<?php
/**
 * Classifies the current request without storing the query string.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

defined( 'ABSPATH' ) || exit;

final class RequestClassifier {

	/**
	 * @param array<string,bool> $flags Boolean request flags.
	 * @return string
	 */
	public static function type( array $flags ) {
		if ( ! empty( $flags['cli'] ) ) {
			return 'cli';
		}
		if ( ! empty( $flags['cron'] ) ) {
			return 'cron';
		}
		if ( ! empty( $flags['rest'] ) ) {
			return 'rest';
		}
		if ( ! empty( $flags['ajax'] ) ) {
			return 'ajax';
		}
		if ( ! empty( $flags['admin'] ) ) {
			return 'admin';
		}
		return 'frontend';
	}

	/**
	 * @param array<string,mixed> $signals Known-safe request signals.
	 * @return string
	 */
	public static function woocommerceContext( array $signals ) {
		$allowed = array(
			'cart',
			'checkout',
			'account',
			'product',
			'product_category',
			'shop',
			'woocommerce',
			'rest_wc',
			'wc-ajax',
			'none',
		);
		$context = isset( $signals['context'] ) ? (string) $signals['context'] : 'none';
		if ( ! in_array( $context, $allowed, true ) ) {
			return 'none';
		}
		return $context;
	}
}
