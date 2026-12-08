<?php
/**
 * Elementor Dynamic Tag: Copy Campaign Permalink Action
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
	class AWE_CF_Tag_Copy_Link extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'awe-copy-link';
		}

		public function get_title() {
			return esc_html__( '🔗 1-Click Copy Link Action', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-campaign-group';
		}

		public function get_categories() {
			return array( 'url' );
		}

		public function get_value( array $options = array() ) {
			$post_id = get_the_ID();
			return get_permalink( $post_id );
		}

		public function render() {
			$post_id = get_the_ID();
			echo esc_url( get_permalink( $post_id ) );
		}
	}
} else {
	class AWE_CF_Tag_Copy_Link extends \Elementor\Core\DynamicTags\Tag {

		public function get_name() {
			return 'awe-copy-link';
		}

		public function get_title() {
			return esc_html__( '🔗 1-Click Copy Link Action', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-campaign-group';
		}

		public function get_categories() {
			return array( 'url' );
		}

		public function get_value( array $options = array() ) {
			$post_id = get_the_ID();
			return get_permalink( $post_id );
		}

		public function render() {
			$post_id = get_the_ID();
			echo esc_url( get_permalink( $post_id ) );
		}
	}
}
