<?php
/**
 * Speed tests.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

use Almasland\Diagnostic\Admin\Presentation;
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'Server-side loopback', 'almasland-diagnostic' ); ?></h2>
	<p><?php esc_html_e( 'PHP requests one page on this site and records how long the HTML took to come back. That is not browser Time to First Byte, and it does not include FCP, LCP, CLS, or TBT. Targets are limited to this site’s own permalinks.', 'almasland-diagnostic' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ald-form">
		<input type="hidden" name="action" value="ald_loopback">
		<?php wp_nonce_field( 'ald_loopback' ); ?>
		<?php include __DIR__ . '/target-fields.php'; ?>
		<button class="button button-primary" type="submit"><?php esc_html_e( 'Measure loopback', 'almasland-diagnostic' ); ?></button>
	</form>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'PageSpeed Insights', 'almasland-diagnostic' ); ?></h2>
	<?php if ( empty( $data['has_api_key'] ) ) : ?>
		<p><?php esc_html_e( 'Not available. Browser lab metrics need a PageSpeed Insights API key in Settings. PHP cannot calculate them.', 'almasland-diagnostic' ); ?></p>
	<?php else : ?>
		<p><?php esc_html_e( 'A manual test asks Google for one lab run. Field data is stored separately when Google returns it, and it is not mixed into the lab score. Tests are limited to five an hour.', 'almasland-diagnostic' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ald-form">
			<input type="hidden" name="action" value="ald_pagespeed">
			<?php wp_nonce_field( 'ald_pagespeed' ); ?>
			<?php include __DIR__ . '/target-fields.php'; ?>
			<label><?php esc_html_e( 'Strategy', 'almasland-diagnostic' ); ?>
				<select name="strategy">
					<option value="mobile"><?php esc_html_e( 'Mobile', 'almasland-diagnostic' ); ?></option>
					<option value="desktop"><?php esc_html_e( 'Desktop', 'almasland-diagnostic' ); ?></option>
				</select>
			</label>
			<button class="button" type="submit"><?php esc_html_e( 'Run PageSpeed', 'almasland-diagnostic' ); ?></button>
		</form>
	<?php endif; ?>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'Saved tests', 'almasland-diagnostic' ); ?></h2>
	<?php if ( empty( $data['tests'] ) ) : ?>
		<p><?php esc_html_e( 'No tests have been stored.', 'almasland-diagnostic' ); ?></p>
	<?php else : ?>
		<?php foreach ( $data['tests'] as $test ) : ?>
			<article class="ald-subcard">
				<h3><?php echo esc_html( (string) $test['created_at'] . ' UTC · ' . $test['test_type'] . ( $test['strategy'] !== '' ? ' · ' . $test['strategy'] : '' ) ); ?></h3>
				<p><?php echo esc_html( (string) $test['target_path'] ); ?></p>
				<ul class="ald-list">
					<li><?php echo $test['http_status'] === null ? esc_html__( 'HTTP status: Not available', 'almasland-diagnostic' ) : esc_html( 'HTTP ' . $test['http_status'] ); ?></li>
					<li><?php echo $test['duration_ms'] === null ? esc_html__( 'Duration: Not available', 'almasland-diagnostic' ) : esc_html( $test['duration_ms'] . ' ms' ); ?></li>
					<li><?php echo $test['body_bytes'] === null ? '' : esc_html__( 'HTML size: ', 'almasland-diagnostic' ) . Presentation::bytes( $test['body_bytes'] ); ?></li>
					<li><?php echo $test['lab_score'] === null ? esc_html__( 'Lab score: Not available', 'almasland-diagnostic' ) : esc_html( 'Lab score: ' . $test['lab_score'] ); ?></li>
					<?php if ( $test['error_message'] !== '' ) : ?>
						<li><?php echo esc_html( $test['error_message'] ); ?></li>
					<?php endif; ?>
				</ul>
				<?php if ( ! empty( $test['metrics']['lab_metrics'] ) && is_array( $test['metrics']['lab_metrics'] ) ) : ?>
					<h4><?php esc_html_e( 'Laboratory', 'almasland-diagnostic' ); ?></h4>
					<ul class="ald-list">
						<?php foreach ( $test['metrics']['lab_metrics'] as $name => $metric ) : ?>
							<li><?php echo esc_html( $name . ': ' . ( isset( $metric['display'] ) && $metric['display'] !== '' ? $metric['display'] : $metric['numeric_value'] ) ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( ! empty( $test['metrics']['field_metrics'] ) && is_array( $test['metrics']['field_metrics'] ) ) : ?>
					<h4><?php esc_html_e( 'Field data', 'almasland-diagnostic' ); ?><?php echo ! empty( $test['metrics']['field_origin_fallback'] ) ? esc_html__( ' (origin fallback)', 'almasland-diagnostic' ) : ''; ?></h4>
					<ul class="ald-list">
						<?php foreach ( $test['metrics']['field_metrics'] as $name => $metric ) : ?>
							<li><?php echo esc_html( $name . ': ' . ( isset( $metric['percentile'] ) ? (string) $metric['percentile'] : '' ) . ' ' . ( isset( $metric['category'] ) ? $metric['category'] : '' ) ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( ! empty( $test['metrics']['note'] ) ) : ?>
					<p class="ald-muted"><?php echo esc_html( (string) $test['metrics']['note'] ); ?></p>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	<?php endif; ?>
</section>
