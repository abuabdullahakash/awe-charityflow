<?php
/**
 * Elementor Dynamic Tag: Donor / Donation Amount
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Donor_Amount extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-donor-amount';
	}

	public function get_title() {
		return esc_html__( 'Donation / Contribution Amount', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-donor-group';
	}

	public function get_categories() {
		return array(
			\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::NUMBER_CATEGORY,
		);
	}

	protected function register_controls() {
		$this->add_control(
			'show_plus_prefix',
			array(
				'label'   => esc_html__( 'Show Plus (+) Prefix', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'currency_symbol',
			array(
				'label'   => esc_html__( 'Currency Symbol', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => '$',
			)
		);
	}

	public function render() {
		$post_id   = get_the_ID();
		$raw       = '';
		$currency  = $this->get_settings( 'currency_symbol' );
		if ( empty( $currency ) && $currency !== '0' ) {
			$currency = '$';
		}
		$show_plus = 'yes' === $this->get_settings( 'show_plus_prefix' );

		if ( $post_id ) {
			$donation_val = get_post_meta( $post_id, '_awe_donation_amount', true );
			if ( '' !== $donation_val && false !== $donation_val ) {
				$raw = $donation_val;
			} else {
				$donor_val = get_post_meta( $post_id, '_awe_donor_amount', true );
				if ( ! empty( $donor_val ) ) {
					$raw = $donor_val;
				}
			}

			// Fallback: extract amount from post title like "Donation of $150.00 from John"
			if ( ( '' === $raw || 0 === $raw ) ) {
				$title = get_the_title( $post_id );
				if ( preg_match( '/\$\s*([0-9,]+(?:\.[0-9]{2})?)/', $title, $m ) ) {
					$raw = str_replace( ',', '', $m[1] );
				}
			}
		}

		// Editor preview fallback
		if ( ( '' === $raw || 0 === $raw ) && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$raw = 300;
		}

		if ( is_numeric( $raw ) ) {
			$amount_num = floatval( $raw );
			$has_cents  = ( fmod( $amount_num, 1 ) !== 0.0 );
			$formatted  = number_format( $amount_num, $has_cents ? 2 : 0 );
			$output     = ( $show_plus ? '+' : '' ) . $currency . $formatted;
		} else {
			$output = (string) $raw;
			if ( ! empty( $output ) && strpos( $output, '$' ) === false && is_numeric( preg_replace( '/[^0-9.]/', '', $output ) ) ) {
				$output = ( $show_plus ? '+' : '' ) . $currency . $output;
			}
		}

		if ( empty( $output ) ) {
			$output = ( $show_plus ? '+' : '' ) . $currency . '0';
		}

		echo esc_html( $output );
	}
}
