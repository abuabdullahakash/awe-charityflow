<?php
/**
 * Elementor Native Widget: Donation Sidebar Box & Modal Card
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

class AWE_CF_Widget_Donation_Box extends \Elementor\Widget_Base {

	public function get_name() {
		return 'awe_widget_donation_box';
	}

	public function get_title() {
		return esc_html__( 'CharityFlow Donation Box', 'awe-charityflow' );
	}

	public function get_icon() {
		return 'eicon-heart';
	}

	public function get_categories() {
		return array( 'awe-charityflow' );
	}

	protected function register_controls() {

		// ================= CONTENT TAB: LAYOUT SELECTION =================
		$this->start_controls_section(
			'section_layout_template',
			array(
				'label' => esc_html__( 'Layout & Template Style', 'awe-charityflow' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout_template',
			array(
				'label'   => esc_html__( 'Select Layout Template', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'template_1',
				'options' => array(
					'template_1' => esc_html__( 'Template 1: Single Campaign Sidebar Box (with Progress Bar)', 'awe-charityflow' ),
				),
			)
		);

		$this->end_controls_section();

		// ================= CONTENT TAB: TEMPLATE 1 SETTINGS =================
		$this->start_controls_section(
			'section_content_t1',
			array(
				'label'     => esc_html__( 'Campaign & Form Settings', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_CONTENT,
				'condition' => array(
					'layout_template' => 'template_1',
				),
			)
		);

		$this->add_control(
			'custom_campaign_id',
			array(
				'label'       => esc_html__( 'Campaign Post ID', 'awe-charityflow' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => '',
				'description' => esc_html__( 'Leave blank to automatically detect current campaign.', 'awe-charityflow' ),
			)
		);

		$this->add_control(
			'box_badge_text',
			array(
				'label'   => esc_html__( 'Tax Badge Text', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( '100% Tax Deductible', 'awe-charityflow' ),
			)
		);

		$this->add_control(
			'box_title_override',
			array(
				'label'       => esc_html__( 'Box Title (Leave blank for auto "Fund [Volunteer]")', 'awe-charityflow' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Fund this Volunteer', 'awe-charityflow' ),
			)
		);

		$this->add_control(
			'default_amount',
			array(
				'label'   => esc_html__( 'Default Selected Amount ($)', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 50,
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => esc_html__( 'Donate Button Text', 'awe-charityflow' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( '❤️ Donate to [Volunteer]', 'awe-charityflow' ),
				'description' => esc_html__( 'Use [Volunteer] to dynamically insert name.', 'awe-charityflow' ),
			)
		);

		$this->add_control(
			'full_width',
			array(
				'label'        => esc_html__( 'Full Width (100% of Parent Container)', 'awe-charityflow' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'awe-charityflow' ),
				'label_off'    => esc_html__( 'No', 'awe-charityflow' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'selectors'    => array(
					'{{WRAPPER}} .awe-donation-sidebar-box' => 'width: 100% !important; max-width: 100% !important;',
				),
			)
		);

		$this->end_controls_section();




		// ================= STYLE TAB: TEMPLATE 1 (CONTAINER BOX) =================
		$this->start_controls_section(
			'section_style_box',
			array(
				'label'     => esc_html__( 'Container Box', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_1',
				),
			)
		);

		$this->add_control(
			'box_bg_color',
			array(
				'label'     => esc_html__( 'Background Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-sidebar-box' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => esc_html__( 'Padding', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array(
					'top'      => '32',
					'right'    => '28',
					'bottom'   => '32',
					'left'     => '28',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donation-sidebar-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .awe-donation-sidebar-box',
			)
		);

		$this->add_control(
			'box_border_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => '16',
					'right'    => '16',
					'bottom'   => '16',
					'left'     => '16',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donation-sidebar-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .awe-donation-sidebar-box',
			)
		);

		$this->end_controls_section();

		// ================= STYLE TAB: COLORS & TYPOGRAPHY =================
		$this->start_controls_section(
			'section_style_typography',
			array(
				'label'     => esc_html__( 'Colors & Typography', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_1',
				),
			)
		);

		$this->add_control(
			'primary_color',
			array(
				'label'     => esc_html__( 'Primary Theme Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-btn-primary' => 'background-color: {{VALUE}} !important;',
					'{{WRAPPER}} .awe-progress-fill' => 'background-color: {{VALUE}} !important;',
					'{{WRAPPER}} .awe-chip.active' => 'background-color: {{VALUE}} !important; border-color: {{VALUE}} !important; color: #ffffff !important;',
					'{{WRAPPER}} .awe-tax-badge' => 'color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Title Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-box-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .awe-box-title',
			)
		);

		$this->end_controls_section();

		// ================= STYLE TAB: DONATION CHIPS & PRESETS =================
		$this->start_controls_section(
			'section_style_chips',
			array(
				'label'     => esc_html__( 'Donation Chips & Presets', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_1',
				),
			)
		);

		$this->add_control(
			'chip_bg_color',
			array(
				'label'     => esc_html__( 'Chip Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-chip' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'chip_text_color',
			array(
				'label'     => esc_html__( 'Chip Text Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-chip' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'chip_active_bg_color',
			array(
				'label'     => esc_html__( 'Active Chip Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-chip.active' => 'background-color: {{VALUE}} !important; border-color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_control(
			'chip_active_text_color',
			array(
				'label'     => esc_html__( 'Active Chip Text Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-chip.active' => 'color: {{VALUE}} !important;',
				),
			)
		);

		$this->end_controls_section();

		// ================= STYLE TAB: DONOR INPUT FIELDS =================
		$this->start_controls_section(
			'section_style_donor_fields',
			array(
				'label'     => esc_html__( 'Donor Input Fields', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_1',
				),
			)
		);

		$this->add_control(
			'donor_input_bg',
			array(
				'label'     => esc_html__( 'Input Background Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-donor-quick-inputs .awe-control' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .awe-custom-amount-wrap'              => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'donor_input_text_color',
			array(
				'label'     => esc_html__( 'Input Text Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-donor-quick-inputs .awe-control' => 'color: {{VALUE}};',
					'{{WRAPPER}} .awe-custom-amount-input'             => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'donor_input_placeholder_color',
			array(
				'label'     => esc_html__( 'Placeholder Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#94a3b8',
				'selectors' => array(
					'{{WRAPPER}} .awe-donor-quick-inputs .awe-control::placeholder' => 'color: {{VALUE}}; opacity: 1;',
				),
			)
		);

		$this->add_control(
			'donor_input_border_color',
			array(
				'label'     => esc_html__( 'Border Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#e2e8f0',
				'selectors' => array(
					'{{WRAPPER}} .awe-donor-quick-inputs .awe-control' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .awe-custom-amount-wrap'              => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'donor_input_focus_border_color',
			array(
				'label'     => esc_html__( 'Focus Border Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-donor-quick-inputs .awe-control:focus' => 'border-color: {{VALUE}} !important; box-shadow: 0 0 0 3px rgba(203,65,84,0.15) !important;',
					'{{WRAPPER}} .awe-custom-amount-wrap:focus-within'      => 'border-color: {{VALUE}} !important; box-shadow: 0 0 0 3px rgba(203,65,84,0.15) !important;',
				),
			)
		);

		$this->add_control(
			'donor_input_border_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donor-quick-inputs .awe-control' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .awe-custom-amount-wrap'              => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'donor_input_padding',
			array(
				'label'      => esc_html__( 'Padding', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donor-quick-inputs .awe-control' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'donor_input_typography',
				'selector' => '{{WRAPPER}} .awe-donor-quick-inputs .awe-control',
			)
		);

		$this->end_controls_section();

		// ================= STYLE TAB: DONATE BUTTON =================
		$this->start_controls_section(
			'section_style_button',
			array(
				'label'     => esc_html__( 'Donate Button', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_1',
				),
			)
		);

		$this->add_control(
			'btn_bg_color',
			array(
				'label'     => esc_html__( 'Button Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-trigger-donate' => 'background-color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_control(
			'btn_hover_bg_color',
			array(
				'label'     => esc_html__( 'Button Hover Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#b03043',
				'selectors' => array(
					'{{WRAPPER}} .awe-trigger-donate:hover' => 'background-color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typography',
				'selector' => '{{WRAPPER}} .awe-trigger-donate',
			)
		);

		$this->add_control(
			'btn_border_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .awe-trigger-donate' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();


		// ================= STYLE TAB: TEMPLATE 2 (CARD CONTAINER) =================
		$this->start_controls_section(
			'section_style_t2_card',
			array(
				'label'     => esc_html__( 'Card Container (Template 2)', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_2',
				),
			)
		);

		$this->add_control(
			't2_card_bg_color',
			array(
				'label'     => esc_html__( 'Card Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			't2_card_padding',
			array(
				'label'      => esc_html__( 'Padding', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array(
					'top'      => '36',
					'right'    => '32',
					'bottom'   => '36',
					'left'     => '32',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donation-modal-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 't2_card_border',
				'selector' => '{{WRAPPER}} .awe-donation-modal-card',
			)
		);

		$this->add_control(
			't2_card_border_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => '16',
					'right'    => '16',
					'bottom'   => '16',
					'left'     => '16',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donation-modal-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 't2_card_box_shadow',
				'selector' => '{{WRAPPER}} .awe-donation-modal-card',
			)
		);

		$this->end_controls_section();


		// ================= STYLE TAB: TEMPLATE 2 (BADGE & HEADINGS) =================
		$this->start_controls_section(
			'section_style_t2_headings',
			array(
				'label'     => esc_html__( 'Tax Badge & Headings (Template 2)', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_2',
				),
			)
		);

		$this->add_control(
			't2_badge_heading',
			array(
				'label' => esc_html__( 'Tax Badge', 'awe-charityflow' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			't2_badge_color',
			array(
				'label'     => esc_html__( 'Badge Text Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-tax-badge' => 'color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_control(
			't2_badge_bg',
			array(
				'label'     => esc_html__( 'Badge Background Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#fff1f2',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-tax-badge' => 'background-color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 't2_badge_typography',
				'selector' => '{{WRAPPER}} .awe-donation-modal-card .awe-tax-badge',
			)
		);

		$this->add_control(
			't2_title_heading',
			array(
				'label'     => esc_html__( 'Main Title', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			't2_title_color',
			array(
				'label'     => esc_html__( 'Title Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-modal-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 't2_title_typography',
				'selector' => '{{WRAPPER}} .awe-modal-title',
			)
		);

		$this->add_control(
			't2_subtitle_heading',
			array(
				'label'     => esc_html__( 'Subtitle', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			't2_subtitle_color',
			array(
				'label'     => esc_html__( 'Subtitle Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-modal-subtitle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 't2_subtitle_typography',
				'selector' => '{{WRAPPER}} .awe-modal-subtitle',
			)
		);

		$this->end_controls_section();


		// ================= STYLE TAB: TEMPLATE 2 (PRESET CHIPS) =================
		$this->start_controls_section(
			'section_style_t2_chips',
			array(
				'label'     => esc_html__( 'Donation Amount Chips (Template 2)', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_2',
				),
			)
		);

		$this->add_control(
			't2_chip_bg',
			array(
				'label'     => esc_html__( 'Chip Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-chip' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_chip_text_color',
			array(
				'label'     => esc_html__( 'Chip Text Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-chip' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_chip_border_color',
			array(
				'label'     => esc_html__( 'Chip Border Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#e2e8f0',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-chip' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_chip_active_bg',
			array(
				'label'     => esc_html__( 'Active Chip Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#fff1f2',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-chip.active' => 'background-color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_control(
			't2_chip_active_text_color',
			array(
				'label'     => esc_html__( 'Active Chip Text Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-chip.active' => 'color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_control(
			't2_chip_active_border_color',
			array(
				'label'     => esc_html__( 'Active Chip Border Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-chip.active' => 'border-color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 't2_chip_typography',
				'selector' => '{{WRAPPER}} .awe-donation-modal-card .awe-chip',
			)
		);

		$this->add_control(
			't2_chip_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-chip' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();


		// ================= STYLE TAB: TEMPLATE 2 (INPUT FIELDS) =================
		$this->start_controls_section(
			'section_style_t2_fields',
			array(
				'label'     => esc_html__( 'Form Fields & Labels (Template 2)', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_2',
				),
			)
		);

		$this->add_control(
			't2_label_color',
			array(
				'label'     => esc_html__( 'Field Labels Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-field-label' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 't2_label_typography',
				'selector' => '{{WRAPPER}} .awe-donation-modal-card .awe-field-label',
			)
		);

		$this->add_control(
			't2_input_bg',
			array(
				'label'     => esc_html__( 'Input Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-control' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .awe-donation-modal-card .awe-modal-amount-wrap' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_input_color',
			array(
				'label'     => esc_html__( 'Input Text Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-control' => 'color: {{VALUE}};',
					'{{WRAPPER}} .awe-donation-modal-card .awe-custom-amount-input' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_input_border_color',
			array(
				'label'     => esc_html__( 'Input Border Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#e2e8f0',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-control' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .awe-donation-modal-card .awe-modal-amount-wrap' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_input_focus_border_color',
			array(
				'label'     => esc_html__( 'Focus Border Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#cb4154',
				'selectors' => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-control:focus' => 'border-color: {{VALUE}} !important; box-shadow: 0 0 0 3px rgba(203,65,84,0.15);',
					'{{WRAPPER}} .awe-donation-modal-card .awe-modal-amount-wrap:focus-within' => 'border-color: {{VALUE}} !important; box-shadow: 0 0 0 3px rgba(203,65,84,0.15);',
				),
			)
		);

		$this->add_control(
			't2_input_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .awe-donation-modal-card .awe-control' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .awe-donation-modal-card .awe-modal-amount-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();


		// ================= STYLE TAB: TEMPLATE 2 (PAYMENT GATEWAYS) =================
		$this->start_controls_section(
			'section_style_t2_gateways',
			array(
				'label'     => esc_html__( 'Payment Gateway Cards (Template 2)', 'awe-charityflow' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout_template' => 'template_2',
					't2_show_gateways' => 'yes',
				),
			)
		);

		$this->add_control(
			't2_gw_card_bg',
			array(
				'label'     => esc_html__( 'Card Background', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .awe-gateway-card' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_gw_card_border',
			array(
				'label'     => esc_html__( 'Card Border Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#e2e8f0',
				'selectors' => array(
					'{{WRAPPER}} .awe-gateway-card' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_gw_card_active_border',
			array(
				'label'     => esc_html__( 'Active Border / Accent Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#0284c7',
				'selectors' => array(
					'{{WRAPPER}} .awe-gateway-card.active' => 'border-color: {{VALUE}} !important; box-shadow: 0 0 0 1px {{VALUE}};',
					'{{WRAPPER}} .awe-gateway-card input:checked + .awe-gateway-radio-custom' => 'border-color: {{VALUE}}; background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			't2_gw_card_text_color',
			array(
				'label'     => esc_html__( 'Gateway Title Color', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#111c2e',
				'selectors' => array(
					'{{WRAPPER}} .awe-gateway-card .awe-gateway-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 't2_gw_card_typography',
				'selector' => '{{WRAPPER}} .awe-gateway-card .awe-gateway-title',
			)
		);

		$this->add_control(
			't2_gw_card_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'awe-charityflow' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => '8',
					'right'    => '8',
					'bottom'   => '8',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .awe-gateway-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();




	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$c_id = ! empty( $settings['custom_campaign_id'] ) ? absint( $settings['custom_campaign_id'] ) : get_the_ID();

		echo AWE_CF_Shortcodes::render_donate_box( array(
			'campaign_id'    => $c_id,
			'badge_text'     => ! empty( $settings['box_badge_text'] ) ? $settings['box_badge_text'] : '',
			'title_override' => ! empty( $settings['box_title_override'] ) ? $settings['box_title_override'] : '',
			'default_amount' => ! empty( $settings['default_amount'] ) ? $settings['default_amount'] : 50,
			'button_text'    => ! empty( $settings['button_text'] ) ? $settings['button_text'] : '',
		) );
	}
}
