<?php
/**
 * Elementor Dynamic Tag: Document Badge Text
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Document_Badge extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-document-badge';
	}

	public function get_title() {
		return esc_html__( 'Document Compliance Badge', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-document-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id = get_the_ID();
		$badge   = get_post_meta( $post_id, '_awe_pdf_badge', true );
		echo esc_html( $badge );
	}
}
