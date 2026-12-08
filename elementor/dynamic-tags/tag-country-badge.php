<?php
/**
 * Elementor Dynamic Tag: Country / Location Badge
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Country_Badge extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-country-badge';
	}

	public function get_title() {
		return esc_html__( 'Country / Location Badge', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id = get_the_ID();
		$badge   = get_post_meta( $post_id, '_awe_country_badge', true );

		if ( empty( $badge ) ) {
			// Fallback to trip title or default
			$badge = get_post_meta( $post_id, '_awe_trip_title', true );
		}

		echo esc_html( $badge );
	}
}
