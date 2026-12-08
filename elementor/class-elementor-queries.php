<?php
/**
 * Elementor Custom Queries for AWE CharityFlow (Single Source: Donation)
 *
 * All donor loops use the single unified source: Donation (awe_donation).
 * Query IDs control which donors appear in which section:
 * - campaign_supporters: Recent donors for the currently viewed campaign
 * - campaign_gold_donors: Top/Gold donors for the currently viewed campaign
 * - gold_donors: High-tier donors ($1,000+ or Gold tier) for Donors Page
 * - silver_donors: Mid-tier donors ($500 - $999 or Silver tier) for Donors Page
 * - bronze_donors: Supporting donors ($0 - $499 or Bronze tier) for Donors Page
 * - all_donors: All donors across the site
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Elementor_Queries' ) ) {
class AWE_CF_Elementor_Queries {

	/**
	 * Recursion guard flag to prevent re-entrant queries during pre_get_posts
	 *
	 * Reference: Elementor Developers Handbook - Custom Query Filter
	 * "If you perform another query inside your callback, it may trigger pre_get_posts again,
	 * causing an infinite loop. Always protect with a re-entrancy flag."
	 *
	 * @var bool
	 */
	private static $is_running = false;

	/**
	 * Per-context campaign cache
	 *
	 * @var array<int, int>
	 */
	private static $campaign_cache = array();

	/**
	 * Initialize Query Hooks
	 *
	 * Elementor Query Filter Action Hook:
	 * do_action( "elementor/query/{$query_id}", $wp_query, $widget );
	 * Official signature accepts 2 arguments with priority 10.
	 *
	 * References:
	 * - Elementor: https://developers.elementor.com/docs/hooks/custom-query-filter/
	 * - WordPress: https://developer.wordpress.org/reference/functions/add_action/
	 */
	public static function init() {
		// 1. Single Campaign Page: Recent Supporters
		add_action( 'elementor/query/campaign_supporters', array( __CLASS__, 'query_campaign_supporters' ), 10, 2 );
		add_action( 'elementor/query/awe_campaign_supporters', array( __CLASS__, 'query_campaign_supporters' ), 10, 2 );

		// 2. Single Campaign Page: Gold/Top Donors for that campaign
		add_action( 'elementor/query/campaign_gold_donors', array( __CLASS__, 'query_campaign_gold_donors' ), 10, 2 );
		add_action( 'elementor/query/awe_campaign_gold_donors', array( __CLASS__, 'query_campaign_gold_donors' ), 10, 2 );

		// 3. Donors Page: Gold Donors ($1,000+ or gold tier)
		add_action( 'elementor/query/gold_donors', array( __CLASS__, 'query_gold_donors' ), 10, 2 );
		add_action( 'elementor/query/awe_gold_donors', array( __CLASS__, 'query_gold_donors' ), 10, 2 );

		// 4. Donors Page: Silver Donors ($250 - $999 or silver tier)
		add_action( 'elementor/query/silver_donors', array( __CLASS__, 'query_silver_donors' ), 10, 2 );
		add_action( 'elementor/query/awe_silver_donors', array( __CLASS__, 'query_silver_donors' ), 10, 2 );

		// 5. Donors Page: Bronze Donors ($25 - $249 or bronze tier)
		add_action( 'elementor/query/bronze_donors', array( __CLASS__, 'query_bronze_donors' ), 10, 2 );
		add_action( 'elementor/query/awe_bronze_donors', array( __CLASS__, 'query_bronze_donors' ), 10, 2 );

		// 6. Donors Page: All Donors
		add_action( 'elementor/query/all_donors', array( __CLASS__, 'query_all_donors' ), 10, 2 );
		add_action( 'elementor/query/awe_all_donors', array( __CLASS__, 'query_all_donors' ), 10, 2 );
	}

	/**
	 * Resolve current campaign ID safely without triggering recursive WP_Query or pre_get_posts loops
	 *
	 * Official Rules Adhered to:
	 * 1. NEVER call get_posts() or new WP_Query() inside a pre_get_posts / elementor/query hook.
	 * 2. Uses WordPress core get_queried_object_id() and get_the_ID() for zero-overhead in-memory lookups.
	 * 3. Inspects Elementor active document preview settings for seamless Editor Theme Builder support.
	 * 4. Uses direct lightweight $wpdb->get_var() for editor fallbacks (fires 0 hooks, allocates ~0 RAM).
	 *
	 * @return int Campaign ID.
	 */
	public static function get_current_campaign_id() {
		// 1. Check current queried object on live frontend single campaign pages
		$queried_id = get_queried_object_id();
		if ( $queried_id && 'awe_campaign' === get_post_type( $queried_id ) ) {
			return absint( $queried_id );
		}

		// 2. Check current global post ID
		$current_id = get_the_ID();
		if ( $current_id && 'awe_campaign' === get_post_type( $current_id ) ) {
			return absint( $current_id );
		}

		// Check per-context cache for current context
		$context_key = (int) $current_id;
		if ( isset( self::$campaign_cache[ $context_key ] ) ) {
			return self::$campaign_cache[ $context_key ];
		}

		// 3. Check if an explicit preview_id or elementor-preview parameter is passed in the URL
		if ( isset( $_GET['preview_id'] ) ) {
			$p_id = absint( $_GET['preview_id'] );
			if ( $p_id && 'awe_campaign' === get_post_type( $p_id ) ) {
				self::$campaign_cache[ $context_key ] = $p_id;
				return $p_id;
			}
		}

		if ( isset( $_GET['elementor-preview'] ) ) {
			$tpl_id = absint( $_GET['elementor-preview'] );
			if ( $tpl_id ) {
				$page_settings = get_post_meta( $tpl_id, '_elementor_page_settings', true );
				if ( is_array( $page_settings ) && ! empty( $page_settings['preview_id'] ) ) {
					$target_id = absint( $page_settings['preview_id'] );
					if ( 'awe_campaign' === get_post_type( $target_id ) ) {
						self::$campaign_cache[ $context_key ] = $target_id;
						return $target_id;
					}
				}
			}
		}

		// 4. Check Elementor active document settings (Editor Theme Builder Mode)
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
			$document = \Elementor\Plugin::$instance->documents->get_current();
			if ( $document ) {
				$doc_preview_id = absint( $document->get_settings( 'preview_id' ) );
				if ( $doc_preview_id && 'awe_campaign' === get_post_type( $doc_preview_id ) ) {
					self::$campaign_cache[ $context_key ] = $doc_preview_id;
					return $doc_preview_id;
				}
			}
		}

		// 5. Fallback for editor mode: Direct lightweight SQL query (avoids WP_Query & pre_get_posts completely!)
		global $wpdb;
		$db_id = (int) $wpdb->get_var(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'awe_campaign' AND post_status = 'publish' ORDER BY ID DESC LIMIT 1"
		);

		$resolved = ( $db_id > 0 ) ? $db_id : 0;
		self::$campaign_cache[ $context_key ] = $resolved;
		return $resolved;
	}

	/**
	 * Reset resolved campaign cache (used during unit testing or AJAX context changes)
	 */
	public static function reset_campaign_cache() {
		self::$campaign_cache = array();
	}

	/**
	 * Query 1: Single Campaign Recent Supporters Feed (Pure Read-Only Filter)
	 *
	 * Official Elementor Query Filter:
	 * Alters the WP_Query to fetch donations tied specifically to the viewed campaign.
	 *
	 * @param \WP_Query $query  The WP_Query instance.
	 * @param mixed     $widget Optional. Elementor widget instance.
	 */
	public static function query_campaign_supporters( $query, $widget = null ) {
		if ( self::$is_running ) {
			return;
		}
		self::$is_running = true;

		$campaign_id = self::get_current_campaign_id();

		$query->set( 'post_type', 'awe_donation' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'orderby', 'date' );
		$query->set( 'order', 'DESC' );
		$query->set( 'tax_query', array() );
		$query->set( 'update_post_term_cache', false );

		if ( -1 === (int) $query->get( 'posts_per_page' ) || true === $query->get( 'nopaging' ) ) {
			$query->set( 'no_found_rows', true );
		}

		if ( $campaign_id ) {
			$meta_query = $query->get( 'meta_query' );
			if ( ! is_array( $meta_query ) ) {
				$meta_query = array();
			}
			$meta_query[] = array(
				'key'     => '_awe_campaign_id',
				'value'   => $campaign_id,
				'compare' => '=',
			);
			$query->set( 'meta_query', $meta_query );
		} else {
			// If no campaign could be resolved, do not show unrelated donations across the site
			$query->set( 'post__in', array( 0 ) );
		}

		self::$is_running = false;
	}

	/**
	 * Query 2: Single Campaign Gold / Top Donors (Pure Read-Only Filter)
	 *
	 * @param \WP_Query $query  The WP_Query instance.
	 * @param mixed     $widget Optional. Elementor widget instance.
	 */
	public static function query_campaign_gold_donors( $query, $widget = null ) {
		if ( self::$is_running ) {
			return;
		}
		self::$is_running = true;

		$campaign_id = self::get_current_campaign_id();

		$query->set( 'post_type', 'awe_donation' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'orderby', 'meta_value_num' );
		$query->set( 'meta_key', '_awe_donation_amount' );
		$query->set( 'order', 'DESC' );
		$query->set( 'tax_query', array() );
		$query->set( 'update_post_term_cache', false );

		if ( -1 === (int) $query->get( 'posts_per_page' ) || true === $query->get( 'nopaging' ) ) {
			$query->set( 'no_found_rows', true );
		}

		if ( ! $campaign_id ) {
			$query->set( 'post__in', array( 0 ) );
			self::$is_running = false;
			return;
		}

		$query->set( 'meta_query', array(
			'relation' => 'AND',
			array(
				'key'     => '_awe_campaign_id',
				'value'   => $campaign_id,
				'compare' => '=',
			),
			array(
				'relation' => 'OR',
				array(
					'key'     => '_awe_donation_amount',
					'value'   => 250, // Highlight donations $250 and above
					'type'    => 'NUMERIC',
					'compare' => '>=',
				),
				array(
					'key'     => '_awe_donor_tier',
					'value'   => 'Gold',
					'compare' => '=',
				),
			),
		) );

		self::$is_running = false;
	}

	/**
	 * Query 3: Donors Page - Gold Donors ($1,000+ or Gold tier)
	 *
	 * @param \WP_Query $query  The WP_Query instance.
	 * @param mixed     $widget Optional. Elementor widget instance.
	 */
	public static function query_gold_donors( $query, $widget = null ) {
		if ( self::$is_running ) {
			return;
		}
		self::$is_running = true;

		$query->set( 'post_type', 'awe_donation' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'orderby', 'meta_value_num' );
		$query->set( 'meta_key', '_awe_donation_amount' );
		$query->set( 'order', 'DESC' );
		$query->set( 'tax_query', array() );
		$query->set( 'update_post_term_cache', false );

		if ( -1 === (int) $query->get( 'posts_per_page' ) || true === $query->get( 'nopaging' ) ) {
			$query->set( 'no_found_rows', true );
		}

		$query->set( 'meta_query', array(
			'relation' => 'OR',
			array(
				'key'     => '_awe_donation_amount',
				'value'   => 1000,
				'type'    => 'NUMERIC',
				'compare' => '>=',
			),
			array(
				'key'     => '_awe_donor_tier',
				'value'   => 'Gold',
				'compare' => '=',
			),
		) );

		self::$is_running = false;
	}

	/**
	 * Query 4: Donors Page - Silver Donors ($250 - $999.99 or Silver tier)
	 *
	 * @param \WP_Query $query  The WP_Query instance.
	 * @param mixed     $widget Optional. Elementor widget instance.
	 */
	public static function query_silver_donors( $query, $widget = null ) {
		if ( self::$is_running ) {
			return;
		}
		self::$is_running = true;

		$query->set( 'post_type', 'awe_donation' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'orderby', 'meta_value_num' );
		$query->set( 'meta_key', '_awe_donation_amount' );
		$query->set( 'order', 'DESC' );
		$query->set( 'tax_query', array() );
		$query->set( 'update_post_term_cache', false );

		if ( -1 === (int) $query->get( 'posts_per_page' ) || true === $query->get( 'nopaging' ) ) {
			$query->set( 'no_found_rows', true );
		}

		$query->set( 'meta_query', array(
			'relation' => 'OR',
			array(
				'key'     => '_awe_donation_amount',
				'value'   => array( 500, 999.99 ),
				'type'    => 'NUMERIC',
				'compare' => 'BETWEEN',
			),
			array(
				'key'     => '_awe_donor_tier',
				'value'   => 'Silver',
				'compare' => '=',
			),
		) );

		self::$is_running = false;
	}

	/**
	 * Query 5: Donors Page - Bronze Donors ($25 - $249.99 or Bronze tier)
	 *
	 * @param \WP_Query $query  The WP_Query instance.
	 * @param mixed     $widget Optional. Elementor widget instance.
	 */
	public static function query_bronze_donors( $query, $widget = null ) {
		if ( self::$is_running ) {
			return;
		}
		self::$is_running = true;

		$query->set( 'post_type', 'awe_donation' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'orderby', 'meta_value_num' );
		$query->set( 'meta_key', '_awe_donation_amount' );
		$query->set( 'order', 'DESC' );
		$query->set( 'tax_query', array() );
		$query->set( 'update_post_term_cache', false );

		if ( -1 === (int) $query->get( 'posts_per_page' ) || true === $query->get( 'nopaging' ) ) {
			$query->set( 'no_found_rows', true );
		}

		$query->set( 'meta_query', array(
			'relation' => 'OR',
			array(
				'key'     => '_awe_donation_amount',
				'value'   => array( 0, 499.99 ),
				'type'    => 'NUMERIC',
				'compare' => 'BETWEEN',
			),
			array(
				'key'     => '_awe_donor_tier',
				'value'   => 'Bronze',
				'compare' => '=',
			),
		) );

		self::$is_running = false;
	}

	/**
	 * Query 6: Donors Page - All Donors
	 *
	 * @param \WP_Query $query  The WP_Query instance.
	 * @param mixed     $widget Optional. Elementor widget instance.
	 */
	public static function query_all_donors( $query, $widget = null ) {
		if ( self::$is_running ) {
			return;
		}
		self::$is_running = true;

		$query->set( 'post_type', 'awe_donation' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'orderby', 'date' );
		$query->set( 'order', 'DESC' );
		$query->set( 'tax_query', array() );
		$query->set( 'update_post_term_cache', false );

		if ( -1 === (int) $query->get( 'posts_per_page' ) || true === $query->get( 'nopaging' ) ) {
			$query->set( 'no_found_rows', true );
		}

		self::$is_running = false;
	}

}
}

