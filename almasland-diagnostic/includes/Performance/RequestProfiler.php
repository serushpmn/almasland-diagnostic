<?php
/**
 * Records a sampled request at shutdown. The sample write is not included in the stored duration.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Performance;

use Almasland\Diagnostic\Core\Config;
use Almasland\Diagnostic\Storage\RequestRepository;
use Almasland\Diagnostic\Support\Bytes;
use Almasland\Diagnostic\Support\Json;
use Almasland\Diagnostic\Support\RequestPath;

defined( 'ABSPATH' ) || exit;

final class RequestProfiler {

	/** @var HttpTimer */
	private $http;

	public function __construct() {
		$this->http = new HttpTimer();
	}

	public function register() {
		$this->http->register();
		add_action( 'shutdown', array( $this, 'persist' ), 0 );
	}

	public function persist() {
		QueryCapture::stop();

		$runtime  = Config::runtime();
		$profiled = QueryCapture::wasStarted();
		if ( ! $profiled && ! $this->selected( $runtime ) ) {
			return;
		}

		$reliable = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) && is_numeric( $_SERVER['REQUEST_TIME_FLOAT'] );
		$started  = $reliable ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );
		$duration = $reliable ? ( microtime( true ) - $started ) * 1000 : null;

		global $wpdb;
		$query_count = isset( $wpdb->num_queries ) ? (int) $wpdb->num_queries : null;
		$log         = ( isset( $wpdb->queries ) && is_array( $wpdb->queries ) ) ? $wpdb->queries : array();
		$memory      = memory_get_peak_usage( true );
		$limit       = Bytes::fromIni( ini_get( 'memory_limit' ) );
		$http        = $this->http->summary();

		$collector_started = microtime( true );
		$scope             = $this->scope( $profiled );
		$summary           = array(
			'duration_reliable' => $reliable,
			'query_log_scope'   => $scope,
			'http_hosts'        => $http['hosts'],
		);
		if ( $scope === 'after_plugin_load' ) {
			$summary['query_time_note'] = 'Query time starts when this plugin loaded. Queries made by WordPress before plugins load are not included. Define SAVEQUERIES in wp-config.php, before WordPress boots, for a complete log. This plugin does not edit wp-config.php.';
		}
		if ( defined( 'SAVEQUERIES' ) && SAVEQUERIES && ! $profiled ) {
			$summary['savequeries_preexisting'] = true;
		}

		$query_time = null;
		$slow_count = null;
		if ( $scope !== 'unavailable' && $log !== array() ) {
			$built = QuerySummary::build( $log, isset( $runtime['slow_ms'] ) ? (int) $runtime['slow_ms'] : 50 );
			if ( QueryCapture::truncated() ) {
				$built['trace_truncated'] = true;
			}
			$query_time = $built['total_query_time_ms'];
			$slow_count = $built['slow_query_count'];
			$summary    = array_merge( $summary, $built );
		} elseif ( $scope !== 'unavailable' && $query_count === 0 ) {
			$query_time = 0.0;
			$slow_count = 0;
		}

		$path    = RequestPath::fromRequest( $_SERVER, $this->safePageParam() );
		$context = $this->woocommerceContext();
		$row     = array(
			'created_at'         => gmdate( 'Y-m-d H:i:s' ),
			'request_type'       => RequestClassifier::type( $this->flags() ),
			'duration_ms'        => $duration === null ? 0 : round( $duration, 3 ),
			'query_time_ms'      => $query_time,
			'query_count'        => $query_count,
			'slow_query_count'   => $slow_count,
			'peak_memory_bytes'  => (int) $memory,
			'memory_limit_bytes' => $limit === null ? 0 : (int) $limit,
			'http_time_ms'       => $http['request_count'] > 0 ? $http['time_ms'] : null,
			'http_request_count' => $http['request_count'] > 0 ? $http['request_count'] : null,
			'http_failure_count' => $http['request_count'] > 0 ? $http['failure_count'] : null,
			'is_woocommerce'     => $context !== 'none' ? 1 : 0,
			'wc_context'         => $context,
			'is_self'            => $this->isSelf( $path ) ? 1 : 0,
			'profiled'           => $profiled ? 1 : 0,
			'query_log_scope'    => $scope,
			'url_path'           => $path,
			'summary'            => '',
		);
		if ( ! $reliable ) {
			$summary['duration_note'] = 'REQUEST_TIME_FLOAT was missing, so request duration was not stored as a measurement.';
			$row['duration_ms']      = 0;
		}
		$row['summary']     = Json::encodeLimited( $summary );
		$row['collector_ms'] = round( ( microtime( true ) - $collector_started ) * 1000, 3 );

		( new RequestRepository() )->insert( $row );
	}

	/**
	 * @param array<string,int> $runtime Runtime flags.
	 * @return bool
	 */
	private function selected( array $runtime ) {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}
		$action = ( isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ) ? $_REQUEST['action'] : '';
		if ( $action === 'heartbeat' && ! empty( $runtime['skip_heartbeat'] ) ) {
			return false;
		}
		$divisor = isset( $runtime['sample_divisor'] ) ? (int) $runtime['sample_divisor'] : 20;
		if ( $divisor < 1 ) {
			$divisor = 20;
		}
		return mt_rand( 1, $divisor ) === 1;
	}

	/**
	 * @param bool $profiled Whether file-level capture ran.
	 * @return string
	 */
	private function scope( $profiled ) {
		if ( $profiled ) {
			return QueryCapture::scope() !== '' ? QueryCapture::scope() : 'after_plugin_load';
		}
		if ( defined( 'SAVEQUERIES' ) && SAVEQUERIES ) {
			return 'full_preexisting';
		}
		return 'unavailable';
	}

	/**
	 * @return array<string,bool>
	 */
	private function flags() {
		return array(
			'cli'   => defined( 'WP_CLI' ) && WP_CLI,
			'cron'  => function_exists( 'wp_doing_cron' ) ? wp_doing_cron() : ( defined( 'DOING_CRON' ) && DOING_CRON ),
			'rest'  => defined( 'REST_REQUEST' ) && REST_REQUEST,
			'ajax'  => function_exists( 'wp_doing_ajax' ) ? wp_doing_ajax() : ( defined( 'DOING_AJAX' ) && DOING_AJAX ),
			'admin' => is_admin(),
		);
	}

	/**
	 * @param string $path Stored path.
	 * @return bool
	 */
	private function isSelf( $path ) {
		if ( strpos( $path, 'almasland-diagnostic' ) !== false ) {
			return true;
		}
		$action = ( isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ) ? $_REQUEST['action'] : '';
		return strpos( $action, 'ald_' ) === 0;
	}

	/**
	 * @return array<string,string>
	 */
	private function safePageParam() {
		if ( ! isset( $_GET['page'] ) || ! is_string( $_GET['page'] ) ) {
			return array();
		}
		$page = wp_unslash( $_GET['page'] );
		return array( 'page' => is_string( $page ) ? $page : '' );
	}

	/**
	 * @return string
	 */
	private function woocommerceContext() {
		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			$ajax = ( isset( $_REQUEST['wc-ajax'] ) && is_string( $_REQUEST['wc-ajax'] ) ) ? $_REQUEST['wc-ajax'] : '';
			$known = array( 'checkout', 'update_order_review', 'get_refreshed_fragments', 'apply_coupon', 'remove_coupon' );
			if ( in_array( $ajax, $known, true ) ) {
				return $ajax === 'update_order_review' ? 'checkout' : ( $ajax === 'get_refreshed_fragments' ? 'cart' : 'wc-ajax' );
			}
			return 'none';
		}

		$route = '';
		if ( isset( $GLOBALS['wp'] ) && is_object( $GLOBALS['wp'] ) && isset( $GLOBALS['wp']->query_vars['rest_route'] ) ) {
			$route = (string) $GLOBALS['wp']->query_vars['rest_route'];
		}
		if ( $route !== '' && strpos( $route, '/wc/' ) === 0 ) {
			return 'rest_wc';
		}
		if ( is_admin() ) {
			return 'none';
		}

		$context = 'none';
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			$context = 'cart';
		} elseif ( function_exists( 'is_checkout' ) && is_checkout() ) {
			$context = 'checkout';
		} elseif ( function_exists( 'is_account_page' ) && is_account_page() ) {
			$context = 'account';
		} elseif ( function_exists( 'is_product' ) && is_product() ) {
			$context = 'product';
		} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$context = 'product_category';
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$context = 'shop';
		} elseif ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			$context = 'woocommerce';
		}
		return RequestClassifier::woocommerceContext( array( 'context' => $context ) );
	}
}
