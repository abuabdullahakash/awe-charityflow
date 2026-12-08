<?php
/**
 * Elementor Dynamic Tag: Donors / Supporters Count
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Donors_Count extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-donors-count';
	}

	public function get_title() {
		return esc_html__( 'Supporters Count', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array(
			\Elementor\Modules\DynamicTags\Module::NUMBER_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
		);
	}

	public function get_value( array $options = array() ) {
		$post_id = get_the_ID() ? get_the_ID() : get_queried_object_id();
		if ( ! $post_id ) {
			return 12;
		}

		// 1. Check explicit post meta (cached by WordPress core object cache)
		$stored_count = get_post_meta( $post_id, '_awe_donors_count', true );
		if ( '' !== $stored_count && false !== $stored_count ) {
			$count = absint( $stored_count );
		} else {
			// 2. Check donors array (legacy storage — read-only, no DB write here)
			$donors_data = get_post_meta( $post_id, '_awe_donors_data', true );
			if ( is_array( $donors_data ) && ! empty( $donors_data ) ) {
				$count = count( $donors_data );
			} else {
				// 3. Transient-cached DB count (avoids repeated table scans on read)
				$transient_key = 'awe_cf_donors_cnt_' . $post_id;
				$cached_count  = get_transient( $transient_key );

				if ( false !== $cached_count ) {
					$count = absint( $cached_count );
				} else {
					// BUG-05 FIX: Use a direct wpdb COUNT query instead of WP_Query.
					// WP_Query with no_found_rows=>false triggers an extra SQL_CALC_FOUND_ROWS
					// which is much heavier than a simple COUNT() JOIN query.
					// Reference: https://developer.wordpress.org/reference/classes/wpdb/prepare/
					global $wpdb;
					$count = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT COUNT(p.ID)
							 FROM {$wpdb->posts} p
							 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
							 WHERE p.post_type = 'awe_donation'
							   AND p.post_status = 'publish'
							   AND pm.meta_key = '_awe_campaign_id'
							   AND pm.meta_value = %d",
							$post_id
						)
					);

					// Cache result for 10 minutes (read-only; count meta is updated on donation events)
					set_transient( $transient_key, $count, 10 * MINUTE_IN_SECONDS );
				}
			}
		}

		if ( 0 === $count && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return 12;
		}

		return $count;
	}

	public function render() {
		echo esc_html( $this->get_value() );
	}
}
