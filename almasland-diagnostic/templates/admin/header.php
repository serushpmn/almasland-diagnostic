<?php
/**
 * Admin header.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

$pages = \Almasland\Diagnostic\Admin\Menu::pages();
if ( ! empty( $data['chart'] ) && is_array( $data['chart'] ) ) {
	wp_add_inline_script( 'ald-admin', 'window.aldChart = ' . wp_json_encode( $data['chart'] ) . ';', 'before' );
}
?>
<div class="wrap ald">
	<header class="ald-top">
		<div>
			<p class="ald-kicker"><?php esc_html_e( 'Almasland', 'almasland-diagnostic' ); ?></p>
			<h1><?php echo esc_html( $pages[ $current ]['title'] ); ?></h1>
		</div>
		<p class="ald-version"><?php echo esc_html( 'v' . ALD_VERSION ); ?></p>
	</header>
	<?php \Almasland\Diagnostic\Admin\Notices::render(); ?>
	<?php
	$ald_php = \Almasland\Diagnostic\Server\PhpSupport::assess( PHP_VERSION, gmdate( 'Y-m-d' ) );
	if ( isset( $ald_php['status'] ) && in_array( $ald_php['status'], array( 'eol', 'ending_soon' ), true ) ) :
		?>
		<div class="ald-banner">
			<strong><?php echo esc_html( sprintf( /* translators: %s PHP version */ __( 'PHP %s is end of life or close to it.', 'almasland-diagnostic' ), PHP_VERSION ) ); ?></strong>
			<span><?php esc_html_e( 'The plugin still runs, and the server score includes this fact. Plan a host upgrade. PHP 7.4 has had no security support since 28 November 2022.', 'almasland-diagnostic' ); ?></span>
		</div>
	<?php endif; ?>
	<nav class="ald-nav" aria-label="<?php esc_attr_e( 'Diagnostic sections', 'almasland-diagnostic' ); ?>">
		<?php foreach ( $pages as $slug => $page ) : ?>
			<a class="<?php echo esc_attr( $slug === $current ? 'is-active' : '' ); ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"><?php echo esc_html( $page['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<div class="ald-content">
