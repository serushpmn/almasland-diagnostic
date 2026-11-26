<?php
/**
 * Settings.
 *
 * @package AlmaslandDiagnostic
 */

defined( 'ABSPATH' ) || exit;

$settings = $data['settings'];
$key      = (string) $settings['pagespeed_api_key'];
$masked   = $key === '' ? '' : '••••••••' . substr( $key, -4 );
?>
<?php settings_errors( 'ald_settings' ); ?>
<form method="post" action="options.php" class="ald-form ald-card" id="ald-settings-form">
	<?php settings_fields( 'ald_settings_group' ); ?>
	<label class="ald-check">
		<input type="checkbox" name="ald_settings[monitoring_enabled]" value="1" <?php checked( ! empty( $settings['monitoring_enabled'] ) ); ?>>
		<?php esc_html_e( 'Record sampled requests', 'almasland-diagnostic' ); ?>
	</label>
	<label><?php esc_html_e( 'Store 1 in every', 'almasland-diagnostic' ); ?>
		<input type="number" name="ald_settings[sample_divisor]" min="1" max="500" value="<?php echo esc_attr( (string) $settings['sample_divisor'] ); ?>">
		<?php esc_html_e( 'requests. 1 stores every request and is not recommended on a live store.', 'almasland-diagnostic' ); ?>
	</label>
	<label class="ald-check">
		<input type="checkbox" name="ald_settings[skip_heartbeat]" value="1" <?php checked( ! empty( $settings['skip_heartbeat'] ) ); ?>>
		<?php esc_html_e( 'Skip WordPress heartbeat requests', 'almasland-diagnostic' ); ?>
	</label>
	<label><?php esc_html_e( 'Slow query threshold (ms), used only when query time exists', 'almasland-diagnostic' ); ?>
		<input type="number" name="ald_settings[slow_ms]" min="10" max="5000" value="<?php echo esc_attr( (string) $settings['slow_ms'] ); ?>">
	</label>

	<fieldset>
		<legend><?php esc_html_e( 'Advanced profiling', 'almasland-diagnostic' ); ?></legend>
		<p class="ald-muted"><?php esc_html_e( 'Off by default. When on, at most 1 in 20 requests (default 1 in 100) defines SAVEQUERIES if the constant is not already set, and records which file called the database. Those requests are excluded from the latency score. The marker file is JSON, not executable PHP.', 'almasland-diagnostic' ); ?></p>
		<?php if ( empty( $data['writable'] ) ) : ?>
			<p><?php esc_html_e( 'The plugin storage directory is not writable, so advanced profiling cannot arm its early-load marker.', 'almasland-diagnostic' ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $data['blocked'] ) ) : ?>
			<p><?php esc_html_e( 'SAVEQUERIES is defined as false in wp-config.php. This plugin will not override that constant.', 'almasland-diagnostic' ); ?></p>
		<?php endif; ?>
		<label class="ald-check">
			<input type="checkbox" name="ald_settings[advanced_profiling]" value="1" <?php checked( ! empty( $settings['advanced_profiling'] ) ); ?> id="ald-advanced">
			<?php esc_html_e( 'Enable advanced profiling', 'almasland-diagnostic' ); ?>
		</label>
		<label class="ald-check">
			<input type="checkbox" name="ald_settings[advanced_confirm]" value="1" id="ald-advanced-confirm">
			<?php esc_html_e( 'I understand this adds overhead on the sampled requests and I am turning it on deliberately.', 'almasland-diagnostic' ); ?>
		</label>
		<label><?php esc_html_e( 'Profile 1 in every', 'almasland-diagnostic' ); ?>
			<input type="number" name="ald_settings[advanced_divisor]" min="20" max="1000" value="<?php echo esc_attr( (string) $settings['advanced_divisor'] ); ?>">
		</label>
		<p class="ald-muted"><?php echo ! empty( $data['marker'] ) ? esc_html__( 'Early-load marker: present.', 'almasland-diagnostic' ) : esc_html__( 'Early-load marker: absent.', 'almasland-diagnostic' ); ?></p>
	</fieldset>

	<fieldset>
		<legend><?php esc_html_e( 'Retention', 'almasland-diagnostic' ); ?></legend>
		<label>
			<select name="ald_settings[retention_preset]" id="ald-retention">
				<option value="7" <?php selected( $data['preset'], '7' ); ?>><?php esc_html_e( '7 days', 'almasland-diagnostic' ); ?></option>
				<option value="30" <?php selected( $data['preset'], '30' ); ?>><?php esc_html_e( '30 days', 'almasland-diagnostic' ); ?></option>
				<option value="90" <?php selected( $data['preset'], '90' ); ?>><?php esc_html_e( '90 days', 'almasland-diagnostic' ); ?></option>
				<option value="custom" <?php selected( $data['preset'], 'custom' ); ?>><?php esc_html_e( 'Custom', 'almasland-diagnostic' ); ?></option>
			</select>
		</label>
		<label><?php esc_html_e( 'Custom days', 'almasland-diagnostic' ); ?>
			<input type="number" name="ald_settings[retention_custom]" min="1" max="3650" value="<?php echo esc_attr( (string) $settings['retention_days'] ); ?>">
		</label>
		<p class="ald-muted"><?php esc_html_e( 'Daily cleanup also keeps at most 50,000 request rows. Deactivating the plugin does not delete history.', 'almasland-diagnostic' ); ?></p>
	</fieldset>

	<fieldset>
		<legend><?php esc_html_e( 'PageSpeed API key', 'almasland-diagnostic' ); ?></legend>
		<p class="ald-muted"><?php echo $masked === '' ? esc_html__( 'No key saved.', 'almasland-diagnostic' ) : esc_html( sprintf( /* translators: %s masked key */ __( 'Saved key ending %s. Leave the field blank to keep it.', 'almasland-diagnostic' ), substr( $key, -4 ) ) ); ?></p>
		<label><?php esc_html_e( 'Replace key', 'almasland-diagnostic' ); ?>
			<input type="password" name="ald_settings[pagespeed_api_key]" value="" autocomplete="new-password">
		</label>
		<label class="ald-check">
			<input type="checkbox" name="ald_settings[pagespeed_clear_key]" value="1">
			<?php esc_html_e( 'Remove the saved key', 'almasland-diagnostic' ); ?>
		</label>
	</fieldset>

	<label class="ald-check">
		<input type="checkbox" name="ald_settings[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ) ); ?> id="ald-delete-data">
		<?php esc_html_e( 'Delete diagnostic history when this plugin is deleted', 'almasland-diagnostic' ); ?>
	</label>
	<p class="ald-muted"><?php esc_html_e( 'Unchecked is the default. Uninstall then keeps the tables and options. Deactivation never deletes them.', 'almasland-diagnostic' ); ?></p>

	<?php submit_button( __( 'Save settings', 'almasland-diagnostic' ) ); ?>
</form>
<p class="ald-muted"><?php esc_html_e( 'Email alerts are not available in this version.', 'almasland-diagnostic' ); ?></p>
