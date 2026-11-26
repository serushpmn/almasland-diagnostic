<?php
/**
 * Request path storage. Query strings are dropped so secrets are not kept.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Support;

defined( 'ABSPATH' ) || exit;

final class RequestPath {

	/**
	 * @param array<string,mixed> $server Request server vars.
	 * @param array<string,mixed> $get    Query parameters already unslashed.
	 * @return string
	 */
	public static function fromRequest( array $server, array $get ) {
		$uri  = isset( $server['REQUEST_URI'] ) ? (string) $server['REQUEST_URI'] : '/';
		$path = self::pathOnly( $uri );
		$page = isset( $get['page'] ) ? (string) $get['page'] : '';
		if ( $page !== '' && preg_match( '/^almasland-diagnostic(-[a-z]+)?$/', $page ) ) {
			return substr( $path . '?page=' . $page, 0, 191 );
		}
		return $path;
	}

	/**
	 * @param string $uri Raw request URI.
	 * @return string
	 */
	public static function pathOnly( $uri ) {
		$uri = (string) $uri;
		$question = strpos( $uri, '?' );
		if ( $question !== false ) {
			$uri = substr( $uri, 0, $question );
		}
		$hash = strpos( $uri, '#' );
		if ( $hash !== false ) {
			$uri = substr( $uri, 0, $hash );
		}
		$uri = str_replace( '\\', '/', $uri );
		if ( $uri === '' ) {
			$uri = '/';
		}
		if ( $uri[0] !== '/' ) {
			$uri = '/' . $uri;
		}
		return substr( $uri, 0, 180 );
	}
}
