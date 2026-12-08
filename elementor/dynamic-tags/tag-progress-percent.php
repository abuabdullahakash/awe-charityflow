<?php
/**
 * Elementor Dynamic Tag: Progress Percent
 * Returns numeric percentage funded (0-100) with Data_Tag support for Elementor Progress Bar and Text widgets.
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Progress_Percent extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-progress-percent';
	}

	public function get_title() {
		return esc_html__( 'Percentage Funded (%)', 'awe-charityflow' );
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
			return 75;
		}
		$goal   = floatval( get_post_meta( $post_id, '_awe_target_goal', true ) );
		$raised = floatval( get_post_meta( $post_id, '_awe_raised_amount', true ) );
		if ( $goal <= 0 ) {
			$goal = 1500;
		}
		if ( $raised <= 0 && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return 75;
		}
		return min( 100, round( ( $raised / $goal ) * 100 ) );
	}

	public function render() {
		echo esc_html( $this->get_value() );
	}
}
