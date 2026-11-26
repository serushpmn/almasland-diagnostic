<?php
/**
 * Scan button.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ald-inline-form">
	<input type="hidden" name="action" value="ald_run_scan">
	<?php wp_nonce_field( 'ald_run_scan' ); ?>
	<button type="submit" class="button button-primary"><?php esc_html_e( 'Run read-only scan', 'almasland-diagnostic' ); ?></button>
</form>
