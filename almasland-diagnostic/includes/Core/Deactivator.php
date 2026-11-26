<?php
/**
 * Deactivation stops the maintenance event and does not delete history.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Core;

use Almasland\Diagnostic\Monitoring\Maintenance;

defined( 'ABSPATH' ) || exit;

final class Deactivator {

	public static function deactivate() {
		wp_clear_scheduled_hook( Maintenance::HOOK );
	}
}
