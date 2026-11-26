<?php
/**
 * Escaped admin presentation helpers.
 *
 * @package Almasland\Diagnostic
 */

namespace Almasland\Diagnostic\Admin;

use Almasland\Diagnostic\Reports\ScoreCalculator;
use Almasland\Diagnostic\Support\Bytes;
use Almasland\Diagnostic\Support\Json;

defined( 'ABSPATH' ) || exit;

final class Presentation {

	/**
	 * @param mixed $value Value to print.
	 * @return string
	 */
	public static function text( $value ) {
		if ( $value === null || $value === '' ) {
			return esc_html__( 'Not available', 'almasland-diagnostic' );
		}
		if ( is_bool( $value ) ) {
			return esc_html( $value ? __( 'Yes', 'almasland-diagnostic' ) : __( 'No', 'almasland-diagnostic' ) );
		}
		if ( is_array( $value ) ) {
			return esc_html( Json::encode( $value ) );
		}
		return esc_html( (string) $value );
	}

	/**
	 * @param mixed $bytes Byte count.
	 * @return string
	 */
	public static function bytes( $bytes ) {
		if ( $bytes === null || $bytes === '' ) {
			return esc_html__( 'Not available', 'almasland-diagnostic' );
		}
		return esc_html( Bytes::format( is_numeric( $bytes ) ? (float) $bytes : null ) );
	}

	/**
	 * @param int|null $score Score.
	 */
	public static function score( $label, $score ) {
		$known = $score !== null && $score !== '';
		$safe  = $known ? max( 0, min( 100, (int) $score ) ) : 0;
		$class = $known ? 'ald-score' : 'ald-score ald-score-na';
		echo '<article class="ald-card ald-score-card">';
		echo '<div class="' . esc_attr( $class ) . '" style="--ald-p:' . esc_attr( (string) $safe ) . '"><span>' . ( $known ? esc_html( (string) $safe ) : '&mdash;' ) . '</span></div>';
		echo '<h3>' . esc_html( (string) $label ) . '</h3>';
		echo '<p>' . esc_html( ScoreCalculator::label( $known ? $safe : null ) ) . '</p>';
		echo '</article>';
	}

	/**
	 * @param array<int,array<string,mixed>> $findings Findings.
	 */
	public static function findings( array $findings ) {
		if ( $findings === array() ) {
			echo '<p class="ald-muted">' . esc_html__( 'No open findings. That means the last scan did not record a problem in the categories it measured.', 'almasland-diagnostic' ) . '</p>';
			return;
		}
		foreach ( $findings as $finding ) {
			if ( ! is_array( $finding ) ) {
				continue;
			}
			$severity = isset( $finding['severity'] ) ? (string) $finding['severity'] : 'info';
			echo '<details class="ald-finding ald-sev-' . esc_attr( $severity ) . '">';
			echo '<summary><span class="ald-pill">' . esc_html( self::severityLabel( $severity ) ) . '</span> <strong>' . esc_html( (string) $finding['title'] ) . '</strong></summary>';
			echo '<div class="ald-finding-body">';
			self::row( __( 'What happened', 'almasland-diagnostic' ), isset( $finding['description'] ) ? $finding['description'] : '' );
			self::row( __( 'Why it matters', 'almasland-diagnostic' ), isset( $finding['why_it_matters'] ) ? $finding['why_it_matters'] : '' );
			self::row( __( 'Likely cause', 'almasland-diagnostic' ), isset( $finding['root_cause'] ) ? $finding['root_cause'] : '' );
			self::row( __( 'Confidence', 'almasland-diagnostic' ), isset( $finding['confidence'] ) ? $finding['confidence'] : '' );
			self::row( __( 'Impact', 'almasland-diagnostic' ), isset( $finding['impact'] ) ? $finding['impact'] : '' );
			self::row( __( 'How to fix it', 'almasland-diagnostic' ), isset( $finding['recommendation'] ) ? $finding['recommendation'] : '' );
			self::row( __( 'Who should do it', 'almasland-diagnostic' ), self::safetyLabel( isset( $finding['fix_safety'] ) ? (string) $finding['fix_safety'] : '' ) );
			if ( ! empty( $finding['additional_information'] ) ) {
				self::row( __( 'Still needed', 'almasland-diagnostic' ), $finding['additional_information'] );
			}
			if ( ! empty( $finding['subject'] ) ) {
				self::row( __( 'Subject', 'almasland-diagnostic' ), $finding['subject'] );
			}
			echo '<h4>' . esc_html__( 'Evidence', 'almasland-diagnostic' ) . '</h4>';
			self::evidence( isset( $finding['evidence'] ) && is_array( $finding['evidence'] ) ? $finding['evidence'] : array() );
			if ( ! empty( $finding['first_seen'] ) ) {
				self::row( __( 'Seen', 'almasland-diagnostic' ), $finding['first_seen'] . ' – ' . ( isset( $finding['last_seen'] ) ? $finding['last_seen'] : '' ) . ' (' . ( isset( $finding['occurrence_count'] ) ? (string) $finding['occurrence_count'] : '1' ) . ')' );
			}
			echo '</div></details>';
		}
	}

	/**
	 * @param string $label Label.
	 * @param mixed  $value Value.
	 */
	public static function row( $label, $value ) {
		echo '<p><span>' . esc_html( (string) $label ) . '</span> ' . self::text( $value ) . '</p>';
	}

	/**
	 * @param array<mixed> $evidence Evidence.
	 * @param int          $depth    Nesting depth.
	 */
	public static function evidence( array $evidence, $depth = 0 ) {
		if ( $depth > 2 ) {
			echo '<pre class="ald-code">' . self::text( $evidence ) . '</pre>';
			return;
		}
		echo '<dl class="ald-evidence">';
		$count = 0;
		foreach ( $evidence as $key => $value ) {
			$count++;
			if ( $count > 20 ) {
				echo '<dt>' . esc_html__( 'More', 'almasland-diagnostic' ) . '</dt><dd>' . esc_html__( 'Additional evidence was truncated in this view.', 'almasland-diagnostic' ) . '</dd>';
				break;
			}
			echo '<dt>' . esc_html( (string) $key ) . '</dt><dd>';
			if ( is_array( $value ) ) {
				self::evidence( $value, $depth + 1 );
			} else {
				echo self::text( $value );
			}
			echo '</dd>';
		}
		echo '</dl>';
	}

	/**
	 * @param string $severity Severity.
	 * @return string
	 */
	public static function severityLabel( $severity ) {
		$labels = array(
			'critical' => __( 'Critical', 'almasland-diagnostic' ),
			'warning'  => __( 'Warning', 'almasland-diagnostic' ),
			'notice'   => __( 'Notice', 'almasland-diagnostic' ),
			'info'     => __( 'Info', 'almasland-diagnostic' ),
		);
		return isset( $labels[ $severity ] ) ? $labels[ $severity ] : $severity;
	}

	/**
	 * @param string $safety Safety class.
	 * @return string
	 */
	public static function safetyLabel( $safety ) {
		$labels = array(
			'safe_diagnostic'    => __( 'Safe diagnostic step. Nothing is changed automatically.', 'almasland-diagnostic' ),
			'admin_maintenance'  => __( 'Administrator maintenance. Take a backup and confirm before changing data or configuration.', 'almasland-diagnostic' ),
			'hosting_required'   => __( 'Hosting provider. PHP, cron, or server configuration has to be changed outside WordPress.', 'almasland-diagnostic' ),
		);
		return isset( $labels[ $safety ] ) ? $labels[ $safety ] : $safety;
	}
}
