<?php
/**
 * Security screen. Collection is intentionally absent.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="ald-card">
	<h2><?php esc_html_e( 'Security score: Not available', 'almasland-diagnostic' ); ?></h2>
	<p><?php esc_html_e( 'This version does not record visitor IP addresses, login attempts, or server access logs. A security score without that evidence would be a guess, so it is not shown.', 'almasland-diagnostic' ); ?></p>
	<p><?php esc_html_e( 'WordPress cannot see Apache or Nginx access logs unless the host gives PHP a path to them. Request counts alone are not treated as attacks, and ordinary crawlers are not labeled malicious.', 'almasland-diagnostic' ); ?></p>
</section>
<section class="ald-card">
	<h2><?php esc_html_e( 'What a later release needs', 'almasland-diagnostic' ); ?></h2>
	<ul class="ald-list">
		<li><?php esc_html_e( 'A log path the administrator explicitly allows, or an uploaded file with a size and time limit.', 'almasland-diagnostic' ); ?></li>
		<li><?php esc_html_e( 'A trusted-proxy setting before any forwarded IP header is read. REMOTE_ADDR stays the default.', 'almasland-diagnostic' ); ?></li>
		<li><?php esc_html_e( 'Separate signals for login failures, XML-RPC, and sensitive paths. Volume by itself is not enough.', 'almasland-diagnostic' ); ?></li>
		<li><?php esc_html_e( 'Recommendations for blocking, not automatic blocking.', 'almasland-diagnostic' ); ?></li>
	</ul>
	<p class="ald-muted"><?php esc_html_e( 'No IP table is shown because there is no data. The plugin does not invent sample attacks.', 'almasland-diagnostic' ); ?></p>
</section>
