<?php
/**
 * Database scan results.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

use Almasland\Diagnostic\Admin\Presentation;

$scan = isset( $data['snapshot'] ) && is_array( $data['snapshot'] ) ? $data['snapshot'] : null;
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'Read-only database scan', 'almasland-diagnostic' ); ?></h2>
	<p><?php esc_html_e( 'The scan uses SELECT and information_schema. It does not delete rows, change autoload flags, add indexes, or optimize tables. Exact counts are skipped when a table is large.', 'almasland-diagnostic' ); ?></p>
	<?php include __DIR__ . '/scan-form.php'; ?>
</section>

<?php if ( ! $scan ) : ?>
	<div class="ald-card ald-empty">
		<h2><?php esc_html_e( 'No scan saved', 'almasland-diagnostic' ); ?></h2>
		<p><?php esc_html_e( 'Table sizes, autoloaded options, and WooCommerce storage are Not available until a scan succeeds.', 'almasland-diagnostic' ); ?></p>
	</div>
<?php else : ?>
	<section class="ald-stats">
		<div><span><?php esc_html_e( 'Saved (UTC)', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) ( isset( $scan['saved_at'] ) ? $scan['saved_at'] : '' ) ); ?></strong></div>
		<div><span><?php esc_html_e( 'Prefix', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) $scan['prefix'] ); ?></strong></div>
		<div><span><?php esc_html_e( 'Tables', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) $scan['table_count'] ); ?></strong></div>
		<div><span><?php esc_html_e( 'Total size', 'almasland-diagnostic' ); ?></span><strong><?php echo Presentation::bytes( $scan['total_bytes'] ); ?></strong></div>
		<div><span><?php esc_html_e( 'Autoloaded options', 'almasland-diagnostic' ); ?></span><strong><?php echo ! empty( $scan['autoload']['available'] ) ? Presentation::bytes( $scan['autoload']['bytes'] ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
	</section>

	<?php if ( ! empty( $scan['notes'] ) && is_array( $scan['notes'] ) ) : ?>
		<ul class="ald-list">
			<?php foreach ( $scan['notes'] as $note ) : ?>
				<li><?php echo esc_html( (string) $note ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( ! empty( $scan['error'] ) ) : ?>
		<p class="ald-banner"><?php echo esc_html( (string) $scan['error'] ); ?></p>
	<?php endif; ?>

	<?php $woo = isset( $scan['woocommerce'] ) && is_array( $scan['woocommerce'] ) ? $scan['woocommerce'] : array(); ?>
	<section class="ald-card">
		<h2><?php esc_html_e( 'WooCommerce storage', 'almasland-diagnostic' ); ?></h2>
		<?php if ( empty( $woo['active'] ) ) : ?>
			<p><?php esc_html_e( 'WooCommerce was not active when this scan ran.', 'almasland-diagnostic' ); ?></p>
		<?php else : ?>
			<ul class="ald-list">
				<li><?php echo esc_html( 'WooCommerce ' . (string) $woo['version'] ); ?></li>
				<li><?php echo esc_html( 'HPOS: ' . (string) $woo['hpos'] ); ?></li>
				<li><?php echo esc_html( 'HPOS sync: ' . ( $woo['hpos_sync'] === null ? __( 'Not available', 'almasland-diagnostic' ) : ( $woo['hpos_sync'] ? 'on' : 'off' ) ) ); ?></li>
				<li><?php echo esc_html__( 'Sessions table: ', 'almasland-diagnostic' ) . ( $woo['sessions_bytes'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : Presentation::bytes( $woo['sessions_bytes'] ) ); ?></li>
			</ul>
			<?php if ( ! empty( $woo['queue']['reason'] ) ) : ?>
				<p class="ald-muted"><?php echo esc_html( (string) $woo['queue']['reason'] ); ?></p>
			<?php elseif ( ! empty( $woo['queue']['counts'] ) && is_array( $woo['queue']['counts'] ) ) : ?>
				<p><?php esc_html_e( 'Action Scheduler counts are exact for this scan.', 'almasland-diagnostic' ); ?></p>
				<ul class="ald-list">
					<?php foreach ( $woo['queue']['counts'] as $status => $count ) : ?>
						<li><?php echo esc_html( (string) $status . ': ' . (string) $count ); ?></li>
					<?php endforeach; ?>
					<li><?php echo esc_html( 'Overdue pending: ' . ( $woo['queue']['overdue_pending'] === null ? __( 'Not available', 'almasland-diagnostic' ) : (string) $woo['queue']['overdue_pending'] ) ); ?></li>
				</ul>
			<?php endif; ?>
		<?php endif; ?>
	</section>

	<section class="ald-card">
		<h2><?php esc_html_e( 'Largest tables', 'almasland-diagnostic' ); ?></h2>
		<div class="ald-table-wrap">
			<table class="ald-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Table', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Engine', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Rows', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Size', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Free space', 'almasland-diagnostic' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $scan['tables'] as $table ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $table['name'] ); ?></td>
							<td><?php echo esc_html( (string) $table['engine'] ); ?></td>
							<td><?php echo $table['rows_estimate'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : esc_html( (string) $table['rows_estimate'] . ( ! empty( $table['rows_are_estimate'] ) ? ' est.' : '' ) ); ?></td>
							<td><?php echo Presentation::bytes( $table['total_bytes'] ); ?></td>
							<td><?php echo ! empty( $table['free_bytes_reliable'] ) ? Presentation::bytes( $table['free_bytes'] ) : esc_html__( 'Not a reliable InnoDB figure', 'almasland-diagnostic' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<section class="ald-card">
		<h2><?php esc_html_e( 'Largest options', 'almasland-diagnostic' ); ?></h2>
		<?php if ( ! empty( $scan['large_options_skipped'] ) ) : ?>
			<p><?php esc_html_e( 'Not available. Sorting option sizes was skipped so this scan would not walk a large options table.', 'almasland-diagnostic' ); ?></p>
		<?php elseif ( empty( $scan['large_options'] ) ) : ?>
			<p><?php esc_html_e( 'No option rows were returned.', 'almasland-diagnostic' ); ?></p>
		<?php else : ?>
			<div class="ald-table-wrap">
				<table class="ald-table">
					<thead><tr><th><?php esc_html_e( 'Option name', 'almasland-diagnostic' ); ?></th><th><?php esc_html_e( 'Size', 'almasland-diagnostic' ); ?></th><th><?php esc_html_e( 'Autoload', 'almasland-diagnostic' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $scan['large_options'] as $option ) : ?>
							<tr>
								<td><?php echo esc_html( (string) $option['name'] ); ?></td>
								<td><?php echo Presentation::bytes( $option['bytes'] ); ?></td>
								<td><?php echo esc_html( (string) $option['autoload'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
		<p class="ald-muted"><?php echo ! empty( $scan['revisions']['available'] ) ? esc_html( 'Revisions: ' . (string) $scan['revisions']['count'] ) : esc_html( 'Revisions: ' . ( isset( $scan['revisions']['reason'] ) ? $scan['revisions']['reason'] : __( 'Not available', 'almasland-diagnostic' ) ) ); ?></p>
		<p class="ald-muted"><?php echo ! empty( $scan['transients']['available'] ) ? esc_html( 'Transient rows: ' . (string) $scan['transients']['count'] ) : esc_html( 'Transients: ' . ( isset( $scan['transients']['reason'] ) ? $scan['transients']['reason'] : __( 'Not available', 'almasland-diagnostic' ) ) ); ?></p>
		<p class="ald-muted"><?php esc_html_e( 'Orphaned metadata is not scanned. A join across a large meta table is too expensive to run automatically, and this plugin does not delete metadata.', 'almasland-diagnostic' ); ?></p>
		<p class="ald-muted"><?php esc_html_e( 'EXPLAIN is not run. Raw SQL is not stored, so a captured statement cannot be executed again.', 'almasland-diagnostic' ); ?></p>
	</section>
<?php endif; ?>
