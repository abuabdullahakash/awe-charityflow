<?php
/**
 * Plugin Name:       AWE CharityFlow Master
 * Plugin URI:        https://www.linkedin.com/in/akash-wpexpert
 * Description:       Enterprise-grade, lightweight Non-Profit & Peer-to-Peer Volunteer Fundraising Engine with Stripe, PayPal, Automated 501(c)(3) Tax Receipts, and Elementor Dynamic Tags.
 * Version:           4.2.0
 * Requires at least: 5.8
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            Abu Abdullah Akash
 * Author URI:        https://www.linkedin.com/in/akash-wpexpert
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       awe-charityflow
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Prevent direct access
}

// Define Plugin Constants
define( 'AWE_CF_VERSION', '4.2.0' );
define( 'AWE_CF_PLUGIN_FILE', __FILE__ );
define( 'AWE_CF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AWE_CF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AWE_CF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoloader / Includes
 */
require_once AWE_CF_PLUGIN_DIR . 'includes/class-post-types.php';
require_once AWE_CF_PLUGIN_DIR . 'includes/class-meta-boxes.php';
require_once AWE_CF_PLUGIN_DIR . 'includes/class-frontend-form.php';
require_once AWE_CF_PLUGIN_DIR . 'includes/class-secure-checkout.php';
require_once AWE_CF_PLUGIN_DIR . 'includes/class-smtp-mailer.php';
require_once AWE_CF_PLUGIN_DIR . 'includes/class-shortcodes.php';
require_once AWE_CF_PLUGIN_DIR . 'admin/class-admin-settings.php';
require_once AWE_CF_PLUGIN_DIR . 'elementor/class-elementor-init.php';

