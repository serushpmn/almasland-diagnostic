<?php
/**
 * Performance samples.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

$summary = $data['performance'];
$front   = isset( $summary['frontend'] ) ? $summary['frontend'] : array();
$list    = $data['list'];
$pages   = max( 1, (int) ceil( ( isset( $list['total'] ) ? (int) $list['total'] : 0 ) / 25 ) );
$runtime = $data['runtime'];
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'What normal monitoring records', 'almasland-diagnostic' ); ?></h2>
	<p><?php echo esc_html( sprintf( /* translators: %d sample divisor */ __( 'About 1 in %d requests is stored. Heartbeats are skipped. The duration is taken before this plugin writes its row, so the write is not counted as site time. It is reported separately as collector overhead.', 'almasland-diagnostic' ), (int) $runtime['sample_divisor'] ) ); ?></p>
	<div class="ald-stats">
		<div><span><?php esc_html_e( 'Frontend samples', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) ( isset( $front['samples'] ) ? $front['samples'] : 0 ) ); ?></strong></div>
		<div><span><?php esc_html_e( 'Median duration', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $front['median_ms'] ) && $front['median_ms'] !== null ? esc_html( round( (float) $front['median_ms'] ) . ' ms' ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
		<div><span><?php esc_html_e( 'p95 duration', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $front['p95_ms'] ) && $front['p95_ms'] !== null ? esc_html( round( (float) $front['p95_ms'] ) . ' ms' ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
		<div><span><?php esc_html_e( 'Median queries', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $front['median_queries'] ) && $front['median_queries'] !== null ? esc_html( (string) round( (float) $front['median_queries'], 1 ) ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
		<div><span><?php esc_html_e( 'Median query time', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $front['median_query_time_ms'] ) && $front['median_query_time_ms'] !== null ? esc_html( round( (float) $front['median_query_time_ms'], 1 ) . ' ms' ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
	</div>
	<?php if ( empty( $data['savequeries'] ) ) : ?>
		<p class="ald-muted"><?php esc_html_e( 'Query time is Not available while SAVEQUERIES is off. The query count still comes from WordPress and is a real measurement.', 'almasland-diagnostic' ); ?></p>
	<?php else : ?>
		<p class="ald-muted"><?php esc_html_e( 'SAVEQUERIES is on for this request. If it was set in wp-config.php, every request pays WordPress query-log overhead, and sampled rows can include query time.', 'almasland-diagnostic' ); ?></p>
	<?php endif; ?>
	<?php if ( count( $data['chart'] ) >= 2 ) : ?>
		<canvas id="ald-chart" class="ald-chart" width="640" height="220" role="img" aria-label="<?php esc_attr_e( 'Recent request durations', 'almasland-diagnostic' ); ?>"></canvas>
	<?php else : ?>
		<p class="ald-muted"><?php esc_html_e( 'Not enough stored requests to draw a duration trend.', 'almasland-diagnostic' ); ?></p>
	<?php endif; ?>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'Stored requests', 'almasland-diagnostic' ); ?></h2>
	<form method="get" class="ald-filters">
		<input type="hidden" name="page" value="almasland-diagnostic-performance">
		<label><?php esc_html_e( 'Type', 'almasland-diagnostic' ); ?>
			<select name="type">
				<option value=""><?php esc_html_e( 'All', 'almasland-diagnostic' ); ?></option>
				<?php foreach ( array( 'frontend', 'admin', 'ajax', 'rest', 'cron', 'cli' ) as $type ) : ?>
					<option value="<?php echo esc_attr( $type ); ?>" <?php selected( $data['type'], $type ); ?>><?php echo esc_html( $type ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<button class="button" type="submit"><?php esc_html_e( 'Filter', 'almasland-diagnostic' ); ?></button>
	</form>
	<div class="ald-table-wrap">
		<table class="ald-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'When (UTC)', 'almasland-diagnostic' ); ?></th>
					<th><?php esc_html_e( 'Type', 'almasland-diagnostic' ); ?></th>
					<th><?php esc_html_e( 'Path', 'almasland-diagnostic' ); ?></th>
					<th><?php esc_html_e( 'Duration', 'almasland-diagnostic' ); ?></th>
					<th><?php esc_html_e( 'Queries', 'almasland-diagnostic' ); ?></th>
					<th><?php esc_html_e( 'Query time', 'almasland-diagnostic' ); ?></th>
					<th><?php esc_html_e( 'Memory', 'almasland-diagnostic' ); ?></th>
					<th><?php esc_html_e( 'HTTP failures', 'almasland-diagnostic' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $list['rows'] ) ) : ?>
					<tr><td colspan="8"><?php esc_html_e( 'No samples stored yet.', 'almasland-diagnostic' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $list['rows'] as $row ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $row['created_at'] ); ?></td>
							<td><?php echo esc_html( (string) $row['request_type'] ); ?><?php echo ! empty( $row['is_self'] ) ? ' · self' : ''; ?><?php echo ! empty( $row['profiled'] ) ? ' · profiled' : ''; ?></td>
							<td><?php echo esc_html( (string) $row['url_path'] ); ?></td>
							<td><?php echo esc_html( (string) $row['duration_ms'] ); ?> ms</td>
							<td><?php echo $row['query_count'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : esc_html( (string) $row['query_count'] ); ?></td>
							<td><?php echo $row['query_time_ms'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : esc_html( (string) $row['query_time_ms'] . ' ms' ); ?></td>
							<td><?php echo esc_html( size_format( (int) $row['peak_memory_bytes'] ) ); ?></td>
							<td><?php echo $row['http_failure_count'] === null ? esc_html__( 'Not available', 'almasland-diagnostic' ) : esc_html( (string) $row['http_failure_count'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php if ( $pages > 1 ) : ?>
		<p class="ald-pager">
			<?php if ( $data['paged'] > 1 ) : ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'almasland-diagnostic-performance', 'paged' => $data['paged'] - 1, 'type' => $data['type'] ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Previous', 'almasland-diagnostic' ); ?></a>
			<?php endif; ?>
			<?php echo esc_html( sprintf( /* translators: 1 page, 2 pages */ __( 'Page %1$d of %2$d', 'almasland-diagnostic' ), (int) $data['paged'], $pages ) ); ?>
			<?php if ( $data['paged'] < $pages ) : ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'almasland-diagnostic-performance', 'paged' => $data['paged'] + 1, 'type' => $data['type'] ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Next', 'almasland-diagnostic' ); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>
</section>
