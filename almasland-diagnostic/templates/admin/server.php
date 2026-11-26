<?php
/**
 * Server facts.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

use Almasland\Diagnostic\Admin\Presentation;

$env = $data['environment'];
$db  = $data['database'];
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'PHP', 'almasland-diagnostic' ); ?></h2>
	<ul class="ald-list">
		<li><?php echo esc_html( 'PHP ' . $env['php_version'] . ' (' . $env['sapi'] . ', ' . $env['os'] . ')' ); ?></li>
		<li><?php echo esc_html( 'WordPress ' . $env['wordpress_version'] ); ?></li>
		<li><?php echo esc_html( 'Support status: ' . ( isset( $env['php_support']['status'] ) ? $env['php_support']['status'] : '' ) ); ?><?php echo ! empty( $env['php_support']['eol'] ) ? esc_html( ' · security support through ' . $env['php_support']['eol'] ) : ''; ?></li>
		<li><?php echo esc_html__( 'Memory limit: ', 'almasland-diagnostic' ) . Presentation::bytes( $env['memory_limit_bytes'] ); ?></li>
		<li><?php echo esc_html( 'max_execution_time: ' . (string) $env['max_execution_time'] ); ?></li>
		<li><?php echo esc_html( 'max_input_vars: ' . (string) $env['max_input_vars'] ); ?></li>
		<li><?php echo esc_html__( 'Upload limit: ', 'almasland-diagnostic' ) . Presentation::bytes( $env['upload_max_filesize'] ); ?></li>
		<li><?php echo esc_html__( 'Post limit: ', 'almasland-diagnostic' ) . Presentation::bytes( $env['post_max_size'] ); ?></li>
		<li><?php echo esc_html( 'display_errors: ' . ( $env['display_errors'] ? 'on' : 'off' ) . ' · WP_DEBUG_DISPLAY: ' . ( $env['wp_debug_display'] ? 'on' : 'off' ) ); ?></li>
		<li><?php echo esc_html( 'OPcache: ' . $env['opcache']['state'] . ( $env['opcache']['reason'] !== '' ? ' — ' . $env['opcache']['reason'] : '' ) ); ?></li>
		<li><?php echo esc_html( 'External object cache: ' . ( $env['object_cache'] ? 'yes' : 'no' ) . ' · drop-in file: ' . ( $env['object_cache_dropin'] ? 'present' : 'absent' ) ); ?></li>
		<li><?php echo esc_html( 'Multisite: ' . ( $env['multisite'] ? 'yes' : 'no' ) ); ?></li>
	</ul>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'Extensions used by this diagnosis', 'almasland-diagnostic' ); ?></h2>
	<p class="ald-muted"><?php echo esc_html( sprintf( /* translators: %d extension count */ __( '%d PHP extensions are loaded. Only the ones that affect this diagnosis are listed.', 'almasland-diagnostic' ), (int) $env['extension_count'] ) ); ?></p>
	<ul class="ald-pills">
		<?php foreach ( $env['extensions'] as $name => $loaded ) : ?>
			<li class="<?php echo $loaded ? 'is-on' : 'is-off'; ?>"><?php echo esc_html( $name . ( $loaded ? '' : ' · missing' ) ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'Database server', 'almasland-diagnostic' ); ?></h2>
	<ul class="ald-list">
		<li><?php echo esc_html( $db['version'] !== '' ? $db['version'] : __( 'Version: Not available', 'almasland-diagnostic' ) ); ?></li>
		<?php if ( $db['status_error'] !== '' ) : ?>
			<li><?php echo esc_html( 'Status: Not available. ' . $db['status_error'] ); ?></li>
		<?php else : ?>
			<?php foreach ( $db['status'] as $name => $value ) : ?>
				<li><?php echo esc_html( $name . ': ' . $value ); ?></li>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php if ( $db['variables_error'] !== '' ) : ?>
			<li><?php echo esc_html( 'Variables: Not available. ' . $db['variables_error'] ); ?></li>
		<?php else : ?>
			<?php foreach ( $db['variables'] as $name => $value ) : ?>
				<li><?php echo esc_html( $name . ': ' . $value ); ?></li>
			<?php endforeach; ?>
		<?php endif; ?>
	</ul>
	<p class="ald-muted"><?php esc_html_e( 'The database user and password are not displayed.', 'almasland-diagnostic' ); ?></p>
</section>

<section class="ald-card">
	<h2><?php esc_html_e( 'Host resources', 'almasland-diagnostic' ); ?></h2>
	<ul class="ald-list">
		<li>
			<?php if ( ! empty( $env['disk']['available'] ) ) : ?>
				<?php echo esc_html__( 'Free space: ', 'almasland-diagnostic' ) . Presentation::bytes( $env['disk']['free'] ); ?>
				<?php echo esc_html__( ' of ', 'almasland-diagnostic' ) . Presentation::bytes( $env['disk']['total'] ); ?>
				<span class="ald-muted"><?php echo esc_html( (string) $env['disk']['reason'] ); ?></span>
			<?php else : ?>
				<?php echo esc_html( 'Disk: Not available. ' . $env['disk']['reason'] ); ?>
			<?php endif; ?>
		</li>
		<li>
			<?php if ( ! empty( $env['load_available'] ) && is_array( $env['load_average'] ) ) : ?>
				<?php echo esc_html( 'Load average: ' . $env['load_average']['1m'] . ' / ' . $env['load_average']['5m'] . ' / ' . $env['load_average']['15m'] ); ?>
			<?php else : ?>
				<?php echo esc_html( 'CPU load: Not available. ' . $env['load_reason'] ); ?>
			<?php endif; ?>
		</li>
		<li>
			<?php if ( ! empty( $env['memory_available'] ) && is_array( $env['memory'] ) ) : ?>
				<?php echo esc_html__( 'System memory total: ', 'almasland-diagnostic' ) . Presentation::bytes( $env['memory']['total'] ); ?>
				<?php echo $env['memory']['available'] === null ? '' : esc_html__( ' · available ', 'almasland-diagnostic' ) . Presentation::bytes( $env['memory']['available'] ); ?>
			<?php else : ?>
				<?php echo esc_html( 'System memory: Not available. ' . $env['memory_reason'] ); ?>
			<?php endif; ?>
		</li>
		<li><?php echo esc_html( 'Disk I/O: Not available. ' . $env['disk_io']['reason'] ); ?></li>
		<li><?php echo esc_html( 'PHP-FPM: Not available. ' . $env['php_fpm']['reason'] ); ?></li>
	</ul>
</section>
