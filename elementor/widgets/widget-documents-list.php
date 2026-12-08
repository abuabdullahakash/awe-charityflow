<?php
/**
 * Elementor Native Widget: Documents List
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

class AWE_CF_Widget_Documents_List extends \Elementor\Widget_Base {

	public function get_name() {
		return 'awe_widget_documents_list';
	}

	public function get_title() {
		return esc_html__( 'PDF Documents List', 'awe-charityflow' );
	}

	public function get_icon() {
		return 'eicon-document-file';
	}

	public function get_categories() {
		return array( 'awe-charityflow' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Documents Settings', 'awe-charityflow' ),
			)
		);

		$this->add_control(
			'info_note',
			array(
				'type' => \Elementor\Controls_Manager::RAW_HTML,
				'raw'  => esc_html__( 'Displays all active PDF compliance and governance documents in horizontal list format.', 'awe-charityflow' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		echo AWE_CF_Shortcodes::render_documents_list();
	}
}
