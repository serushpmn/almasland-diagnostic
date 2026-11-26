<?php
/**
 * Cron inspection.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

$cron = $data['cron'];
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'WP-Cron', 'almasland-diagnostic' ); ?></h2>
	<p><?php esc_html_e( 'This list is read from the stored schedule. Nothing is run or rescheduled. wp-cron.php is not requested, because that would execute due events.', 'almasland-diagnostic' ); ?></p>
	<?php if ( empty( $cron['available'] ) ) : ?>
		<p><?php echo esc_html( isset( $cron['reason'] ) ? (string) $cron['reason'] : __( 'Not available', 'almasland-diagnostic' ) ); ?></p>
	<?php else : ?>
		<div class="ald-stats">
			<div><span><?php esc_html_e( 'Events', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) $cron['event_count'] ); ?></strong></div>
			<div><span><?php esc_html_e( 'Hooks', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) $cron['hook_count'] ); ?></strong></div>
			<div><span><?php esc_html_e( 'Overdue after 15 min', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) $cron['overdue_count'] ); ?></strong></div>
			<div><span><?php esc_html_e( 'DISABLE_WP_CRON', 'almasland-diagnostic' ); ?></span><strong><?php echo ! empty( $cron['disable_wp_cron'] ) ? esc_html__( 'Yes', 'almasland-diagnostic' ) : esc_html__( 'No', 'almasland-diagnostic' ); ?></strong></div>
		</div>
		<?php if ( ! empty( $cron['reason'] ) ) : ?>
			<p class="ald-muted"><?php echo esc_html( (string) $cron['reason'] ); ?></p>
		<?php endif; ?>
		<div class="ald-table-wrap">
			<table class="ald-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Hook', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'When (UTC)', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Schedule', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Callback file', 'almasland-diagnostic' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $cron['upcoming'] as $event ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $event['hook'] ); ?><?php echo ! empty( $event['overdue'] ) ? ' · overdue' : ''; ?></td>
							<td><?php echo esc_html( gmdate( 'Y-m-d H:i', (int) $event['timestamp'] ) ); ?></td>
							<td><?php echo $event['schedule'] === '' ? esc_html__( 'Single event', 'almasland-diagnostic' ) : esc_html( (string) $event['schedule'] ); ?></td>
							<td><?php echo $event['component'] === '' ? esc_html__( 'Not registered in this request', 'almasland-diagnostic' ) : esc_html( (string) $event['component'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if ( ! empty( $cron['busy_hooks'] ) ) : ?>
			<h3><?php esc_html_e( 'Hooks with many events', 'almasland-diagnostic' ); ?></h3>
			<ul class="ald-list">
				<?php foreach ( $cron['busy_hooks'] as $hook ) : ?>
					<li><?php echo esc_html( $hook['hook'] . ' · ' . $hook['count'] ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p class="ald-muted"><?php esc_html_e( 'A high count can be normal per-item work. It is not labeled a duplicate bug from the count alone.', 'almasland-diagnostic' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'Loopback', 'almasland-diagnostic' ); ?></h2>
	<p><?php esc_html_e( 'The speed-test screen can request this site’s own homepage or a WooCommerce page. That checks whether the server can reach itself. It does not trigger cron.', 'almasland-diagnostic' ); ?></p>
	<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=almasland-diagnostic-speed' ) ); ?>"><?php esc_html_e( 'Open speed tests', 'almasland-diagnostic' ); ?></a></p>
</section>