if ( ! class_exists( 'AWE_CharityFlow' ) ) {
/**
 * Main Plugin Orchestrator Class
 */
final class AWE_CharityFlow {

	/**
	 * Single Instance
	 *
	 * @var AWE_CharityFlow
	 */
	private static $instance = null;

	/**
	 * Get Instance
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init_modules();
	}

	/**
	 * Initialize Modules
	 */
	private function init_modules() {
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		
		AWE_CF_Post_Types::init();
		AWE_CF_Meta_Boxes::init();
		AWE_CF_Frontend_Form::init();
		AWE_CF_Secure_Checkout::init();
		AWE_CF_SMTP_Mailer::init();
		AWE_CF_Shortcodes::init();
		if ( is_admin() ) {
			AWE_CF_Admin_Settings::init();
		}
		AWE_CF_Elementor_Init::init();
	}

	/**
	 * Load Textdomain
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'awe-charityflow',
			false,
			dirname( AWE_CF_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Check if frontend assets should be enqueued for the current request
	 *
	 * Adheres to WordPress.org Guidelines Rule 7 & performance best practices
	 * by avoiding unnecessary asset loading on pages that don't need them.
	 *
	 * @return bool
	 */
	public function should_load_frontend_assets() {
		// Elementor editor or preview mode
		if ( class_exists( '\Elementor\Plugin' ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
				return true;
			}
		}

		// Single campaign or document page
		if ( is_singular( array( 'awe_campaign', 'awe_document' ) ) ) {
			return true;
		}

		// Dedicated secure checkout page
		$checkout_page_id = absint( get_option( 'awe_cf_checkout_page_id', 0 ) );
		if ( $checkout_page_id && is_page( $checkout_page_id ) ) {
			return true;
		}

		// Check if current post content has any CharityFlow shortcodes
		global $post;
		if ( $post instanceof WP_Post && ! empty( $post->post_content ) ) {
			$shortcodes = array(
				'awe_secure_checkout',
				'awe_volunteer_form',
			);
			foreach ( $shortcodes as $shortcode ) {
				if ( has_shortcode( $post->post_content, $shortcode ) ) {
					return true;
				}
			}
		}

		return apply_filters( 'awe_cf_load_frontend_assets', false );
	}

	/**
	 * Enqueue Frontend CSS and JavaScript
	 */
	public function enqueue_frontend_assets() {
		if ( ! $this->should_load_frontend_assets() ) {
			return;
		}

		$asset_version = defined( 'WP_DEBUG' ) && WP_DEBUG ? time() : AWE_CF_VERSION;

		wp_enqueue_style(
			'awe-cf-frontend',
			AWE_CF_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			$asset_version
		);

		// Pure Vanilla JS frontend script (zero external dependencies)
		wp_enqueue_script(
			'awe-cf-frontend',
			AWE_CF_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			$asset_version,
			true
		);

		// Lightweight localization
		wp_localize_script(
			'awe-cf-frontend',
			'aweCFData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'awe_cf_frontend_nonce' ),
				'copied'  => __( 'Link copied to clipboard!', 'awe-charityflow' ),
			)
		);
	}

	/**
	 * Enqueue Admin CSS and JavaScript
	 */
	public function enqueue_admin_assets( $hook ) {
		global $post_type;

		$page_param    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$is_awe_screen = (
			! empty( $page_param ) && false !== strpos( $page_param, 'awe-charityflow' ) ||
			false !== strpos( $hook, 'charityflow' ) ||
			// BUG-12 FIX: Removed strpos( $hook, 'awe' ) \u2014 'awe' is too generic and
			// would load plugin assets on other plugins' admin pages with 'awe' in the hook.
			// Reference: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
			in_array( $post_type, array( 'awe_campaign', 'awe_document', 'awe_donation' ), true )
		);

		if ( ! $is_awe_screen ) {
			return;
		}

		$admin_version = defined( 'WP_DEBUG' ) && WP_DEBUG ? time() : AWE_CF_VERSION;

		// Enqueue WordPress Media Uploader & Editor
		wp_enqueue_media();
		// HIGH-03 FIX: wp_enqueue_editor() loads TinyMCE (~500KB JS) and is only needed
		// on the post edit screen for awe_campaign. Guard it to post.php and post-new.php
		// to prevent loading on the settings and dashboard admin screens.
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_editor();
		}

		wp_enqueue_style(
			'awe-cf-admin',
			AWE_CF_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			$admin_version
		);

		wp_enqueue_script(
			'awe-cf-admin',
			AWE_CF_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'jquery-ui-sortable', 'editor', 'quicktags', 'wp-util' ),
			$admin_version,
			true
		);

		wp_localize_script(
			'awe-cf-admin',
			'aweCFAdmin',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'testEmailNonce' => wp_create_nonce( 'awe_cf_admin_test_email' ),
				'adminNonce'     => wp_create_nonce( 'awe_cf_admin_nonce' ),
				'sending'        => __( 'Dispatching test email...', 'awe-charityflow' ),
				'emptyEmail'     => __( 'Please enter a valid recipient email address.', 'awe-charityflow' ),
			)
		);
	}

	/**
	 * Activation Hook
	 */
	public static function activate() {
		// Register post types and create checkout page on first activation.
		AWE_CF_Post_Types::register_post_types();
		AWE_CF_Secure_Checkout::ensure_checkout_page();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation Hook
	 */
	public static function deactivate() {
		// HIGH-05 FIX: Clear all scheduled AWE CharityFlow WP-Cron events on deactivation.
		// Without this, ghost cron jobs remain registered and fire after the plugin is
		// deactivated, causing PHP fatal errors because the plugin classes are no longer loaded.
		$awe_cron_hooks = array(
			'awe_cf_async_send_receipt_email',
			'awe_cf_async_send_admin_campaign_email',
			'awe_cf_async_send_approval_email',
			'awe_cf_async_send_admin_donation_email',
			'awe_cf_async_send_volunteer_donation_email',
		);
		foreach ( $awe_cron_hooks as $hook ) {
			if ( function_exists( 'wp_unschedule_hook' ) ) {
				wp_unschedule_hook( $hook );
			} else {
				wp_clear_scheduled_hook( $hook );
			}
		}
		flush_rewrite_rules();
	}
}
} // End if ! class_exists( 'AWE_CharityFlow' )

// Register Activation/Deactivation Hooks
register_activation_hook( __FILE__, array( 'AWE_CharityFlow', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AWE_CharityFlow', 'deactivate' ) );

// Boot Plugin
if ( ! function_exists( 'awe_charityflow' ) ) {
	function awe_charityflow() {
		return AWE_CharityFlow::get_instance();
	}
}
awe_charityflow();
