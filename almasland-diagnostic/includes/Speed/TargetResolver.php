<?php
/**
 * Builds speed-test URLs that stay on this site.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Speed;

use Almasland\Diagnostic\Support\UrlPolicy;

defined( 'ABSPATH' ) || exit;

final class TargetResolver {

	/**
	 * @param string $target     Whitelisted target.
	 * @param int    $product_id Product ID when target is product.
	 * @param int    $term_id    Category ID when target is category.
	 * @return array{ok:bool,url:string,path:string,error:string}
	 */
	public function resolve( $target, $product_id, $term_id ) {
		$target = (string) $target;
		if ( $target === 'homepage' ) {
			return $this->accept( home_url( '/' ) );
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->fail( 'WooCommerce is not active, so only the homepage can be measured.' );
		}

		if ( $target === 'shop' || $target === 'cart' || $target === 'checkout' || $target === 'account' ) {
			$key = $target === 'account' ? 'myaccount' : $target;
			if ( ! function_exists( 'wc_get_page_permalink' ) ) {
				return $this->fail( 'WooCommerce did not provide page permalinks.' );
			}
			$url = wc_get_page_permalink( $key );
			if ( ! is_string( $url ) || $url === '' ) {
				return $this->fail( 'That WooCommerce page does not have a permalink.' );
			}
			return $this->accept( $url );
		}

		if ( $target === 'product' ) {
			$post = get_post( (int) $product_id );
			if ( ! $post instanceof \WP_Post || $post->post_type !== 'product' || $post->post_status !== 'publish' ) {
				return $this->fail( 'Enter the ID of a published product. Arbitrary URLs are not accepted.' );
			}
			$url = get_permalink( $post );
			return is_string( $url ) ? $this->accept( $url ) : $this->fail( 'The product permalink could not be read.' );
		}

		if ( $target === 'category' ) {
			$term = get_term( (int) $term_id, 'product_cat' );
			if ( ! $term instanceof \WP_Term ) {
				return $this->fail( 'Enter a product category ID. Arbitrary URLs are not accepted.' );
			}
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) || ! is_string( $url ) ) {
				return $this->fail( 'The category permalink could not be read.' );
			}
			return $this->accept( $url );
		}

		return $this->fail( 'That target is not available.' );
	}

	/**
	 * @param string $url Absolute URL.
	 * @return array{ok:bool,url:string,path:string,error:string}
	 */
	private function accept( $url ) {
		$home = UrlPolicy::parse( home_url( '/' ) );
		$host = is_array( $home ) && isset( $home['host'] ) ? (string) $home['host'] : '';
		if ( ! UrlPolicy::isHttpUrlOnHost( $url, $host ) ) {
			return $this->fail( 'The permalink host does not match this site, so the request was refused.' );
		}
		$parts = UrlPolicy::parse( $url );
		$path  = is_array( $parts ) && isset( $parts['path'] ) && is_string( $parts['path'] ) && $parts['path'] !== '' ? $parts['path'] : '/';
		return array(
			'ok'    => true,
			'url'   => $url,
			'path'  => substr( $path, 0, 191 ),
			'error' => '',
		);
	}

	/**
	 * @param string $error Error text.
	 * @return array{ok:bool,url:string,path:string,error:string}
	 */
	private function fail( $error ) {
		return array(
			'ok'    => false,
			'url'   => '',
			'path'  => '',
			'error' => $error,
		);
	}
}
