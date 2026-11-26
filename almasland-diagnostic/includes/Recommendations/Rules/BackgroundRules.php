<?php
/**
 * Findings from the WP-Cron array. Nothing is executed.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Recommendations\Rules;

use Almasland\Diagnostic\Recommendations\Finding;

defined( 'ABSPATH' ) || exit;

final class BackgroundRules {

	/**
	 * @param array<string,mixed> $cron Inspector payload.
	 * @return array<int,array<string,mixed>>
	 */
	public function evaluate( array $cron ) {
		if ( empty( $cron['available'] ) ) {
			return array();
		}
		$findings = array();
		$overdue  = isset( $cron['overdue_count'] ) ? (int) $cron['overdue_count'] : 0;
		$disabled = ! empty( $cron['disable_wp_cron'] );
		if ( $disabled ) {
			$findings[] = Finding::make(
				array(
					'issue_id'       => 'cron.disabled',
					'category'       => 'cron',
					'score_category' => 'performance',
					'title'          => 'WP-Cron is disabled in wp-config.php',
					'severity'       => 'info',
					'description'    => 'DISABLE_WP_CRON is true.',
					'why_it_matters' => 'Scheduled work runs only when a server cron calls wp-cron.php. That is a valid setup, and it is also a common reason events look overdue.',
					'evidence'       => array(
						'DISABLE_WP_CRON' => true,
						'overdue_count'   => $overdue,
					),
					'root_cause'     => 'The constant is set. This plugin did not check whether a system cron exists.',
					'confidence'     => 'high',
					'impact'         => 'No impact when an external cron is healthy. Events stall when it is missing.',
					'recommendation' => 'Confirm the host runs wp-cron.php on a schedule. This plugin will not call wp-cron.php, because that would execute due events.',
					'fix_safety'     => 'hosting_required',
					'subject'        => 'DISABLE_WP_CRON',
					'score_impact'   => 0,
					'additional_information' => '',
				)
			);
		}
		if ( $overdue >= 5 ) {
			$findings[] = Finding::make(
				array(
					'issue_id'       => 'cron.overdue',
					'category'       => 'cron',
					'score_category' => 'performance',
					'title'          => $overdue . ' WP-Cron events are overdue',
					'severity'       => $overdue >= 20 ? 'warning' : 'notice',
					'description'    => $overdue . ' events have a timestamp more than 15 minutes in the past.',
					'why_it_matters' => 'Overdue events mean scheduled work did not run. They are not proof that the task’s own code is broken.',
					'evidence'       => array(
						'overdue_count'   => $overdue,
						'grace_seconds'   => isset( $cron['overdue_grace'] ) ? (int) $cron['overdue_grace'] : 900,
						'disable_wp_cron' => $disabled,
						'event_count'     => isset( $cron['event_count'] ) ? (int) $cron['event_count'] : null,
					),
					'root_cause'     => $disabled ? 'WP-Cron is disabled. If the host cron is missing or failing, events stay overdue.' : 'WP-Cron has not successfully run these events. Low traffic, a blocked loopback, or a fatal error in an earlier event are possible. This inspection did not distinguish them.',
					'confidence'     => 'medium',
					'impact'         => 'Emails, imports, and WooCommerce follow-up tasks wait until cron runs.',
					'recommendation' => 'Use the loopback test on the Cron screen to see whether the server can reach itself. Do not reschedule third-party hooks from this plugin.',
					'fix_safety'     => $disabled ? 'hosting_required' : 'safe_diagnostic',
					'subject'        => 'wp-cron',
					'score_impact'   => $overdue >= 20 ? 12 : 6,
					'additional_information' => 'The 15 minute grace avoids flagging a normal wait for the next visitor.',
				)
			);
		}

		$busy = isset( $cron['busy_hooks'] ) && is_array( $cron['busy_hooks'] ) ? $cron['busy_hooks'] : array();
		if ( $busy !== array() && is_array( $busy[0] ) && (int) $busy[0]['count'] > 15 ) {
			$findings[] = Finding::make(
				array(
					'issue_id'       => 'cron.hook.many',
					'category'       => 'cron',
					'score_category' => 'performance',
					'title'          => 'One cron hook has many queued events',
					'severity'       => 'notice',
					'description'    => $busy[0]['hook'] . ' has ' . (int) $busy[0]['count'] . ' scheduled events.',
					'why_it_matters' => 'A large queue can be normal per-item work, or it can be a hook that never clears.',
					'evidence'       => array( 'hooks' => array_slice( $busy, 0, 5 ) ),
					'root_cause'     => 'The same hook was scheduled many times. That is not enough to call it a duplicate bug.',
					'confidence'     => 'low',
					'impact'         => 'The queue runner has more events to inspect.',
					'recommendation' => 'Compare the hook with the plugin that registered it. Do not delete events from the database by hand.',
					'fix_safety'     => 'safe_diagnostic',
					'subject'        => (string) $busy[0]['hook'],
					'score_impact'   => 3,
					'additional_information' => 'More evidence is required before treating this as a fault.',
				)
			);
		}
		return $findings;
	}
}
