<?php
/**
 * Exports.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'Share with a host', 'almasland-diagnostic' ); ?></h2>
	<p><?php esc_html_e( 'Exports contain measured findings, the latest database scan, and sample aggregates. They omit the PageSpeed API key, database password, raw SQL, and customer data. Sections that were not measured stay labeled Not available.', 'almasland-diagnostic' ); ?></p>
	<?php if ( empty( $data['has_score'] ) ) : ?>
		<p class="ald-muted"><?php esc_html_e( 'No score has been saved yet. The export will say so instead of filling one in.', 'almasland-diagnostic' ); ?></p>
	<?php endif; ?>
	<div class="ald-actions">
		<?php foreach ( array( 'html' => __( 'HTML report', 'almasland-diagnostic' ), 'json' => __( 'JSON', 'almasland-diagnostic' ), 'csv' => __( 'Findings CSV', 'almasland-diagnostic' ) ) as $format => $label ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ald_export">
				<input type="hidden" name="format" value="<?php echo esc_attr( $format ); ?>">
				<?php wp_nonce_field( 'ald_export' ); ?>
				<button class="button<?php echo $format === 'html' ? ' button-primary' : ''; ?>" type="submit"><?php echo esc_html( $label ); ?></button>
			</form>
		<?php endforeach; ?>
	</div>
</section>
