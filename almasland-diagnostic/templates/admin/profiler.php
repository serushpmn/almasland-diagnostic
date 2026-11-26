<?php
/**
 * Plugin profiler. Shows attribution only when a query log was captured.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

$summary    = $data['performance'];
$components = isset( $summary['components'] ) && is_array( $summary['components'] ) ? $summary['components'] : array();
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'What this page measures', 'almasland-diagnostic' ); ?></h2>
	<p><?php esc_html_e( 'A component is the plugin, theme, or WordPress core file that called the database. That is not CPU time, and it is not the whole request time. Database time and request time are shown separately.', 'almasland-diagnostic' ); ?></p>
	<ul class="ald-list">
		<li><?php echo ! empty( $data['marker'] ) ? esc_html__( 'Advanced profiling marker: on. A sampled fraction of requests records query stacks.', 'almasland-diagnostic' ) : esc_html__( 'Advanced profiling marker: off. Normal samples do not record who ran each query.', 'almasland-diagnostic' ); ?></li>
		<li><?php echo ! empty( $data['savequeries'] ) ? esc_html__( 'SAVEQUERIES is defined for this request.', 'almasland-diagnostic' ) : esc_html__( 'SAVEQUERIES is off for this request.', 'almasland-diagnostic' ); ?></li>
		<li><?php esc_html_e( 'Queries that ran before this plugin loaded are missing unless SAVEQUERIES is defined in wp-config.php before WordPress boots. This plugin will not edit wp-config.php.', 'almasland-diagnostic' ); ?></li>
	</ul>
	<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=almasland-diagnostic-settings' ) ); ?>"><?php esc_html_e( 'Profiling settings', 'almasland-diagnostic' ); ?></a></p>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'Components in the stored window', 'almasland-diagnostic' ); ?></h2>
	<?php if ( $components === array() ) : ?>
		<p><?php esc_html_e( 'Not available. No stored request in the current window has a query log. Enable advanced profiling, let sampled traffic occur, and return to this screen. Nothing below is estimated.', 'almasland-diagnostic' ); ?></p>
	<?php else : ?>
		<div class="ald-table-wrap">
			<table class="ald-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Component', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Type', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Logged requests', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Median share of query time', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Median query time', 'almasland-diagnostic' ); ?></th>
						<th><?php esc_html_e( 'Median query count', 'almasland-diagnostic' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $components as $component ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $component['label'] ); ?></td>
							<td><?php echo esc_html( (string) $component['type'] ); ?></td>
							<td><?php echo esc_html( (string) $component['requests'] ); ?></td>
							<td><?php echo $component['median_share'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : esc_html( (string) round( (float) $component['median_share'] * 100 ) . '%' ); ?></td>
							<td><?php echo $component['median_time_ms'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : esc_html( (string) round( (float) $component['median_time_ms'], 1 ) . ' ms' ); ?></td>
							<td><?php echo $component['median_count'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : esc_html( (string) round( (float) $component['median_count'], 1 ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>

<?php if ( ! empty( $data['samples'] ) ) : ?>
	<?php foreach ( $data['samples'] as $sample ) : ?>
		<details class="ald-finding">
			<summary>
				<strong><?php echo esc_html( (string) $sample['created_at'] ); ?></strong>
				<?php echo esc_html( (string) $sample['type'] . ' · ' . $sample['scope'] ); ?>
			</summary>
			<div class="ald-finding-body">
				<p><?php echo esc_html( (string) $sample['path'] ); ?></p>
				<p><?php echo $sample['query_ms'] === null ? esc_html__( 'Query time: Not available', 'almasland-diagnostic' ) : esc_html( 'Query time: ' . $sample['query_ms'] . ' ms' ); ?></p>
				<?php if ( $sample['scope'] === 'after_plugin_load' && ! empty( $sample['summary']['query_time_note'] ) ) : ?>
					<p class="ald-muted"><?php echo esc_html( (string) $sample['summary']['query_time_note'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $sample['summary']['components'] ) && is_array( $sample['summary']['components'] ) ) : ?>
					<div class="ald-table-wrap">
						<table class="ald-table">
							<thead><tr><th><?php esc_html_e( 'Component', 'almasland-diagnostic' ); ?></th><th><?php esc_html_e( 'Queries', 'almasland-diagnostic' ); ?></th><th><?php esc_html_e( 'Time', 'almasland-diagnostic' ); ?></th><th><?php esc_html_e( 'Slow', 'almasland-diagnostic' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $sample['summary']['components'] as $component ) : ?>
									<?php if ( ! is_array( $component ) ) { continue; } ?>
									<tr>
										<td><?php echo esc_html( (string) $component['label'] ); ?></td>
										<td><?php echo esc_html( (string) $component['query_count'] ); ?></td>
										<td><?php echo esc_html( (string) $component['query_time_ms'] ); ?> ms</td>
										<td><?php echo esc_html( (string) $component['slow_count'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $sample['summary']['slowest_queries'] ) && is_array( $sample['summary']['slowest_queries'] ) ) : ?>
					<h3><?php esc_html_e( 'Slowest redacted queries', 'almasland-diagnostic' ); ?></h3>
					<ul class="ald-list">
						<?php foreach ( $sample['summary']['slowest_queries'] as $query ) : ?>
							<?php if ( ! is_array( $query ) ) { continue; } ?>
							<li><code><?php echo esc_html( (string) $query['sql'] ); ?></code> — <?php echo esc_html( (string) $query['time_ms'] ); ?> ms</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</details>
	<?php endforeach; ?>
<?php endif; ?>
