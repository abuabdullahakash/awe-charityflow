<?php
/**
 * Elementor Dynamic Tag: Goal Summary ($1,800 of $2,000)
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Goal_Summary extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-goal-summary';
	}

	public function get_title() {
		return esc_html__( 'Goal Summary ($ Raised of $ Target)', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id = get_the_ID();
		$raised  = floatval( get_post_meta( $post_id, '_awe_raised_amount', true ) );
		$goal    = floatval( get_post_meta( $post_id, '_awe_target_goal', true ) );

		if ( $goal <= 0 ) {
			$goal = 1500;
		}

		$currency = get_option( 'awe_cf_currency_symbol', '$' );
		$output   = sprintf( '%1$s%2$s of %1$s%3$s', $currency, number_format( $raised ), number_format( $goal ) );

		echo esc_html( $output );
	}
}
