<?php
/**
 * Elementor Dynamic Tag: PDF Download URL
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
	class AWE_CF_Tag_PDF_Download_URL extends \Elementor\Core\DynamicTags\Data_Tag {

		public function get_name() {
			return 'awe-pdf-download-url';
		}

		public function get_title() {
			return esc_html__( 'PDF Download Link (URL)', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-document-group';
		}

		public function get_categories() {
			return array( 'url' );
		}

		public function get_value( array $options = array() ) {
			$post_id  = get_the_ID();
			$file_url = get_post_meta( $post_id, '_awe_pdf_file_url', true );
			return esc_url_raw( $file_url );
		}

		public function render() {
			$post_id  = get_the_ID();
			$file_url = get_post_meta( $post_id, '_awe_pdf_file_url', true );
			echo esc_url( $file_url );
		}
	}
} else {
	class AWE_CF_Tag_PDF_Download_URL extends \Elementor\Core\DynamicTags\Tag {

		public function get_name() {
			return 'awe-pdf-download-url';
		}

		public function get_title() {
			return esc_html__( 'PDF Download Link (URL)', 'awe-charityflow' );
		}

		public function get_group() {
			return 'awe-document-group';
		}

		public function get_categories() {
			return array( 'url' );
		}

		public function get_value( array $options = array() ) {
			$post_id  = get_the_ID();
			$file_url = get_post_meta( $post_id, '_awe_pdf_file_url', true );
			return esc_url_raw( $file_url );
		}

		public function render() {
			$post_id  = get_the_ID();
			$file_url = get_post_meta( $post_id, '_awe_pdf_file_url', true );
			echo esc_url( $file_url );
		}
	}
}
