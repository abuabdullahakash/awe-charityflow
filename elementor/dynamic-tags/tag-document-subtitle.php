<?php
/**
 * Elementor Dynamic Tag: Document Subtitle / Note
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Document_Subtitle extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-document-subtitle';
	}

	public function get_title() {
		return esc_html__( 'Document Subtitle / Description', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-document-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id  = get_the_ID();
		$subtitle = get_post_meta( $post_id, '_awe_pdf_subtitle', true );
		if ( empty( $subtitle ) ) {
			$subtitle = get_the_excerpt( $post_id );
		}
		echo esc_html( $subtitle );
	}
}
