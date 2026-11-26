<?php
/**
 * Shared target fields. No free-form URL.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;
?>
<label><?php esc_html_e( 'Page', 'almasland-diagnostic' ); ?>
	<select name="target">
		<option value="homepage"><?php esc_html_e( 'Homepage', 'almasland-diagnostic' ); ?></option>
		<?php if ( ! empty( $data['woocommerce'] ) ) : ?>
			<option value="shop"><?php esc_html_e( 'Shop', 'almasland-diagnostic' ); ?></option>
			<option value="cart"><?php esc_html_e( 'Cart', 'almasland-diagnostic' ); ?></option>
			<option value="checkout"><?php esc_html_e( 'Checkout', 'almasland-diagnostic' ); ?></option>
			<option value="account"><?php esc_html_e( 'My Account', 'almasland-diagnostic' ); ?></option>
			<option value="product"><?php esc_html_e( 'A published product', 'almasland-diagnostic' ); ?></option>
			<option value="category"><?php esc_html_e( 'A product category', 'almasland-diagnostic' ); ?></option>
		<?php endif; ?>
	</select>
</label>
<label><?php esc_html_e( 'Product ID', 'almasland-diagnostic' ); ?>
	<input type="number" name="product_id" min="0" step="1" value="0">
</label>
<label><?php esc_html_e( 'Category ID', 'almasland-diagnostic' ); ?>
	<input type="number" name="term_id" min="0" step="1" value="0">
</label>
