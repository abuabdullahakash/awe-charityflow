<?php
/**
 * Elementor Dynamic Tag: Donor Tier Name
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Donor_Tier extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-donor-tier';
	}

	public function get_title() {
		return esc_html__( 'Donor Recognition Tier', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-donor-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	public function render() {
		$post_id = get_the_ID();
		$tier    = $post_id ? get_post_meta( $post_id, '_awe_donor_tier', true ) : '';
		if ( empty( $tier ) && $post_id ) {
			$amount = (float) get_post_meta( $post_id, '_awe_donation_amount', true );
			if ( $amount >= 1000 ) {
				$tier = 'Gold';
			} elseif ( $amount >= 500 ) {
				$tier = 'Silver';
			} else {
				$tier = 'Bronze';
			}
		}
		if ( empty( $tier ) ) {
			$tier = 'Supporter';
		}
		echo esc_html( ucfirst( $tier ) . ( stripos( $tier, 'donor' ) === false ? ' Donor' : '' ) );
	}
}
