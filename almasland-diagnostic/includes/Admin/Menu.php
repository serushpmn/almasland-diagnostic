<?php
/**
 * WordPress admin menu.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Admin;

use Almasland\Diagnostic\Core\Capabilities;
use Almasland\Diagnostic\Core\Settings;

defined( 'ABSPATH' ) || exit;

final class Menu {

	/**
	 * @return array<string,array<string,string>>
	 */
	public static function pages() {
		return array(
			'almasland-diagnostic'            => array(
				'label'    => __( 'Overview', 'almasland-diagnostic' ),
				'title'    => __( 'Overview', 'almasland-diagnostic' ),
				'template' => 'overview.php',
			),
			'almasland-diagnostic-performance' => array(
				'label'    => __( 'Performance', 'almasland-diagnostic' ),
				'title'    => __( 'Performance', 'almasland-diagnostic' ),
				'template' => 'performance.php',
			),
			'almasland-diagnostic-profiler'   => array(
				'label'    => __( 'Plugin Profiler', 'almasland-diagnostic' ),
				'title'    => __( 'Plugin Profiler', 'almasland-diagnostic' ),
				'template' => 'profiler.php',
			),
			'almasland-diagnostic-database'   => array(
				'label'    => __( 'Database', 'almasland-diagnostic' ),
				'title'    => __( 'Database', 'almasland-diagnostic' ),
				'template' => 'database.php',
			),
			'almasland-diagnostic-security'   => array(
				'label'    => __( 'Security & IP Monitor', 'almasland-diagnostic' ),
				'title'    => __( 'Security & IP Monitor', 'almasland-diagnostic' ),
				'template' => 'security.php',
			),
			'almasland-diagnostic-server'     => array(
				'label'    => __( 'Server Health', 'almasland-diagnostic' ),
				'title'    => __( 'Server Health', 'almasland-diagnostic' ),
				'template' => 'server.php',
			),
			'almasland-diagnostic-cron'       => array(
				'label'    => __( 'Cron & Background Tasks', 'almasland-diagnostic' ),
				'title'    => __( 'Cron & Background Tasks', 'almasland-diagnostic' ),
				'template' => 'cron.php',
			),
			'almasland-diagnostic-speed'      => array(
				'label'    => __( 'Speed Tests', 'almasland-diagnostic' ),
				'title'    => __( 'Speed Tests', 'almasland-diagnostic' ),
				'template' => 'speed.php',
			),
			'almasland-diagnostic-reports'    => array(
				'label'    => __( 'Diagnostic Reports', 'almasland-diagnostic' ),
				'title'    => __( 'Diagnostic Reports', 'almasland-diagnostic' ),
				'template' => 'reports.php',
			),
			'almasland-diagnostic-settings'   => array(
				'label'    => __( 'Settings', 'almasland-diagnostic' ),
				'title'    => __( 'Settings', 'almasland-diagnostic' ),
				'template' => 'settings.php',
			),
		);
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'network_admin_menu', array( $this, 'networkMenu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_init', array( $this, 'registerSettings' ) );
	}

	public function registerSettings() {
		register_setting(
			'ald_settings_group',
			'ald_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
				'capability'        => Capabilities::capability(),
				'show_in_rest'      => false,
			)
		);
	}

	public function menu() {
		$capability = Capabilities::capability();
		add_menu_page(
			__( 'Almasland Diagnostic', 'almasland-diagnostic' ),
			__( 'Diagnostics', 'almasland-diagnostic' ),
			$capability,
			'almasland-diagnostic',
			array( $this, 'render' ),
			'dashicons-analytics',
			58
		);
		foreach ( self::pages() as $slug => $page ) {
			add_submenu_page(
				'almasland-diagnostic',
				$page['title'],
				$page['label'],
				$capability,
				$slug,
				array( $this, 'render' )
			);
		}
	}

	public function networkMenu() {
		add_menu_page(
			__( 'Almasland Diagnostic', 'almasland-diagnostic' ),
			__( 'Diagnostics', 'almasland-diagnostic' ),
			Capabilities::capability(),
			'almasland-diagnostic',
			array( $this, 'renderNetwork' ),
			'dashicons-analytics',
			58
		);
	}

	public function renderNetwork() {
		if ( ! Capabilities::currentUserCan() ) {
			Capabilities::deny();
		}
		echo '<div class="wrap ald"><h1>' . esc_html__( 'Diagnostics', 'almasland-diagnostic' ) . '</h1>';
		echo '<p>' . esc_html__( 'Network-wide scanning is not supported. Open Diagnostics inside each site. History and tables stay with that site.', 'almasland-diagnostic' ) . '</p></div>';
	}

	public function render() {
		if ( ! Capabilities::currentUserCan() ) {
			Capabilities::deny();
		}
		$pages = self::pages();
		$slug  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'almasland-diagnostic';
		if ( ! isset( $pages[ $slug ] ) ) {
			$slug = 'almasland-diagnostic';
		}
		$data     = ScreenData::build( $slug );
		$current  = $slug;
		$template = ALD_PATH . 'templates/admin/' . $pages[ $slug ]['template'];
		include ALD_PATH . 'templates/admin/header.php';
		include $template;
		include ALD_PATH . 'templates/admin/footer.php';
	}

	public function assets( $hook ) {
		unset( $hook );
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! isset( self::pages()[ $page ] ) ) {
			return;
		}
		wp_enqueue_style( 'ald-admin', ALD_URL . 'assets/css/admin.css', array(), ALD_VERSION );
		wp_enqueue_script( 'ald-admin', ALD_URL . 'assets/js/admin.js', array(), ALD_VERSION, true );
	}
}
