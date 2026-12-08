<?php
/**
 * Elementor Dynamic Tag: Volunteer Name
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Volunteer_Name extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-volunteer-name';
	}

	public function get_title() {
		return esc_html__( 'Volunteer Name', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id = get_the_ID();
		$name    = get_post_meta( $post_id, '_awe_volunteer_name', true );
		if ( empty( $name ) ) {
			$name = get_the_title( $post_id );
		}
		echo esc_html( $name );
	}
}
