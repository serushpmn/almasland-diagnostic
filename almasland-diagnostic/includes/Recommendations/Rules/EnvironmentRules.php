<?php
/**
 * Findings from PHP and WordPress configuration that was actually read.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Recommendations\Rules;

use Almasland\Diagnostic\Recommendations\Finding;

defined( 'ABSPATH' ) || exit;

final class EnvironmentRules {

	/**
	 * @param array<string,mixed> $context Environment context.
	 * @return array<int,array<string,mixed>>
	 */
	public function evaluate( array $context ) {
		$findings = array();
		$php      = $this->php( $context );
		if ( $php !== null ) {
			$findings[] = $php;
		}
		foreach ( $this->memory( $context ) as $finding ) {
			$findings[] = $finding;
		}
		foreach ( array( 'display', 'opcache', 'object_cache', 'execution', 'input_vars' ) as $method ) {
			$finding = $this->$method( $context );
			if ( $finding !== null ) {
				$findings[] = $finding;
			}
		}
		return $findings;
	}

	/**
	 * @param array<string,mixed> $context Context.
	 * @return array<string,mixed>|null
	 */
	private function php( array $context ) {
		$support = isset( $context['php_support'] ) && is_array( $context['php_support'] ) ? $context['php_support'] : array();
		$status  = isset( $support['status'] ) ? (string) $support['status'] : '';
		$version = isset( $context['php_version'] ) ? (string) $context['php_version'] : '';
		if ( $version === '' || $status === '' || $status === 'supported' || $status === 'invalid' ) {
			return null;
		}
		if ( $status === 'unlisted' ) {
			return Finding::make(
				array(
					'issue_id'        => 'php.version.unlisted',
					'category'        => 'server',
					'score_category'  => 'server',
					'title'           => 'PHP ' . $version . ' is newer than this plugin’s support calendar',
					'severity'        => 'info',
					'description'     => 'The running PHP version is newer than the end-of-life dates shipped with this plugin.',
					'why_it_matters'  => 'The plugin will not call a current PHP version end of life just because its calendar does not list it yet.',
					'evidence'        => array(
						'php_version' => $version,
						'status'      => 'unlisted',
					),
					'root_cause'      => 'The plugin calendar needs an update. This is not evidence that PHP itself is unsupported.',
					'confidence'      => 'high',
					'impact'          => 'No performance or security impact is inferred from this gap.',
					'recommendation'  => 'Update this plugin when a release refreshes the PHP support dates. Keep the host on a PHP version that still receives security fixes.',
					'fix_safety'      => 'safe_diagnostic',
					'subject'         => 'PHP ' . $version,
					'score_impact'    => 0,
					'additional_information' => '',
				)
			);
		}

		$eol      = isset( $support['eol'] ) ? (string) $support['eol'] : '';
		$critical = $status === 'eol';
		return Finding::make(
			array(
				'issue_id'       => 'php.version.' . ( $critical ? 'eol' : 'ending' ),
				'category'       => 'server',
				'score_category' => 'server',
				'title'          => $critical ? 'PHP ' . $version . ' no longer receives security support' : 'PHP ' . $version . ' is close to the end of security support',
				'severity'       => $critical ? 'critical' : 'warning',
				'description'    => $critical
					? 'This site is running a PHP branch whose published security support has ended.'
					: 'This site is running a PHP branch whose published security-support date is within 90 days.',
				'why_it_matters' => 'End-of-life PHP does not get fixes for new vulnerabilities. It is also a common reason a host cannot enable newer performance features.',
				'evidence'       => array(
					'php_version'    => $version,
					'branch'         => isset( $support['branch'] ) ? $support['branch'] : '',
					'security_eol'   => $eol,
					'status'         => $status,
					'days_remaining' => isset( $support['days_remaining'] ) ? $support['days_remaining'] : null,
				),
				'root_cause'     => 'The PHP runtime installed by the host is old relative to the php.net support calendar. The theme and plugins are not the cause of this fact.',
				'confidence'     => 'high',
				'impact'         => 'Security exposure, and possible incompatibility with current WooCommerce and WordPress releases.',
				'recommendation' => 'Ask the host to move the site to a PHP version that still receives security updates. Test WooCommerce checkout on a staging copy first. PHP 7.4 in particular has been end of life since 28 November 2022.',
				'fix_safety'     => 'hosting_required',
				'subject'        => 'PHP ' . $version,
				'score_impact'   => $critical ? 45 : 12,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $context Context.
	 * @return array<int,array<string,mixed>>
	 */
	private function memory( array $context ) {
		$limit = isset( $context['memory_limit_bytes'] ) ? $context['memory_limit_bytes'] : null;
		if ( ! is_int( $limit ) && ! is_float( $limit ) ) {
			return array();
		}
		$limit = (int) $limit;
		if ( $limit < 0 ) {
			return array();
		}
		$wc = ! empty( $context['woocommerce'] );
		$observed = isset( $context['observed_memory'] ) && is_array( $context['observed_memory'] ) ? $context['observed_memory'] : array();
		$samples = isset( $observed['samples'] ) ? (int) $observed['samples'] : 0;
		$median  = isset( $observed['median_peak'] ) && is_numeric( $observed['median_peak'] ) ? (float) $observed['median_peak'] : null;
		$max     = isset( $observed['max_peak'] ) && is_numeric( $observed['max_peak'] ) ? (float) $observed['max_peak'] : null;
		$findings = array();

		if ( $samples >= 5 && $median !== null && $limit > 0 && $median > ( 0.85 * $limit ) ) {
			$findings[] = Finding::make(
				array(
					'issue_id'       => 'php.memory.observed',
					'category'       => 'server',
					'score_category' => 'server',
					'title'          => 'Sampled requests are using most of the PHP memory limit',
					'severity'       => 'warning',
					'description'    => 'The median peak memory of unprofiled sampled requests is above 85% of the configured PHP memory limit.',
					'why_it_matters' => 'Requests that cross the limit fail with a fatal error instead of slowing down gracefully.',
					'evidence'       => array(
						'memory_limit_bytes' => $limit,
						'median_peak_bytes'  => (int) $median,
						'max_peak_bytes'     => $max === null ? null : (int) $max,
						'samples'            => $samples,
					),
					'root_cause'     => 'The observed peaks are close to the limit. Which plugin allocated the memory is not identified by this measurement.',
					'confidence'     => 'high',
					'impact'         => 'Checkout, imports, or admin screens can die when a request needs a little more memory than these samples.',
					'recommendation' => 'Raise the PHP memory limit with the host if these peaks are normal for the store, and investigate the heaviest admin or import requests. This plugin will not change php.ini.',
					'fix_safety'     => 'hosting_required',
					'subject'        => 'memory_limit',
					'score_impact'   => 15,
					'additional_information' => '',
				)
			);
		}

		if ( $limit >= 268435456 ) {
			return $findings;
		}
		if ( $limit < 134217728 ) {
			$severity = 'critical';
			$impact   = 30;
			$title    = 'PHP memory limit is below 128 MB';
		} elseif ( $wc ) {
			$severity = 'warning';
			$impact   = 12;
			$title    = 'PHP memory limit is below 256 MB on a WooCommerce site';
		} else {
			$severity = 'notice';
			$impact   = 8;
			$title    = 'PHP memory limit is below 256 MB';
		}

		$findings[] = Finding::make(
			array(
				'issue_id'       => 'php.memory.limit',
				'category'       => 'server',
				'score_category' => 'server',
				'title'          => $title,
				'severity'       => $severity,
				'description'    => 'The memory_limit observed for this PHP process is ' . $limit . ' bytes.',
				'why_it_matters' => 'WooCommerce admin and checkout requests often need more than a small memory limit. This is a configuration risk, not a measured out-of-memory error.',
				'evidence'       => array(
					'memory_limit_bytes' => $limit,
					'woocommerce'        => $wc,
					'observed_samples'   => $samples,
				),
				'root_cause'     => 'The limit is set in PHP configuration. It has not been tied to a specific plugin.',
				'confidence'     => $samples >= 5 ? 'high' : 'medium',
				'impact'         => 'Large admin or checkout requests may fatal if they exceed this limit.',
				'recommendation' => 'Ask the host to raise memory_limit to at least 256 MB for WooCommerce, then re-check the observed peaks on this screen.',
				'fix_safety'     => 'hosting_required',
				'subject'        => 'memory_limit',
				'score_impact'   => $impact,
				'additional_information' => $samples < 5 ? 'Fewer than 5 sampled requests are stored, so peak usage is not yet part of this finding.' : '',
			)
		);
		return $findings;
	}

	/**
	 * @param array<string,mixed> $context Context.
	 * @return array<string,mixed>|null
	 */
	private function display( array $context ) {
		if ( empty( $context['display_errors'] ) && empty( $context['wp_debug_display'] ) ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'php.display_errors',
				'category'       => 'server',
				'score_category' => 'server',
				'title'          => 'PHP errors can be displayed to visitors',
				'severity'       => 'warning',
				'description'    => 'display_errors or WP_DEBUG_DISPLAY is on for this request.',
				'why_it_matters' => 'Displayed errors can reveal paths and plugin names, and they can break JSON and checkout responses.',
				'evidence'       => array(
					'display_errors'   => ! empty( $context['display_errors'] ),
					'wp_debug_display' => ! empty( $context['wp_debug_display'] ),
				),
				'root_cause'     => 'Debug display is enabled in PHP or wp-config.php.',
				'confidence'     => 'high',
				'impact'         => 'Information disclosure and fragile front-end responses while a notice is printed.',
				'recommendation' => 'Turn off display_errors and WP_DEBUG_DISPLAY on the live site. Keep logging to a file if you still need errors.',
				'fix_safety'     => 'admin_maintenance',
				'subject'        => 'display_errors',
				'score_impact'   => 15,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $context Context.
	 * @return array<string,mixed>|null
	 */
	private function opcache( array $context ) {
		$state = isset( $context['opcache']['state'] ) ? (string) $context['opcache']['state'] : 'unavailable';
		if ( $state !== 'disabled' ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'php.opcache.disabled',
				'category'       => 'server',
				'score_category' => 'server',
				'title'          => 'OPcache is installed but disabled',
				'severity'       => 'warning',
				'description'    => 'opcache_get_status() reported that OPcache is not enabled.',
				'why_it_matters' => 'Without OPcache, PHP recompiles files on every request. That adds CPU time that does not show up as database time.',
				'evidence'       => array( 'opcache_state' => 'disabled' ),
				'root_cause'     => 'The OPcache extension is present and reports itself disabled. The cause of the disablement is host configuration.',
				'confidence'     => 'high',
				'impact'         => 'Higher CPU cost on every PHP request.',
				'recommendation' => 'Ask the host to enable OPcache for this PHP version. This plugin cannot enable it.',
				'fix_safety'     => 'hosting_required',
				'subject'        => 'opcache',
				'score_impact'   => 10,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $context Context.
	 * @return array<string,mixed>|null
	 */
	private function object_cache( array $context ) {
		if ( empty( $context['woocommerce'] ) ) {
			return null;
		}
		if ( ! empty( $context['object_cache'] ) ) {
			return null;
		}
		$dropin = ! empty( $context['object_cache_dropin'] );
		return Finding::make(
			array(
				'issue_id'       => $dropin ? 'cache.object.dropin_inactive' : 'cache.object.absent',
				'category'       => 'server',
				'score_category' => 'server',
				'title'          => $dropin ? 'An object-cache drop-in is present but WordPress is not using an external cache' : 'WooCommerce is running without an external object cache',
				'severity'       => $dropin ? 'warning' : 'notice',
				'description'    => $dropin
					? 'object-cache.php exists, and wp_using_ext_object_cache() is false.'
					: 'wp_using_ext_object_cache() is false while WooCommerce is active.',
				'why_it_matters' => 'An object cache reduces repeated reads. Its absence is not, by itself, proof that the database is why pages are slow.',
				'evidence'       => array(
					'external_object_cache' => false,
					'dropin_present'        => $dropin,
					'cache_class'           => isset( $context['object_cache_class'] ) ? (string) $context['object_cache_class'] : '',
				),
				'root_cause'     => $dropin ? 'The drop-in did not enable an external cache for this request. Redis or Memcached may be down, or the drop-in declined to start.' : 'No external object cache is connected.',
				'confidence'     => $dropin ? 'high' : 'medium',
				'impact'         => 'More database reads for options, products, and sessions than a persistent cache would need.',
				'recommendation' => $dropin ? 'Ask the host to check the Redis or Memcached service used by object-cache.php. Do not delete the drop-in until you know which cache it belongs to.' : 'A persistent object cache is optional. Add one only after confirming the host provides Redis or Memcached. This plugin will not install a cache drop-in.',
				'fix_safety'     => 'hosting_required',
				'subject'        => 'object-cache',
				'score_impact'   => $dropin ? 10 : 6,
				'additional_information' => '',
			)
		);
	}

	/**
	 * @param array<string,mixed> $context Context.
	 * @return array<string,mixed>|null
	 */
	private function execution( array $context ) {
		$limit = isset( $context['max_execution_time'] ) ? (int) $context['max_execution_time'] : 0;
		if ( $limit === 0 || $limit >= 30 || empty( $context['woocommerce'] ) ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'php.max_execution_time.low',
				'category'       => 'server',
				'score_category' => 'server',
				'title'          => 'PHP execution time limit is under 30 seconds',
				'severity'       => 'notice',
				'description'    => 'max_execution_time is ' . $limit . ' seconds.',
				'why_it_matters' => 'WooCommerce checkout and scheduled work sometimes run longer than a very low limit. This finding is a configuration risk, not a measured timeout.',
				'evidence'       => array( 'max_execution_time' => $limit ),
				'root_cause'     => 'The limit comes from PHP configuration.',
				'confidence'     => 'medium',
				'impact'         => 'Long requests can be killed before they finish.',
				'recommendation' => 'Ask the host for a limit of at least 60 seconds for WooCommerce admin and cron, if the host allows it.',
				'fix_safety'     => 'hosting_required',
				'subject'        => 'max_execution_time',
				'score_impact'   => 8,
				'additional_information' => 'A killed request would appear in the PHP error log, which this scan does not read.',
			)
		);
	}

	/**
	 * @param array<string,mixed> $context Context.
	 * @return array<string,mixed>|null
	 */
	private function input_vars( array $context ) {
		$limit = isset( $context['max_input_vars'] ) ? (int) $context['max_input_vars'] : 0;
		if ( $limit === 0 || $limit >= 3000 || empty( $context['woocommerce'] ) ) {
			return null;
		}
		return Finding::make(
			array(
				'issue_id'       => 'php.max_input_vars.low',
				'category'       => 'server',
				'score_category' => 'server',
				'title'          => 'max_input_vars is below 3000',
				'severity'       => 'notice',
				'description'    => 'max_input_vars is ' . $limit . '.',
				'why_it_matters' => 'Large WooCommerce product and attribute forms can silently drop fields when this limit is low.',
				'evidence'       => array( 'max_input_vars' => $limit ),
				'root_cause'     => 'PHP configuration. No dropped form was observed by this scan.',
				'confidence'     => 'medium',
				'impact'         => 'Admin saves can ignore fields past the limit.',
				'recommendation' => 'Raise max_input_vars to at least 3000 if product edits are losing fields. This plugin will not change PHP configuration.',
				'fix_safety'     => 'hosting_required',
				'subject'        => 'max_input_vars',
				'score_impact'   => 5,
				'additional_information' => '',
			)
		);
	}
}
