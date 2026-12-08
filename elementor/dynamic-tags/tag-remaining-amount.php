<?php
/**
 * Elementor Dynamic Tag: Remaining Target Amount
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Remaining_Amount extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-remaining-amount';
	}

	public function get_title() {
		return esc_html__( 'Remaining Amount to Goal ($)', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'number', 'text' );
	}

	public function get_value( array $options = array() ) {
		$post_id = get_the_ID() ? get_the_ID() : get_queried_object_id();
		if ( ! $post_id ) {
			return 375;
		}
		$goal   = floatval( get_post_meta( $post_id, '_awe_target_goal', true ) );
		$raised = floatval( get_post_meta( $post_id, '_awe_raised_amount', true ) );
		if ( $goal <= 0 ) {
			$goal = 1500;
		}

		if ( $raised <= 0 && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return 375;
		}

		return max( 0, $goal - $raised );
	}

	public function render() {
		echo esc_html( number_format( $this->get_value() ) );
	}
}
