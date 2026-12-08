<?php
/**
 * Elementor Dynamic Tag: Twitter / X Share URL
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
	class AWE_CF_Tag_Share_Twitter extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'awe-share-twitter';
		}

		public function get_title() {
			return esc_html__( '𝕏 Twitter / X Share URL', 'awe-charityflow' );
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
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$text     = rawurlencode( 'Support ' . $name . "'s volunteer campaign with " . get_bloginfo( 'name' ) . '!' );
			return 'https://twitter.com/intent/tweet?url=' . rawurlencode( $post_url ) . '&text=' . $text;
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$text     = rawurlencode( 'Support ' . $name . "'s volunteer campaign with " . get_bloginfo( 'name' ) . '!' );
			echo esc_url( 'https://twitter.com/intent/tweet?url=' . rawurlencode( $post_url ) . '&text=' . $text );
		}
	}
} else {
	class AWE_CF_Tag_Share_Twitter extends \Elementor\Core\DynamicTags\Tag {

		public function get_name() {
			return 'awe-share-twitter';
		}

		public function get_title() {
			return esc_html__( '𝕏 Twitter / X Share URL', 'awe-charityflow' );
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
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$text     = rawurlencode( 'Support ' . $name . "'s volunteer campaign with " . get_bloginfo( 'name' ) . '!' );
			return 'https://twitter.com/intent/tweet?url=' . rawurlencode( $post_url ) . '&text=' . $text;
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$text     = rawurlencode( 'Support ' . $name . "'s volunteer campaign with " . get_bloginfo( 'name' ) . '!' );
			echo esc_url( 'https://twitter.com/intent/tweet?url=' . rawurlencode( $post_url ) . '&text=' . $text );
		}
	}
}
