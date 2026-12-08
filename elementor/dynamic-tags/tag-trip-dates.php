<?php
/**
 * Elementor Dynamic Tag: Trip Dates
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Trip_Dates extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-trip-dates';
	}

	public function get_title() {
		return esc_html__( 'Trip Dates', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id = get_the_ID();
		$dates   = get_post_meta( $post_id, '_awe_trip_dates', true );
		echo esc_html( $dates );
	}
}
