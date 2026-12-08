<?php
/**
 * Elementor Dynamic Tag: Raised Amount
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Raised_Amount extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-raised-amount';
	}

	public function get_title() {
		return esc_html__( 'Raised Amount ($)', 'awe-charityflow' );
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
			return 1125;
		}
		$raised = floatval( get_post_meta( $post_id, '_awe_raised_amount', true ) );

		if ( $raised <= 0 && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return 1125;
		}

		return $raised;
	}

	public function render() {
		echo esc_html( number_format( $this->get_value() ) );
	}
}
