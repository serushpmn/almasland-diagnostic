<?php
/**
 * Self-contained hosting report.
 *
 * @package AlmaslandDiagnostic
 *
 * @var array<string,mixed> $payload
 */

defined( 'ABSPATH' ) || exit;

$scores = isset( $payload['scores'][0] ) && is_array( $payload['scores'][0] ) ? $payload['scores'][0] : null;
$scan   = isset( $payload['database_scan'] ) && is_array( $payload['database_scan'] ) ? $payload['database_scan'] : null;
$env    = isset( $payload['environment'] ) && is_array( $payload['environment'] ) ? $payload['environment'] : array();
$perf   = isset( $payload['performance'] ) && is_array( $payload['performance'] ) ? $payload['performance'] : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<title>Almasland diagnostic report</title>
	<style>
		body { font-family: Georgia, serif; color: #1c2430; margin: 32px; line-height: 1.45; }
		h1, h2 { font-family: "Segoe UI", sans-serif; }
		table { border-collapse: collapse; width: 100%; margin: 12px 0 24px; }
		th, td { border-bottom: 1px solid #d5dbe2; text-align: left; padding: 8px; vertical-align: top; }
		.muted { color: #5c6773; }
	</style>
</head>
<body>
	<h1>Almasland diagnostic report</h1>
	<p><?php echo esc_html( (string) $payload['site_host'] ); ?> · <?php echo esc_html( (string) $payload['generated_at'] ); ?> · plugin <?php echo esc_html( (string) $payload['plugin']['version'] ); ?></p>
	<p class="muted">Measured facts are labeled. Missing data is “Not available”. Nothing in this file is a simulated metric.</p>

	<h2>Scores</h2>
	<?php if ( ! $scores ) : ?>
		<p>Not available. No scan has been saved.</p>
	<?php else : ?>
		<ul>
			<li>Overall: <?php echo $scores['overall_score'] === null ? 'Not available' : esc_html( (string) $scores['overall_score'] ); ?></li>
			<li>Performance: <?php echo $scores['performance_score'] === null ? 'Not available' : esc_html( (string) $scores['performance_score'] ); ?></li>
			<li>Database: <?php echo $scores['database_score'] === null ? 'Not available' : esc_html( (string) $scores['database_score'] ); ?></li>
			<li>Security: <?php echo $scores['security_score'] === null ? 'Not available' : esc_html( (string) $scores['security_score'] ); ?></li>
			<li>Server: <?php echo $scores['server_score'] === null ? 'Not available' : esc_html( (string) $scores['server_score'] ); ?></li>
		</ul>
	<?php endif; ?>

	<h2>Environment</h2>
	<ul>
		<li>PHP <?php echo esc_html( isset( $env['php_version'] ) ? (string) $env['php_version'] : 'Not available' ); ?> · <?php echo esc_html( isset( $env['php_support']['status'] ) ? (string) $env['php_support']['status'] : '' ); ?></li>
		<li>WordPress <?php echo esc_html( isset( $env['wordpress_version'] ) ? (string) $env['wordpress_version'] : 'Not available' ); ?></li>
		<li>Memory limit: <?php echo isset( $env['memory_limit_bytes'] ) ? esc_html( (string) $env['memory_limit_bytes'] ) : 'Not available'; ?> bytes</li>
		<li>OPcache: <?php echo esc_html( isset( $env['opcache']['state'] ) ? (string) $env['opcache']['state'] : 'Not available' ); ?> <?php echo ! empty( $env['opcache']['reason'] ) ? esc_html( (string) $env['opcache']['reason'] ) : ''; ?></li>
		<li>CPU load: <?php echo ! empty( $env['load_available'] ) ? esc_html( (string) $env['load_average']['1m'] ) : esc_html( 'Not available. ' . ( isset( $env['load_reason'] ) ? $env['load_reason'] : '' ) ); ?></li>
		<li>System memory: <?php echo ! empty( $env['memory_available'] ) ? 'available' : esc_html( 'Not available. ' . ( isset( $env['memory_reason'] ) ? $env['memory_reason'] : '' ) ); ?></li>
	</ul>

	<h2>Database</h2>
	<?php if ( ! $scan ) : ?>
		<p>Not available. No database scan has been saved.</p>
	<?php else : ?>
		<p>Prefix <?php echo esc_html( (string) $scan['prefix'] ); ?>, <?php echo esc_html( (string) $scan['table_count'] ); ?> tables, <?php echo esc_html( (string) $scan['total_bytes'] ); ?> bytes.</p>
	<?php endif; ?>

	<h2>Performance window</h2>
	<p>Samples: <?php echo esc_html( (string) ( isset( $perf['sample_count'] ) ? $perf['sample_count'] : 0 ) ); ?>. Frontend median: <?php echo isset( $perf['frontend']['median_ms'] ) && $perf['frontend']['median_ms'] !== null ? esc_html( (string) round( (float) $perf['frontend']['median_ms'] ) . ' ms' ) : 'Not available'; ?>.</p>

	<h2>Findings</h2>
	<?php if ( empty( $payload['findings'] ) ) : ?>
		<p>No findings are stored.</p>
	<?php else : ?>
		<?php foreach ( $payload['findings'] as $finding ) : ?>
			<?php if ( ! is_array( $finding ) ) { continue; } ?>
			<h3><?php echo esc_html( (string) $finding['severity'] . ' · ' . $finding['title'] ); ?></h3>
			<p><?php echo esc_html( isset( $finding['description'] ) ? (string) $finding['description'] : '' ); ?></p>
			<p><?php echo esc_html( isset( $finding['recommendation'] ) ? (string) $finding['recommendation'] : '' ); ?></p>
		<?php endforeach; ?>
	<?php endif; ?>

	<h2>Not measured</h2>
	<ul>
		<?php foreach ( $payload['not_measured'] as $line ) : ?>
			<li><?php echo esc_html( (string) $line ); ?></li>
		<?php endforeach; ?>
	</ul>
</body>
</html>
