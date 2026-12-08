<?php
/**
 * Elementor Dynamic Tag: Secure Checkout URL
 * Returns direct URL to dedicated checkout page with current campaign ID query arg.
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

if ( class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) ) {
	class AWE_CF_Tag_Donate_Action extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'awe-donate-action';
		}

		public function get_title() {
			return esc_html__( 'Secure Checkout URL', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-campaign-group';
		}

		public function get_categories() {
			return array( \Elementor\Modules\DynamicTags\Module::URL_CATEGORY );
		}

		public function get_value( array $options = array() ) {
			$post_id = get_the_ID() ? get_the_ID() : get_queried_object_id();
			return AWE_CF_Secure_Checkout::get_checkout_url( $post_id );
		}

		public function render() {
			$post_id = get_the_ID() ? get_the_ID() : get_queried_object_id();
			echo esc_url( AWE_CF_Secure_Checkout::get_checkout_url( $post_id ) );
		}
	}
} else {
	class AWE_CF_Tag_Donate_Action extends \Elementor\Core\DynamicTags\Tag {

		public function get_name() {
			return 'awe-donate-action';
		}

		public function get_title() {
			return esc_html__( 'Secure Checkout URL', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-campaign-group';
		}

		public function get_categories() {
			return array( 'url' );
		}

		public function get_value( array $options = array() ) {
			$post_id = get_the_ID() ? get_the_ID() : get_queried_object_id();
			return AWE_CF_Secure_Checkout::get_checkout_url( $post_id );
		}

		public function render() {
			$post_id = get_the_ID() ? get_the_ID() : get_queried_object_id();
			echo esc_url( AWE_CF_Secure_Checkout::get_checkout_url( $post_id ) );
		}
	}
}
