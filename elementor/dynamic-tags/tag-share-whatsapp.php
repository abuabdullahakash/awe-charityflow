<?php
/**
 * Elementor Dynamic Tag: WhatsApp Share URL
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
	class AWE_CF_Tag_Share_WhatsApp extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'awe-share-whatsapp';
		}

		public function get_title() {
			return esc_html__( '💬 WhatsApp Share URL', 'awe-charityflow' );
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
			$text     = rawurlencode( 'Support ' . $name . ' volunteer trip: ' . $post_url );
			return 'https://api.whatsapp.com/send?text=' . $text;
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$text     = rawurlencode( 'Support ' . $name . ' volunteer trip: ' . $post_url );
			echo esc_url( 'https://api.whatsapp.com/send?text=' . $text );
		}
	}
} else {
	class AWE_CF_Tag_Share_WhatsApp extends \Elementor\Core\DynamicTags\Tag {

		public function get_name() {
			return 'awe-share-whatsapp';
		}

		public function get_title() {
			return esc_html__( '💬 WhatsApp Share URL', 'awe-charityflow' );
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
			$text     = rawurlencode( 'Support ' . $name . ' volunteer trip: ' . $post_url );
			return 'https://api.whatsapp.com/send?text=' . $text;
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$text     = rawurlencode( 'Support ' . $name . ' volunteer trip: ' . $post_url );
			echo esc_url( 'https://api.whatsapp.com/send?text=' . $text );
		}
	}
}
