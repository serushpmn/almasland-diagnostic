<?php
/**
 * Creates tables when a site's schema version is behind.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Storage;

defined( 'ABSPATH' ) || exit;

final class Migrator {

	public function maybeUpgrade() {
		$current = get_option( 'ald_schema_version', '' );
		if ( (string) $current === (string) ALD_DB_VERSION ) {
			return;
		}
		Schema::install();
	}
}
