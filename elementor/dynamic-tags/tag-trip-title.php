<?php
/**
 * Elementor Dynamic Tag: Trip Title & Location
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Trip_Title extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-trip-title';
	}

	public function get_title() {
		return esc_html__( 'Trip Destination & Title', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id    = get_the_ID();
		$trip_title = get_post_meta( $post_id, '_awe_trip_title', true );
		echo esc_html( $trip_title );
	}
}
