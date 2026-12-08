<?php
/**
 * Elementor Dynamic Tag: Campaign Photo Gallery
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) ) {
	return;
}

class AWE_CF_Tag_Campaign_Gallery extends \Elementor\Core\DynamicTags\Data_Tag {

	public function get_name() {
		return 'awe-campaign-gallery';
	}

	public function get_title() {
		return esc_html__( 'Campaign Photo Gallery', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'gallery' );
	}

	public function get_value( array $options = array() ) {
		$post_id     = get_the_ID();
		$gallery_ids = get_post_meta( $post_id, '_awe_campaign_gallery_ids', true );

		if ( empty( $gallery_ids ) ) {
			return array();
		}

		$ids    = array_filter( array_map( 'absint', explode( ',', $gallery_ids ) ) );
		$images = array();

		foreach ( $ids as $attachment_id ) {
			$url = wp_get_attachment_image_url( $attachment_id, 'full' );
			if ( $url ) {
				$images[] = array(
					'id'  => $attachment_id,
					'url' => $url,
				);
			}
		}

		return $images;
	}
}
