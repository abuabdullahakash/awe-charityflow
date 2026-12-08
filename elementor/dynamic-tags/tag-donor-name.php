<?php
/**
 * Elementor Dynamic Tag: Donor Name
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Donor_Name extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-donor-name';
	}

	public function get_title() {
		return esc_html__( 'Donor Name', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-donor-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id = get_the_ID();
		$name    = '';

		if ( $post_id ) {
			$name = get_post_meta( $post_id, '_awe_donor_name', true );
			if ( empty( $name ) ) {
				$title = get_the_title( $post_id );
				if ( ! empty( $title ) && strpos( $title, 'Donation of' ) === false ) {
					$name = $title;
				}
			}
		}

		// Editor preview fallback
		if ( empty( $name ) && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$name = 'Elena Rostova';
		}

		if ( empty( $name ) ) {
			$name = __( 'Anonymous', 'awe-charityflow' );
		}

		echo esc_html( $name );
	}
}
