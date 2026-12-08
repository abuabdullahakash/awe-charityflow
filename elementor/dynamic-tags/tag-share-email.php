<?php
/**
 * Elementor Dynamic Tag: Email Share URL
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
	class AWE_CF_Tag_Share_Email extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'awe-share-email';
		}

		public function get_title() {
			return esc_html__( '✉️ Email Share URL', 'awe-charityflow' );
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
			$subj     = rawurlencode( 'Support ' . $name . ' Volunteer Trip' );
			$body     = rawurlencode( 'Please support ' . $name . "'s volunteer trip with " . get_bloginfo( 'name' ) . ': ' . $post_url );
			return esc_url( 'mailto:?subject=' . $subj . '&body=' . $body, array( 'mailto' ) );
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$subj     = rawurlencode( 'Support ' . $name . ' Volunteer Trip' );
			$body     = rawurlencode( 'Please support ' . $name . "'s volunteer trip with " . get_bloginfo( 'name' ) . ': ' . $post_url );
			echo esc_url( 'mailto:?subject=' . $subj . '&body=' . $body, array( 'mailto' ) );
		}
	}
} else {
	class AWE_CF_Tag_Share_Email extends \Elementor\Core\DynamicTags\Tag {

		public function get_name() {
			return 'awe-share-email';
		}

		public function get_title() {
			return esc_html__( '✉️ Email Share URL', 'awe-charityflow' );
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
			$subj     = rawurlencode( 'Support ' . $name . ' Volunteer Trip' );
			$body     = rawurlencode( 'Please support ' . $name . "'s volunteer trip with " . get_bloginfo( 'name' ) . ': ' . $post_url );
			return esc_url( 'mailto:?subject=' . $subj . '&body=' . $body, array( 'mailto' ) );
		}

		public function render() {
			$post_id  = get_the_ID();
			$post_url = get_permalink( $post_id );
			$name     = get_post_meta( $post_id, '_awe_volunteer_name', true );
			if ( empty( $name ) ) {
				$name = get_the_title( $post_id );
			}
			$subj     = rawurlencode( 'Support ' . $name . ' Volunteer Trip' );
			$body     = rawurlencode( 'Please support ' . $name . "'s volunteer trip with " . get_bloginfo( 'name' ) . ': ' . $post_url );
			echo esc_url( 'mailto:?subject=' . $subj . '&body=' . $body, array( 'mailto' ) );
		}
	}
}
