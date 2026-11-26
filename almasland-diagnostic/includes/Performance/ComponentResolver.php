<?php
/**
 * Maps a stack frame or caller string to a plugin, theme, or core.
 *
 * This identifies the caller of a database query. It is not a CPU profile.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

defined( 'ABSPATH' ) || exit;

final class ComponentResolver {

	/**
	 * @param array<int,array<string,mixed>> $trace debug_backtrace frames, newest first.
	 * @param array<string,string>           $roots Normalized roots: self, plugins, mu, content, themes.
	 * @return array{key:string,label:string,type:string,via:string}
	 */
	public static function fromTrace( array $trace, array $roots ) {
		$roots = self::normalizeRoots( $roots );
		$core  = null;

		foreach ( $trace as $frame ) {
			$file = isset( $frame['file'] ) ? self::normalize( (string) $frame['file'] ) : '';
			if ( $file === '' || self::isDatabaseFile( $file ) ) {
				continue;
			}
			$component = self::fromPath( $file, $roots );
			if ( $component === null || $component['type'] === 'self' ) {
				continue;
			}
			$component['via'] = 'file_trace';
			if ( $component['type'] !== 'core' ) {
				return $component;
			}
			if ( $core === null ) {
				$core = $component;
			}
		}

		if ( $core !== null ) {
			return $core;
		}
		return self::unknown( 'file_trace' );
	}

	/**
	 * Best-effort parse of wp_debug_backtrace_summary() output.
	 *
	 * @param string $caller Oldest-first caller string.
	 * @return array{key:string,label:string,type:string,via:string}
	 */
	public static function fromCaller( $caller ) {
		$caller = self::normalize( (string) $caller );
		$best   = null;
		$bestAt = -1;
		$patterns = array(
			'plugin'    => '#/plugins/([^/\'"\s]+)#',
			'theme'     => '#/themes/([^/\'"\s]+)#',
			'mu-plugin' => '#/mu-plugins/([^/\'"\s]+)#',
		);

		$saw_self = false;
		foreach ( $patterns as $type => $pattern ) {
			if ( ! preg_match_all( $pattern, $caller, $found, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $found[1] as $hit ) {
				$slug = (string) $hit[0];
				if ( $slug === 'almasland-diagnostic' ) {
					$saw_self = true;
					continue;
				}
				$position = (int) $hit[1];
				if ( $position < $bestAt ) {
					continue;
				}
				$bestAt = $position;
				$best   = self::typed( $type, $type . ':' . $slug, $slug, 'caller_string' );
			}
		}

		if ( $best !== null ) {
			return $best;
		}

		if ( preg_match( '#/wp-includes/|/wp-admin/#', $caller ) ) {
			return self::typed( 'core', 'core', 'WordPress Core', 'caller_string' );
		}
		if ( $saw_self ) {
			return self::typed( 'self', 'self', 'Almasland Diagnostic', 'caller_string' );
		}
		return self::unknown( 'caller_string' );
	}

	/**
	 * @param string               $file  Absolute or normalized path.
	 * @param array<string,string> $roots Roots.
	 * @return array{key:string,label:string,type:string,via:string}|null
	 */
	public static function fromPath( $file, array $roots ) {
		$file  = self::normalize( $file );
		$roots = self::normalizeRoots( $roots );

		if ( $roots['self'] !== '' && strpos( $file, $roots['self'] ) !== false ) {
			return self::typed( 'self', 'self', 'Almasland Diagnostic', 'path' );
		}

		$located = self::locate( $file, $roots['plugins'], '/plugins/', 'plugin' );
		if ( $located === null ) {
			$located = self::locate( $file, $roots['mu'], '/mu-plugins/', 'mu-plugin' );
		}
		if ( $located === null ) {
			$located = self::locate( $file, $roots['themes'], '/themes/', 'theme' );
		}
		if ( $located !== null ) {
			return $located;
		}

		if ( strpos( $file, '/wp-content/' ) === false && ( strpos( $file, '/wp-includes/' ) !== false || strpos( $file, '/wp-admin/' ) !== false ) ) {
			return self::typed( 'core', 'core', 'WordPress Core', 'path' );
		}
		return null;
	}

	/**
	 * @param string $file     Normalized file.
	 * @param string $root     Normalized root without trailing slash.
	 * @param string $marker   Path marker such as /plugins/.
	 * @param string $type     Component type.
	 * @return array{key:string,label:string,type:string,via:string}|null
	 */
	private static function locate( $file, $root, $marker, $type ) {
		$relative = '';
		if ( $root !== '' && strpos( $file, $root . '/' ) === 0 ) {
			$relative = substr( $file, strlen( $root ) + 1 );
		} else {
			$position = strpos( $file, $marker );
			if ( $position === false ) {
				return null;
			}
			$relative = substr( $file, $position + strlen( $marker ) );
		}
		$slug = self::firstSegment( $relative );
		if ( $slug === '' ) {
			return null;
		}
		if ( $type === 'plugin' && $slug === 'almasland-diagnostic' ) {
			return self::typed( 'self', 'self', 'Almasland Diagnostic', 'path' );
		}
		return self::typed( $type, $type . ':' . $slug, $slug, 'path' );
	}

	/**
	 * @param string $path Path.
	 * @return string
	 */
	public static function normalize( $path ) {
		return str_replace( '\\', '/', (string) $path );
	}

	/**
	 * @param array<string,string> $roots Roots.
	 * @return array{self:string,plugins:string,mu:string,content:string,themes:string}
	 */
	private static function normalizeRoots( array $roots ) {
		$keys = array( 'self', 'plugins', 'mu', 'content', 'themes' );
		$clean = array();
		foreach ( $keys as $key ) {
			$value = isset( $roots[ $key ] ) ? rtrim( self::normalize( $roots[ $key ] ), '/' ) : '';
			$clean[ $key ] = $value;
		}
		return $clean;
	}

	/**
	 * @param string $file File path.
	 * @return bool
	 */
	private static function isDatabaseFile( $file ) {
		return substr( $file, -16 ) === 'class-wpdb.php' || substr( $file, -9 ) === 'wp-db.php';
	}

	/**
	 * @param string $relative Path under a root.
	 * @return string
	 */
	private static function firstSegment( $relative ) {
		$relative = ltrim( (string) $relative, '/' );
		$slash    = strpos( $relative, '/' );
		if ( $slash === false ) {
			return $relative;
		}
		return substr( $relative, 0, $slash );
	}

	/**
	 * @param string $type  Type.
	 * @param string $key   Stable key.
	 * @param string $label Human label.
	 * @param string $via   How it was detected.
	 * @return array{key:string,label:string,type:string,via:string}
	 */
	private static function typed( $type, $key, $label, $via ) {
		return array(
			'key'   => $key,
			'label' => $label,
			'type'  => $type,
			'via'   => $via,
		);
	}

	/**
	 * @param string $via Detection method.
	 * @return array{key:string,label:string,type:string,via:string}
	 */
	private static function unknown( $via ) {
		return self::typed( 'unknown', 'unknown', 'Unattributed', $via );
	}
}
