<?php
/**
 * Elementor Dynamic Tag: Donation Date / Relative Time
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Donation_Date extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-donation-date';
	}

	public function get_title() {
		return esc_html__( 'Donation Date / Time Ago', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-donor-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	protected function register_controls() {
		$this->add_control(
			'date_format_type',
			array(
				'label'   => esc_html__( 'Display Format', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'relative',
				'options' => array(
					'relative' => esc_html__( 'Relative (Yesterday, 4 days ago)', 'awe-charityflow' ),
					'standard' => esc_html__( 'Standard (e.g. Oct 14, 2026)', 'awe-charityflow' ),
				),
			)
		);
	}

	public function render() {
		$post_id     = get_the_ID();
		$format_type = $this->get_settings( 'date_format_type' );
		$post_time   = $post_id ? get_post_time( 'U', false, $post_id ) : 0;

		// Editor preview fallback
		if ( ! $post_time && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo esc_html( 'relative' === $format_type ? __( 'Yesterday', 'awe-charityflow' ) : date_i18n( get_option( 'date_format' ) ) );
			return;
		}

		if ( ! $post_time ) {
			echo esc_html( __( 'Recently', 'awe-charityflow' ) );
			return;
		}

		if ( 'standard' === $format_type ) {
			echo esc_html( date_i18n( get_option( 'date_format' ), $post_time ) );
			return;
		}

		// Relative Human Format
		$now          = current_time( 'timestamp' );
		$diff_seconds = $now - $post_time;

		if ( $diff_seconds < HOUR_IN_SECONDS ) {
			$output = __( 'Just now', 'awe-charityflow' );
		} elseif ( date( 'Y-m-d', $now ) === date( 'Y-m-d', $post_time ) ) {
			$output = __( 'Today', 'awe-charityflow' );
		} elseif ( date( 'Y-m-d', $now - DAY_IN_SECONDS ) === date( 'Y-m-d', $post_time ) ) {
			$output = __( 'Yesterday', 'awe-charityflow' );
		} elseif ( $diff_seconds < 30 * DAY_IN_SECONDS ) {
			/* translators: %s: Time duration e.g. 4 days */
			$output = sprintf( __( '%s ago', 'awe-charityflow' ), human_time_diff( $post_time, $now ) );
		} else {
			$output = date_i18n( get_option( 'date_format' ), $post_time );
		}

		echo esc_html( $output );
	}
}
