<?php
/**
 * Read-only view of WP-Cron. It does not run or reschedule anything.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Cron;

use Almasland\Diagnostic\Performance\ComponentResolver;

defined( 'ABSPATH' ) || exit;

final class CronInspector {

	/**
	 * @return array<string,mixed>
	 */
	public function inspect() {
		if ( ! function_exists( '_get_cron_array' ) ) {
			return array(
				'available' => false,
				'reason'    => 'WP-Cron is not loaded.',
			);
		}

		$cron = _get_cron_array();
		if ( ! is_array( $cron ) ) {
			return array(
				'available' => false,
				'reason'    => 'The cron array could not be read.',
			);
		}

		$now      = time();
		$grace    = $now - 900;
		$events    = 0;
		$overdue   = 0;
		$hooks     = array();
		$upcoming  = array();
		$inspected = 0;
		$truncated = false;

		foreach ( $cron as $timestamp => $hook_group ) {
			if ( $events >= 2000 ) {
				$truncated = true;
				break;
			}
			if ( ! is_array( $hook_group ) ) {
				continue;
			}
			foreach ( $hook_group as $hook => $instances ) {
				if ( ! is_array( $instances ) ) {
					continue;
				}
				foreach ( $instances as $instance ) {
					$events++;
					if ( ! isset( $hooks[ $hook ] ) ) {
						$hooks[ $hook ] = 0;
					}
					$hooks[ $hook ]++;
					$is_overdue = is_numeric( $timestamp ) && (int) $timestamp < $grace;
					if ( $is_overdue ) {
						$overdue++;
					}
					if ( $inspected < 40 ) {
						$upcoming[] = array(
							'hook'      => (string) $hook,
							'timestamp' => (int) $timestamp,
							'overdue'   => $is_overdue,
							'schedule'  => ( is_array( $instance ) && isset( $instance['schedule'] ) ) ? (string) $instance['schedule'] : '',
							'component' => $inspected < 25 ? $this->componentForHook( (string) $hook ) : '',
						);
						$inspected++;
					}
				}
			}
		}

		usort(
			$upcoming,
			static function ( $a, $b ) {
				return $a['timestamp'] - $b['timestamp'];
			}
		);

		$busy = array();
		foreach ( $hooks as $hook => $count ) {
			if ( $count > 15 ) {
				$busy[] = array(
					'hook'  => (string) $hook,
					'count' => $count,
				);
			}
		}
		usort(
			$busy,
			static function ( $a, $b ) {
				return $b['count'] - $a['count'];
			}
		);

		return array(
			'available'       => true,
			'event_count'     => $events,
			'hook_count'      => count( $hooks ),
			'overdue_count'   => $overdue,
			'overdue_grace'   => 900,
			'disable_wp_cron' => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			'upcoming'        => array_slice( $upcoming, 0, 30 ),
			'busy_hooks'      => array_slice( $busy, 0, 10 ),
			'truncated'       => $truncated,
			'reason'          => $truncated ? 'Inspection stopped early. Counts cover only the events that were read.' : '',
		);
	}

	/**
	 * @param string $hook Cron hook.
	 * @return string
	 */
	private function componentForHook( $hook ) {
		global $wp_filter;
		if ( ! isset( $wp_filter[ $hook ] ) || ! is_object( $wp_filter[ $hook ] ) || empty( $wp_filter[ $hook ]->callbacks ) ) {
			return '';
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
			if ( ! is_array( $callbacks ) ) {
				continue;
			}
			foreach ( $callbacks as $callback ) {
				if ( ! is_array( $callback ) || ! isset( $callback['function'] ) ) {
					continue;
				}
				$file = $this->callbackFile( $callback['function'] );
				if ( $file === '' ) {
					continue;
				}
				$component = ComponentResolver::fromPath(
					$file,
					array(
						'self'    => defined( 'ALD_PATH' ) ? ALD_PATH : '',
						'plugins' => defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : '',
						'mu'      => defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : '',
						'themes'  => function_exists( 'get_theme_root' ) ? (string) get_theme_root() : '',
					)
				);
				if ( is_array( $component ) && $component['type'] !== 'unknown' ) {
					return $component['label'];
				}
			}
		}
		return '';
	}

	/**
	 * @param mixed $callback Hook callback.
	 * @return string
	 */
	private function callbackFile( $callback ) {
		try {
			if ( is_string( $callback ) && function_exists( $callback ) ) {
				$reflection = new \ReflectionFunction( $callback );
			} elseif ( $callback instanceof \Closure ) {
				$reflection = new \ReflectionFunction( $callback );
			} elseif ( is_array( $callback ) && isset( $callback[0], $callback[1] ) && is_string( $callback[1] ) ) {
				$reflection = new \ReflectionMethod( $callback[0], $callback[1] );
			} else {
				return '';
			}
			$file = $reflection->getFileName();
			return is_string( $file ) ? $file : '';
		} catch ( \Throwable $exception ) {
			unset( $exception );
			return '';
		}
	}
}
