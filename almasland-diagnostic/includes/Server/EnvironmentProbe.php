<?php
/**
 * Facts PHP can read about this process. Missing OS metrics stay unavailable.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Server;

use Almasland\Diagnostic\Support\Bytes;

defined( 'ABSPATH' ) || exit;

final class EnvironmentProbe {

	/**
	 * @return array<string,mixed>
	 */
	public function collect() {
		global $wp_version;

		$php_version = PHP_VERSION;
		$today       = gmdate( 'Y-m-d' );
		$support     = PhpSupport::assess( $php_version, $today );
		$extensions  = $this->extensions();
		$opcache     = $this->opcache();
		$disk        = $this->disk();
		$proc        = $this->proc();

		return array(
			'php_version'         => $php_version,
			'php_support'         => $support,
			'php_today'           => $today,
			'sapi'                => function_exists( 'php_sapi_name' ) ? (string) php_sapi_name() : '',
			'os'                  => defined( 'PHP_OS_FAMILY' ) ? PHP_OS_FAMILY : PHP_OS,
			'wordpress_version'   => isset( $wp_version ) ? (string) $wp_version : '',
			'memory_limit_bytes'  => Bytes::fromIni( ini_get( 'memory_limit' ) ),
			'max_execution_time'  => (int) ini_get( 'max_execution_time' ),
			'max_input_vars'      => (int) ini_get( 'max_input_vars' ),
			'upload_max_filesize' => Bytes::fromIni( ini_get( 'upload_max_filesize' ) ),
			'post_max_size'       => Bytes::fromIni( ini_get( 'post_max_size' ) ),
			'display_errors'      => $this->displayErrors(),
			'wp_debug'            => defined( 'WP_DEBUG' ) && WP_DEBUG,
			'wp_debug_display'    => defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY,
			'disable_wp_cron'     => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			'disallow_file_edit'  => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT,
			'extensions'          => $extensions['selected'],
			'extension_count'     => $extensions['count'],
			'opcache'             => $opcache,
			'object_cache'        => function_exists( 'wp_using_ext_object_cache' ) ? (bool) wp_using_ext_object_cache() : false,
			'object_cache_dropin' => defined( 'WP_CONTENT_DIR' ) && is_file( WP_CONTENT_DIR . '/object-cache.php' ),
			'object_cache_class'  => $this->objectCacheClass(),
			'disk'                => $disk,
			'load_average'        => $proc['load'],
			'load_available'      => $proc['load_available'],
			'load_reason'         => $proc['load_reason'],
			'memory'              => $proc['memory'],
			'memory_available'    => $proc['memory_available'],
			'memory_reason'       => $proc['memory_reason'],
			'multisite'           => function_exists( 'is_multisite' ) && is_multisite(),
			'php_fpm'             => array(
				'available' => false,
				'reason'    => 'PHP-FPM pool status is not exposed to PHP. A status URL is not requested, because that can become an unintended server-side request.',
			),
			'disk_io'             => array(
				'available' => false,
				'reason'    => 'PHP has no standard disk I/O counter for a WordPress request.',
			),
		);
	}

	/**
	 * @return bool
	 */
	private function displayErrors() {
		$value = ini_get( 'display_errors' );
		if ( $value === false || $value === '' ) {
			return false;
		}
		$normalized = strtolower( (string) $value );
		return ! in_array( $normalized, array( '0', 'off', 'false', 'stderr' ), true );
	}

	/**
	 * @return array{selected:array<string,bool>,count:int}
	 */
	private function extensions() {
		$loaded = function_exists( 'get_loaded_extensions' ) ? get_loaded_extensions() : array();
		$want   = array( 'mysqli', 'mysqlnd', 'curl', 'mbstring', 'intl', 'zip', 'gd', 'imagick', 'exif', 'openssl', 'json', 'Zend OPcache', 'redis', 'memcached', 'apcu', 'sodium', 'fileinfo' );
		$have   = array();
		foreach ( $loaded as $name ) {
			$have[ strtolower( (string) $name ) ] = true;
		}
		$selected = array();
		foreach ( $want as $name ) {
			$selected[ $name ] = isset( $have[ strtolower( $name ) ] );
		}
		return array(
			'selected' => $selected,
			'count'    => count( $loaded ),
		);
	}

	/**
	 * @return array{state:string,reason:string}
	 */
	private function opcache() {
		if ( ! function_exists( 'opcache_get_status' ) ) {
			return array(
				'state'  => 'unavailable',
				'reason' => 'opcache_get_status() is not loaded or is disabled by the host.',
			);
		}
		try {
			$status = @opcache_get_status( false );
		} catch ( \Throwable $exception ) {
			unset( $exception );
			$status = false;
		}
		if ( ! is_array( $status ) ) {
			return array(
				'state'  => 'unavailable',
				'reason' => 'OPcache did not return a status. The host may restrict it.',
			);
		}
		return array(
			'state'  => ! empty( $status['opcache_enabled'] ) ? 'enabled' : 'disabled',
			'reason' => '',
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private function disk() {
		$blocked = array(
			'available' => false,
			'reason'    => 'Disk space is not available. The host has disabled disk_free_space() or blocked it for this directory.',
		);
		if ( ! function_exists( 'disk_free_space' ) && ! function_exists( 'disk_total_space' ) ) {
			return $blocked;
		}

		$path = ABSPATH;
		if ( defined( 'WP_CONTENT_DIR' ) && is_string( WP_CONTENT_DIR ) && WP_CONTENT_DIR !== '' ) {
			$path = WP_CONTENT_DIR;
		}

		try {
			$free  = function_exists( 'disk_free_space' ) ? @disk_free_space( $path ) : false;
			$total = function_exists( 'disk_total_space' ) ? @disk_total_space( $path ) : false;
		} catch ( \Throwable $exception ) {
			unset( $exception );
			return $blocked;
		}

		$free  = $this->finiteBytes( $free );
		$total = $this->finiteBytes( $total );
		if ( $free === null && $total === null ) {
			return $blocked;
		}

		return array(
			'available' => true,
			'free'      => $free,
			'total'     => $total,
			'reason'    => 'This is filesystem space for the WordPress content directory. On shared hosting it may be the server disk rather than the account quota.',
		);
	}

	/**
	 * @param mixed $value Raw byte count from PHP.
	 * @return int|null
	 */
	private function finiteBytes( $value ) {
		if ( ! is_int( $value ) && ! is_float( $value ) ) {
			return null;
		}
		if ( is_float( $value ) && ! is_finite( $value ) ) {
			return null;
		}
		if ( $value < 0 ) {
			return null;
		}
		if ( $value > PHP_INT_MAX ) {
			return PHP_INT_MAX;
		}
		return (int) $value;
	}

	/**
	 * @return array<string,mixed>
	 */
	private function proc() {
		$result = array(
			'load'             => null,
			'load_available'   => false,
			'load_reason'      => 'Load average is not available. Linux exposes it at /proc/loadavg; Windows and many restricted hosts do not.',
			'memory'           => null,
			'memory_available' => false,
			'memory_reason'    => 'System memory is not available. Linux exposes it at /proc/meminfo when open_basedir allows the read.',
		);
		$load = $this->readProc( '/proc/loadavg', 64 );
		if ( $load !== null ) {
			$parts = preg_split( '/\s+/', trim( $load ) );
			if ( is_array( $parts ) && isset( $parts[0] ) && is_numeric( $parts[0] ) ) {
				$result['load'] = array(
					'1m'  => (float) $parts[0],
					'5m'  => isset( $parts[1] ) && is_numeric( $parts[1] ) ? (float) $parts[1] : null,
					'15m' => isset( $parts[2] ) && is_numeric( $parts[2] ) ? (float) $parts[2] : null,
				);
				$result['load_available'] = true;
				$result['load_reason']    = '';
			}
		}
		$meminfo = $this->readProc( '/proc/meminfo', 4096 );
		if ( $meminfo !== null && preg_match( '/MemTotal:\s+(\d+)/', $meminfo, $total ) ) {
			$available = null;
			if ( preg_match( '/MemAvailable:\s+(\d+)/', $meminfo, $free ) ) {
				$available = (int) $free[1] * 1024;
			}
			$result['memory'] = array(
				'total'     => (int) $total[1] * 1024,
				'available' => $available,
			);
			$result['memory_available'] = true;
			$result['memory_reason']    = '';
		}
		return $result;
	}

	/**
	 * Reads one fixed proc file. This is not a general file reader.
	 *
	 * @param string $path   Allowed proc path.
	 * @param int    $length Maximum bytes.
	 * @return string|null
	 */
	private function readProc( $path, $length ) {
		if ( $path !== '/proc/loadavg' && $path !== '/proc/meminfo' ) {
			return null;
		}
		try {
			if ( ! @is_readable( $path ) ) {
				return null;
			}
			$raw = @file_get_contents( $path, false, null, 0, $length );
		} catch ( \Throwable $exception ) {
			unset( $exception );
			return null;
		}
		return is_string( $raw ) ? $raw : null;
	}

	/**
	 * @return string
	 */
	private function objectCacheClass() {
		if ( ! isset( $GLOBALS['wp_object_cache'] ) || ! is_object( $GLOBALS['wp_object_cache'] ) ) {
			return '';
		}
		return get_class( $GLOBALS['wp_object_cache'] );
	}
}
