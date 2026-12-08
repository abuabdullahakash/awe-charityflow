<?php
/**
 * Elementor Dynamic Tag: Target Goal Amount
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Target_Goal extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-target-goal';
	}

	public function get_title() {
		return esc_html__( 'Target Goal Amount ($)', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array(
			\Elementor\Modules\DynamicTags\Module::NUMBER_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
		);
	}

	public function get_value( array $options = array() ) {
		$post_id = get_the_ID() ? get_the_ID() : get_queried_object_id();
		if ( ! $post_id ) {
			return 1500;
		}
		$goal = floatval( get_post_meta( $post_id, '_awe_target_goal', true ) );
		if ( $goal <= 0 ) {
			$goal = 1500;
		}

		return $goal;
	}

	public function render() {
		echo esc_html( number_format( $this->get_value() ) );
	}
}
