<?php
/**
 * Elementor Dynamic Tag: Facebook Share URL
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
	class AWE_CF_Tag_Share_Facebook extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'awe-share-facebook';
		}

		public function get_title() {
			return esc_html__( '📘 Facebook Share URL', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-campaign-group';
		}

		public function get_categories() {
			return array( 'url' );
		}

		public function get_value( array $options = array() ) {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			return 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $post_url );
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $post_url ) );
		}
	}
} else {
	class AWE_CF_Tag_Share_Facebook extends \Elementor\Core\DynamicTags\Tag {

		public function get_name() {
			return 'awe-share-facebook';
		}

		public function get_title() {
			return esc_html__( '📘 Facebook Share URL', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-campaign-group';
		}

		public function get_categories() {
			return array( 'url' );
		}

		public function get_value( array $options = array() ) {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			return 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $post_url );
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $post_url ) );
		}
	}
}
