<?php
/**
 * PSR-4 autoloader for plugin classes. No Composer runtime dependency.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic;

defined( 'ABSPATH' ) || exit;

final class Autoloader {

	/**
	 * @param string $base Absolute path to the includes directory, with trailing slash.
	 */
	public static function register( $base ) {
		$base = (string) $base;
		spl_autoload_register(
			static function ( $class ) use ( $base ) {
				$prefix = 'Almasland\\Diagnostic\\';
				if ( strpos( (string) $class, $prefix ) !== 0 ) {
					return;
				}
				$relative = substr( (string) $class, strlen( $prefix ) );
				$file     = $base . str_replace( '\\', '/', $relative ) . '.php';
				if ( is_readable( $file ) ) {
					require $file;
				}
			}
		);
	}
}
