<?php
/**
 * Overview.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

use Almasland\Diagnostic\Admin\Presentation;

$score    = isset( $data['score'] ) && is_array( $data['score'] ) ? $data['score'] : null;
$evidence = ( $score && isset( $score['evidence'] ) && is_array( $score['evidence'] ) ) ? $score['evidence'] : array();
$summary  = isset( $data['performance'] ) && is_array( $data['performance'] ) ? $data['performance'] : array();
$front    = isset( $summary['frontend'] ) && is_array( $summary['frontend'] ) ? $summary['frontend'] : array();
?>
<section class="ald-grid ald-scores">
	<?php
	Presentation::score( __( 'Overall', 'almasland-diagnostic' ), $score ? $score['overall_score'] : null );
	Presentation::score( __( 'Performance', 'almasland-diagnostic' ), $score ? $score['performance_score'] : null );
	Presentation::score( __( 'Database', 'almasland-diagnostic' ), $score ? $score['database_score'] : null );
	Presentation::score( __( 'Security', 'almasland-diagnostic' ), $score ? $score['security_score'] : null );
	Presentation::score( __( 'Server', 'almasland-diagnostic' ), $score ? $score['server_score'] : null );
	?>
</section>

<?php if ( ! $score ) : ?>
	<div class="ald-card ald-empty">
		<h2><?php esc_html_e( 'No saved score yet', 'almasland-diagnostic' ); ?></h2>
		<p><?php esc_html_e( 'Scores are saved when you run a scan. They are not estimated before that.', 'almasland-diagnostic' ); ?></p>
		<?php include __DIR__ . '/scan-form.php'; ?>
	</div>
<?php else : ?>
	<div class="ald-split">
		<section class="ald-card">
			<h2><?php esc_html_e( 'How this score was calculated', 'almasland-diagnostic' ); ?></h2>
			<p class="ald-muted"><?php echo esc_html( isset( $evidence['note'] ) ? (string) $evidence['note'] : '' ); ?></p>
			<p><?php echo esc_html( sprintf( /* translators: %s datetime */ __( 'Saved %s UTC.', 'almasland-diagnostic' ), (string) $score['created_at'] ) ); ?></p>
			<ul class="ald-list">
				<li><?php echo esc_html( sprintf( /* translators: 1 critical count, 2 warning count */ __( '%1$d critical, %2$d warnings', 'almasland-diagnostic' ), (int) $score['critical_count'], (int) $score['warning_count'] ) ); ?></li>
				<?php if ( ! empty( $evidence['coverage'] ) && is_array( $evidence['coverage'] ) ) : ?>
					<li><?php echo esc_html( sprintf( /* translators: %s category list */ __( 'Included categories: %s', 'almasland-diagnostic' ), implode( ', ', $evidence['coverage'] ) ) ); ?></li>
				<?php endif; ?>
			</ul>
			<?php if ( ! empty( $evidence['unavailable'] ) && is_array( $evidence['unavailable'] ) ) : ?>
				<h3><?php esc_html_e( 'Not included', 'almasland-diagnostic' ); ?></h3>
				<ul class="ald-list">
					<?php foreach ( $evidence['unavailable'] as $category => $reason ) : ?>
						<li><strong><?php echo esc_html( (string) $category ); ?>.</strong> <?php echo esc_html( (string) $reason ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $evidence['deductions'] ) && is_array( $evidence['deductions'] ) ) : ?>
				<h3><?php esc_html_e( 'Deductions', 'almasland-diagnostic' ); ?></h3>
				<ul class="ald-list">
					<?php foreach ( $evidence['deductions'] as $deduction ) : ?>
						<?php if ( ! is_array( $deduction ) ) { continue; } ?>
						<li><?php echo esc_html( (string) $deduction['title'] ); ?> <span class="ald-muted">−<?php echo esc_html( (string) $deduction['impact'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php include __DIR__ . '/scan-form.php'; ?>
		</section>
		<section class="ald-card">
			<h2><?php esc_html_e( 'Score history', 'almasland-diagnostic' ); ?></h2>
			<?php if ( count( $data['chart'] ) < 2 ) : ?>
				<p class="ald-muted"><?php esc_html_e( 'A trend needs at least two saved scans. One number is not drawn as a trend.', 'almasland-diagnostic' ); ?></p>
			<?php else : ?>
				<canvas id="ald-chart" class="ald-chart" width="640" height="220" role="img" aria-label="<?php esc_attr_e( 'Overall score history', 'almasland-diagnostic' ); ?>"></canvas>
			<?php endif; ?>
		</section>
	</div>
<?php endif; ?>

<section class="ald-card">
	<h2><?php esc_html_e( 'Live sample window', 'almasland-diagnostic' ); ?></h2>
	<p class="ald-muted"><?php esc_html_e( 'These figures come from stored requests, excluding this plugin’s own screens. Profiled requests are excluded from the latency median because stack capture adds cost.', 'almasland-diagnostic' ); ?></p>
	<div class="ald-stats">
		<div><span><?php esc_html_e( 'Stored samples', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) ( isset( $summary['sample_count'] ) ? $summary['sample_count'] : 0 ) ); ?></strong></div>
		<div><span><?php esc_html_e( 'Unprofiled samples', 'almasland-diagnostic' ); ?></span><strong><?php echo esc_html( (string) ( isset( $summary['latency_sample_count'] ) ? $summary['latency_sample_count'] : 0 ) ); ?></strong></div>
		<div><span><?php esc_html_e( 'Frontend median', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $front['median_ms'] ) && $front['median_ms'] !== null ? esc_html( (string) round( (float) $front['median_ms'] ) . ' ms' ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
		<div><span><?php esc_html_e( 'Frontend queries', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $front['median_queries'] ) && $front['median_queries'] !== null ? esc_html( (string) round( (float) $front['median_queries'], 1 ) ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
		<div><span><?php esc_html_e( 'Query time', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $front['median_query_time_ms'] ) && $front['median_query_time_ms'] !== null ? esc_html( (string) round( (float) $front['median_query_time_ms'], 1 ) . ' ms' ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
		<div><span><?php esc_html_e( 'Collector overhead', 'almasland-diagnostic' ); ?></span><strong><?php echo isset( $summary['median_collector_ms'] ) && $summary['median_collector_ms'] !== null ? esc_html( (string) round( (float) $summary['median_collector_ms'], 2 ) . ' ms' ) : esc_html__( 'Not available', 'almasland-diagnostic' ); ?></strong></div>
	</div>
	<?php if ( empty( $front['query_time_samples'] ) ) : ?>
		<p class="ald-muted"><?php esc_html_e( 'Query time is not available for these frontend samples. Normal monitoring records the query count only. Time requires SAVEQUERIES, which stays off unless you enable advanced profiling or set the constant in wp-config.php.', 'almasland-diagnostic' ); ?></p>
	<?php endif; ?>
</section>

<section>
	<h2><?php esc_html_e( 'Recommended actions', 'almasland-diagnostic' ); ?></h2>
	<?php \Almasland\Diagnostic\Admin\Presentation::findings( isset( $data['findings'] ) && is_array( $data['findings'] ) ? $data['findings'] : array() ); ?>
</section>
<?php unset( $score, $evidence ); ?>
