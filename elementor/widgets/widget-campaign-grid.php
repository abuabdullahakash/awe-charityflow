<?php
/**
 * Elementor Native Widget: Campaign Cards Grid
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

class AWE_CF_Widget_Campaign_Grid extends \Elementor\Widget_Base {

	public function get_name() {
		return 'awe_widget_campaign_grid';
	}

	public function get_title() {
		return esc_html__( 'Volunteer Campaigns Grid', 'awe-charityflow' );
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	public function get_categories() {
		return array( 'awe-charityflow' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Campaign Query', 'awe-charityflow' ),
			)
		);

		$this->add_control(
			'posts_count',
			array(
				'label'   => esc_html__( 'Number of Campaigns to Show', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 30,
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$count    = ! empty( $settings['posts_count'] ) ? absint( $settings['posts_count'] ) : 3;

		echo AWE_CF_Shortcodes::render_campaigns_grid( array( 'count' => $count ) );
	}
}
