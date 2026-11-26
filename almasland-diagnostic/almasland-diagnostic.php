<?php
/**
 * Plugin Name:       Almasland Performance & Security Diagnostic
 * Plugin URI:        https://almasland.com
 * Description:       Measures real request cost, database structure, and server facts, then explains them without invented metrics.
 * Version:           0.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Almasland
 * Text Domain:       almasland-diagnostic
 * Domain Path:       /languages
 * WC requires at least: 6.0
 * WC tested up to:   9.4
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

define( 'ALD_VERSION', '0.1.0' );
define( 'ALD_DB_VERSION', '1' );
define( 'ALD_FILE', __FILE__ );
define( 'ALD_PATH', plugin_dir_path( __FILE__ ) );
define( 'ALD_URL', plugin_dir_url( __FILE__ ) );

require_once ALD_PATH . 'includes/Autoloader.php';

\Almasland\Diagnostic\Autoloader::register( ALD_PATH . 'includes/' );

/*
 * Advanced profiling has to decide here, before later plugins run queries.
 * The check is a single stat on a marker file. When the marker is absent
 * this returns immediately and does not define SAVEQUERIES.
 */
\Almasland\Diagnostic\Performance\QueryLogGate::maybeStart( ALD_PATH . 'storage/' );

\Almasland\Diagnostic\Core\Plugin::registerHooks();
