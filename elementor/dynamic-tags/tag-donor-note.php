<?php
/**
 * Elementor Dynamic Tag: Donor Message / Note
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Donor_Note extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-donor-note';
	}

	public function get_title() {
		return esc_html__( 'Donor Message / Note', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-donor-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	protected function register_controls() {
		$this->add_control(
			'wrap_in_quotes',
			array(
				'label'   => esc_html__( 'Wrap in Quotation Marks ("")', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'no',
			)
		);
	}

	public function render() {
		$post_id = get_the_ID();
		$note    = '';

		if ( $post_id ) {
			$note = get_post_meta( $post_id, '_awe_donor_note', true );
		}

		// Editor preview fallback
		if ( empty( $note ) && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$note = 'Go Sarah! Can\'t wait to see photos from Peru.';
		}

		if ( empty( $note ) ) {
			return;
		}

		$wrap = 'yes' === $this->get_settings( 'wrap_in_quotes' );
		if ( $wrap ) {
			$note = '"' . trim( $note, '"' ) . '"';
		}

		echo esc_html( $note );
	}
}
