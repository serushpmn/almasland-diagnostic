<?php
/**
 * Plugin bootstrap.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

use Almasland\Diagnostic\Admin\Actions;
use Almasland\Diagnostic\Admin\Menu;
use Almasland\Diagnostic\Monitoring\Maintenance;
use Almasland\Diagnostic\Performance\RequestProfiler;
use Almasland\Diagnostic\Storage\Migrator;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function registerHooks() {
		register_activation_hook( ALD_FILE, array( Activator::class, 'activate' ) );
		register_deactivation_hook( ALD_FILE, array( Deactivator::class, 'deactivate' ) );

		add_action( 'before_woocommerce_init', array( __CLASS__, 'declareWooCompatibility' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'boot' ) );
	}

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'loadTextDomain' ) );
		add_action( 'wp_initialize_site', array( Activator::class, 'onNewSite' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ALD_FILE ), array( __CLASS__, 'actionLinks' ) );

		( new Maintenance() )->register();

		if ( is_admin() ) {
			( new Migrator() )->maybeUpgrade();
			( new Menu() )->register();
			( new Actions() )->register();
		}

		if ( Config::monitoringEnabled() ) {
			( new RequestProfiler() )->register();
		}
	}

	public static function loadTextDomain() {
		load_plugin_textdomain( 'almasland-diagnostic', false, dirname( plugin_basename( ALD_FILE ) ) . '/languages' );
	}

	public static function declareWooCompatibility() {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ALD_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ALD_FILE, true );
	}

	/**
	 * @param array<int,string> $links Plugin action links.
	 * @return array<int,string>
	 */
	public static function actionLinks( $links ) {
		if ( ! is_array( $links ) ) {
			$links = array();
		}
		$url = admin_url( 'admin.php?page=almasland-diagnostic' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Diagnostics', 'almasland-diagnostic' ) . '</a>'
		);
		return $links;
	}
}
