<?php
/**
 * Elementor Dynamic Tag: Trip Cover Banner (Image)
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) ) {
	return;
}

class AWE_CF_Tag_Campaign_Cover extends \Elementor\Core\DynamicTags\Data_Tag {

	public function get_name() {
		return 'awe-campaign-cover';
	}

	public function get_title() {
		return esc_html__( 'Trip Cover Banner Photo', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'image' );
	}

	public function get_value( array $options = array() ) {
		$post_id   = get_the_ID();
		$cover_url = get_post_meta( $post_id, '_awe_cover_url', true );

		if ( empty( $cover_url ) && has_post_thumbnail( $post_id ) ) {
			return array(
				'id'  => get_post_thumbnail_id( $post_id ),
				'url' => get_the_post_thumbnail_url( $post_id, 'full' ),
			);
		}

		return array(
			'id'  => '',
			'url' => esc_url( $cover_url ),
		);
	}
}
