<?php
/**
 * Custom Post Types & Taxonomies for AWE CharityFlow
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Post_Types' ) ) {
class AWE_CF_Post_Types {

	/**
	 * Initialize
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ), 5 );
		add_action( 'init', array( __CLASS__, 'register_taxonomies' ), 5 );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'disable_gutenberg_for_cpt' ), 10, 2 );
		// MED-02 FIX: awe_donation is public=>true for Elementor Loop Grid compatibility,
		// but we must block direct single-post URL access to prevent anyone from enumerating
		// sensitive donation financial records by guessing post IDs.
		add_action( 'template_redirect', array( __CLASS__, 'block_donation_single_access' ) );
	}

	/**
	 * Block Direct Single-Post Access to Donation Records
	 *
	 * The awe_donation CPT is set public=>true for Elementor Loop Grid support,
	 * but individual donation posts must not be directly accessible via URL.
	 * Returns a 404 for any attempt to view a single awe_donation post.
	 */
	public static function block_donation_single_access() {
		if ( is_singular( 'awe_donation' ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * Disable Gutenberg Block Editor for CharityFlow CPTs
	 * Opens the clean classic meta fields interface
	 */
	public static function disable_gutenberg_for_cpt( $use_block_editor, $post_type ) {
		if ( in_array( $post_type, array( 'awe_campaign', 'awe_document' ), true ) ) {
			return false;
		}
		return $use_block_editor;
	}

	/**
	 * Register Custom Post Types
	 */
	public static function register_post_types() {

		// 1. Volunteer Peer-to-Peer Campaigns CPT
		$campaign_labels = array(
			'name'               => _x( 'Volunteer Campaigns', 'post type general name', 'awe-charityflow' ),
			'singular_name'      => _x( 'Campaign', 'post type singular name', 'awe-charityflow' ),
			'menu_name'          => _x( 'Campaigns', 'admin menu', 'awe-charityflow' ),
			'name_admin_bar'     => _x( 'Campaign', 'add new on admin bar', 'awe-charityflow' ),
			'add_new'            => _x( 'Add New Campaign', 'campaign', 'awe-charityflow' ),
			'add_new_item'       => __( 'Add New Volunteer Campaign', 'awe-charityflow' ),
			'new_item'           => __( 'New Campaign', 'awe-charityflow' ),
			'edit_item'          => __( 'Edit Campaign', 'awe-charityflow' ),
			'view_item'          => __( 'View Campaign', 'awe-charityflow' ),
			'all_items'          => __( 'All Volunteer Campaigns', 'awe-charityflow' ),
			'search_items'       => __( 'Search Campaigns', 'awe-charityflow' ),
			'not_found'          => __( 'No campaigns found.', 'awe-charityflow' ),
			'not_found_in_trash' => __( 'No campaigns found in Trash.', 'awe-charityflow' ),
		);

		$campaign_args = array(
			'labels'             => $campaign_labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => false,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'campaign', 'with_front' => false ),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => null,
			'supports'           => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest'       => false,
		);

		register_post_type( 'awe_campaign', $campaign_args );

		// 2. Compliance & Legal Documents (PDF) CPT
		$doc_labels = array(
			'name'               => _x( 'PDF Documents', 'post type general name', 'awe-charityflow' ),
			'singular_name'      => _x( 'Document', 'post type singular name', 'awe-charityflow' ),
			'menu_name'          => _x( 'Documents', 'admin menu', 'awe-charityflow' ),
			'name_admin_bar'     => _x( 'Document', 'add new on admin bar', 'awe-charityflow' ),
			'add_new'            => _x( 'Add New Document', 'document', 'awe-charityflow' ),
			'add_new_item'       => __( 'Add New PDF Document', 'awe-charityflow' ),
			'new_item'           => __( 'New Document', 'awe-charityflow' ),
			'edit_item'          => __( 'Edit Document', 'awe-charityflow' ),
			'view_item'          => __( 'View Document', 'awe-charityflow' ),
			'all_items'          => __( 'All PDF Documents', 'awe-charityflow' ),
			'search_items'       => __( 'Search Documents', 'awe-charityflow' ),
			'not_found'          => __( 'No documents found.', 'awe-charityflow' ),
			'not_found_in_trash' => __( 'No documents found in Trash.', 'awe-charityflow' ),
		);

		$doc_args = array(
			'labels'             => $doc_labels,
			'public'             => true,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => false,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'document' ),
			'capability_type'    => 'post',
			'has_archive'        => false,
			'hierarchical'       => false,
			'supports'           => array( 'title', 'thumbnail' ),
			'show_in_rest'       => false,
		);

		register_post_type( 'awe_document', $doc_args );


		// 4. Live Donation Submissions / Transaction Ledger (Read-Only)
		$donation_labels = array(
			'name'               => _x( 'Donation Transactions', 'post type general name', 'awe-charityflow' ),
			'singular_name'      => _x( 'Donation Transaction', 'post type singular name', 'awe-charityflow' ),
			'menu_name'          => _x( 'Donations Log', 'admin menu', 'awe-charityflow' ),
			'all_items'          => __( 'All Transactions', 'awe-charityflow' ),
			'edit_item'          => __( 'View Submission Details', 'awe-charityflow' ),
			'view_item'          => __( 'View Submission Details', 'awe-charityflow' ),
			'search_items'       => __( 'Search Transactions', 'awe-charityflow' ),
			'not_found'          => __( 'No donation transactions found.', 'awe-charityflow' ),
			'not_found_in_trash' => __( 'No donation transactions in Trash.', 'awe-charityflow' ),
		);

		$donation_args = array(
			'labels'              => $donation_labels,
			'public'              => true, // Required for Elementor Loop Grid
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'capability_type'     => 'post',
			'capabilities'        => array(
				'create_posts' => 'do_not_allow', // Removes Add Post / Add New button
			),
			'map_meta_cap'        => true,
			'supports'            => false, // Removes standard post title & content editor
			'show_in_rest'        => false,
		);

		register_post_type( 'awe_donation', $donation_args );
	}

	/**
	 * Register Taxonomies
	 */
	public static function register_taxonomies() {

		// Document Category Taxonomy
		register_taxonomy(
			'awe_doc_cat',
			'awe_document',
			array(
				'labels'            => array(
					'name'          => __( 'Document Categories', 'awe-charityflow' ),
					'singular_name' => __( 'Category', 'awe-charityflow' ),
				),
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
			)
		);

	}
}
}
