<?php
/**
 * Admin Settings & Menu Hub for AWE CharityFlow
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Admin_Settings' ) ) {
class AWE_CF_Admin_Settings {

	/**
	 * Initialize
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );

		// Custom Columns & Actions for Donation Transactions (Submissions Ledger)
		add_filter( 'manage_awe_donation_posts_columns', array( __CLASS__, 'donation_table_columns' ) );
		add_action( 'manage_awe_donation_posts_custom_column', array( __CLASS__, 'donation_table_column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'donation_row_actions' ), 10, 2 );

		// Custom Columns & Actions for Volunteer Campaigns (All Campaigns)
		add_filter( 'manage_awe_campaign_posts_columns', array( __CLASS__, 'campaign_table_columns' ) );
		add_action( 'manage_awe_campaign_posts_custom_column', array( __CLASS__, 'campaign_table_column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'campaign_row_actions' ), 10, 2 );
		add_action( 'wp_ajax_awe_approve_campaign', array( __CLASS__, 'handle_ajax_approve_campaign' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_direct_approve_action' ) );

		// Clean Read-Only Submission Details Screen & Modal Popup
		add_action( 'add_meta_boxes_awe_donation', array( __CLASS__, 'register_donation_meta_box' ) );
		add_action( 'admin_head', array( __CLASS__, 'donation_admin_styles' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_admin_receipt_modal' ) );

		// Manual / Offline Donation & Synchronized Ledger Handlers
		add_action( 'admin_post_awe_record_manual_donation', array( __CLASS__, 'handle_manual_donation_submission' ) );
		add_action( 'wp_trash_post', array( __CLASS__, 'handle_donation_trash' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'handle_donation_untrash' ) );
	}

	/**
	 * Register Top-Level Admin Menu & Clean Organized Submenus
	 */
	public static function register_admin_menu() {
		// 1. Top Level Menu: Points directly to Executive Analytics Dashboard
		add_menu_page(
			__( 'CharityFlow Dashboard', 'awe-charityflow' ),
			__( 'CharityFlow', 'awe-charityflow' ),
			'manage_options',
			'awe-charityflow',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-heart',
			25
		);

		// 2. Primary Submenu: 📊 Executive Dashboard (First item)
		add_submenu_page(
			'awe-charityflow',
			__( 'CharityFlow Analytics Dashboard', 'awe-charityflow' ),
			__( '📊 Dashboard', 'awe-charityflow' ),
			'manage_options',
			'awe-charityflow',
			array( __CLASS__, 'render_dashboard_page' )
		);

		// 3. Volunteer Campaigns (List)
		add_submenu_page(
			'awe-charityflow',
			__( 'Volunteer Campaigns', 'awe-charityflow' ),
			__( '❤️ All Campaigns', 'awe-charityflow' ),
			'manage_options',
			'edit.php?post_type=awe_campaign'
		);

		// 4. Add New Campaign
		add_submenu_page(
			'awe-charityflow',
			__( 'Add New Campaign', 'awe-charityflow' ),
			__( '➕ Add Campaign', 'awe-charityflow' ),
			'manage_options',
			'post-new.php?post_type=awe_campaign'
		);


		// 5. Live Donation Audit Ledger / Receipts Log
		add_submenu_page(
			'awe-charityflow',
			__( 'Donation Ledger & Receipts', 'awe-charityflow' ),
			__( '📜 All Transactions', 'awe-charityflow' ),
			'manage_options',
			'edit.php?post_type=awe_donation'
		);

		// 5b. Record Offline / Manual Donation Submenu
		add_submenu_page(
			'awe-charityflow',
			__( 'Record Offline Donation', 'awe-charityflow' ),
			__( '➕ Add Donation', 'awe-charityflow' ),
			'manage_options',
			'awe-add-donation',
			array( __CLASS__, 'render_add_donation_page' )
		);

		// 6. PDF Legal & Compliance Documents
		add_submenu_page(
			'awe-charityflow',
			__( 'PDF Legal Documents', 'awe-charityflow' ),
			__( '📄 PDF Documents', 'awe-charityflow' ),
			'manage_options',
			'edit.php?post_type=awe_document'
		);

		// 7. Settings Hub (General, Gateways, SMTP, Dynamic Tags)
		add_submenu_page(
			'awe-charityflow',
			__( 'CharityFlow Settings Hub', 'awe-charityflow' ),
			__( '⚙️ Settings Hub', 'awe-charityflow' ),
			'manage_options',
			'awe-charityflow-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Encrypt a sensitive credential at rest using AES-256-CBC with WordPress auth salt.
	 *
	 * @param string $plaintext
	 * @return string
	 */
	public static function encrypt_secret( $plaintext ) {
		$plaintext = is_string( $plaintext ) ? trim( $plaintext ) : '';
		if ( '' === $plaintext ) {
			return '';
		}
		if ( 0 === strpos( $plaintext, 'v2::' ) ) {
			return $plaintext;
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return $plaintext;
		}
		$salt_key = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : AUTH_KEY;
		$key      = hash( 'sha256', (string) $salt_key, true );
		$iv       = openssl_random_pseudo_bytes( 16 );
		$cipher   = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $cipher ) {
			return '';
		}
		return 'v2::' . base64_encode( $iv . $cipher );
	}

	/**
	 * Decrypt a stored secret (supports v2:: AES-256-CBC and legacy plaintext fallback).
	 *
	 * @param string $stored
	 * @return string
	 */
	public static function decrypt_secret( $stored ) {
		$stored = is_string( $stored ) ? trim( $stored ) : '';
		if ( '' === $stored ) {
			return '';
		}
		if ( 0 !== strpos( $stored, 'v2::' ) ) {
			return $stored;
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $stored, 4 ), true );
		if ( false === $raw || strlen( $raw ) <= 16 ) {
			return '';
		}
		$iv       = substr( $raw, 0, 16 );
		$cipher   = substr( $raw, 16 );
		$salt_key = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : AUTH_KEY;
		$key      = hash( 'sha256', (string) $salt_key, true );
		$plain    = openssl_decrypt( $cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		return ( false !== $plain ) ? trim( $plain ) : '';
	}

	/**
	 * Retrieve and decrypt a stored secret option cleanly.
	 *
	 * @param string $option_name
	 * @return string
	 */
	public static function get_secret( $option_name ) {
		return self::decrypt_secret( get_option( $option_name, '' ) );
	}

	/**
	 * Sanitize & encrypt secret option without overwriting saved secret when field is submitted blank.
	 *
	 * @param mixed  $value
	 * @param string $option_name
	 * @return string
	 */
	public static function sanitize_secret_option( $value, $option_name ) {
		$trimmed = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $trimmed ) {
			$existing = get_option( $option_name, '' );
			return is_string( $existing ) ? $existing : '';
		}
		return self::encrypt_secret( $trimmed );
	}

	/**
	 * Register Settings with Sanitization
	 */
	public static function register_settings() {
		// General Tab
		register_setting( 'awe_cf_settings_general', 'awe_cf_tax_id', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_general', 'awe_cf_currency_symbol', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_general', 'awe_cf_notification_email', array( 'sanitize_callback' => 'sanitize_email' ) );
		register_setting( 'awe_cf_settings_general', 'awe_cf_auto_approve_campaigns', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_general', 'awe_cf_checkout_page_id', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'awe_cf_settings_general', 'awe_cf_turnstile_site_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_general', 'awe_cf_turnstile_secret_key', array(
			'sanitize_callback' => static function( $value ) {
				return self::sanitize_secret_option( $value, 'awe_cf_turnstile_secret_key' );
			},
		) );

		// Gateways Tab (Stripe & PayPal)
		register_setting( 'awe_cf_settings_gateways', 'awe_cf_payment_mode', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_gateways', 'awe_cf_stripe_publishable_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_gateways', 'awe_cf_stripe_secret_key', array(
			'sanitize_callback' => static function( $value ) {
				return self::sanitize_secret_option( $value, 'awe_cf_stripe_secret_key' );
			},
		) );
		register_setting( 'awe_cf_settings_gateways', 'awe_cf_paypal_client_id', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_gateways', 'awe_cf_paypal_client_secret', array(
			'sanitize_callback' => static function( $value ) {
				return self::sanitize_secret_option( $value, 'awe_cf_paypal_client_secret' );
			},
		) );
		register_setting( 'awe_cf_settings_gateways', 'awe_cf_paypal_mode', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		// SMTP Tab
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_enable_smtp', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_provider', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_host', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_port', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_encryption', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_username', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_password', array(
			'sanitize_callback' => static function( $value ) {
				return self::sanitize_secret_option( $value, 'awe_cf_smtp_password' );
			},
		) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_from_email', array( 'sanitize_callback' => 'sanitize_email' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_smtp_from_name', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_smtp', 'awe_cf_notification_email', array( 'sanitize_callback' => 'sanitize_email' ) );

		// Volunteer Form & Trip Settings Tab
		register_setting( 'awe_cf_settings_form', 'awe_cf_volunteer_trips', array(
			'sanitize_callback' => array( __CLASS__, 'sanitize_trips_setting' ),
		) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_enable_trip_dropdown', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_button_text', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_auto_approve_campaigns', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_label_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_placeholder_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_border_radius', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_btn_bg', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_btn_hover_bg', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_btn_text_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_focus_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_form', 'awe_cf_vol_form_max_width', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		// General Donation Form Tab
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_title', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_preset_amounts', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_default_amount', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_button_text', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_enable_destination', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_btn_bg', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_btn_hover_bg', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_btn_text_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'awe_cf_settings_donate_form', 'awe_cf_donate_border_radius', array( 'sanitize_callback' => 'absint' ) );
	}

	/**
	 * Render Executive Dashboard Page View
	 */
	public static function render_dashboard_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require_once AWE_CF_PLUGIN_DIR . 'admin/views/dashboard-view.php';
	}

	/**
	 * Render Settings Page View
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
		require_once AWE_CF_PLUGIN_DIR . 'admin/views/settings-view.php';
	}

	/**
	 * Helper: Build Structured Receipt Data Array
	 */
	public static function get_receipt_data( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array();
		}

		$receipt_no = get_post_meta( $post_id, '_awe_receipt_no', true );
		if ( empty( $receipt_no ) ) {
			$receipt_no = 'CF-' . $post_id;
		}
		$donor_name = get_post_meta( $post_id, '_awe_donor_name', true );
		if ( empty( $donor_name ) ) {
			$title = get_the_title( $post_id );
			if ( preg_match( '/from\s+(.+)$/i', $title, $m ) ) {
				$donor_name = trim( $m[1] );
			} else {
				$donor_name = $title;
			}
		}
		$donor_email = get_post_meta( $post_id, '_awe_donor_email', true );
		$raw_amount  = get_post_meta( $post_id, '_awe_donation_amount', true );
		if ( '' === $raw_amount || false === $raw_amount ) {
			$title = get_the_title( $post_id );
			if ( preg_match( '/\$\s*([0-9,]+(?:\.[0-9]{2})?)/', $title, $m ) ) {
				$raw_amount = str_replace( ',', '', $m[1] );
			}
		}
		$amount         = floatval( $raw_amount );
		$campaign_id    = absint( get_post_meta( $post_id, '_awe_campaign_id', true ) );
		$campaign_title = ( $campaign_id && get_post( $campaign_id ) ) ? get_the_title( $campaign_id ) : __( 'General Charity Fund', 'awe-charityflow' );
		$campaign_url   = ( $campaign_id && get_post( $campaign_id ) ) ? get_permalink( $campaign_id ) : '';
		$gateway        = get_post_meta( $post_id, '_awe_gateway', true );
		if ( empty( $gateway ) ) {
			$gateway = 'Stripe / Card';
		}
		$txn_id     = get_post_meta( $post_id, '_awe_gateway_transaction_id', true );
		$mode       = get_post_meta( $post_id, '_awe_payment_mode', true );
		if ( empty( $mode ) ) {
			$mode = 'live';
		}
		$status     = get_post_meta( $post_id, '_awe_payment_status', true );
		if ( empty( $status ) ) {
			$status = 'completed';
		}
		$donor_note = get_post_meta( $post_id, '_awe_donor_note', true );
		$tax_id     = get_option( 'awe_cf_tax_id', '' );

		return array(
			'id'             => $post_id,
			'receipt_no'     => $receipt_no,
			'donor_name'     => $donor_name,
			'donor_email'    => $donor_email,
			'amount'         => number_format( $amount, 2 ),
			'campaign_title' => $campaign_title,
			'campaign_url'   => $campaign_url,
			'gateway'        => ucfirst( $gateway ),
			'txn_id'         => $txn_id ? $txn_id : 'N/A',
			'mode'           => strtoupper( $mode ),
			'status'         => strtoupper( $status ),
			'donor_note'     => $donor_note ? $donor_note : '',
			'date'           => get_the_date( 'F j, Y \a\t g:i a', $post_id ),
			'tax_id'         => $tax_id,
		);
	}

	/**
	 * Columns for Donation Transactions List Table
	 */
	public static function donation_table_columns( $columns ) {
		return array(
			'cb'          => '<input type="checkbox" />',
			'receipt_no'  => __( 'Receipt #', 'awe-charityflow' ),
			'donor_name'  => __( 'Donor Name', 'awe-charityflow' ),
			'amount'      => __( 'Amount ($)', 'awe-charityflow' ),
			'campaign'    => __( 'Campaign', 'awe-charityflow' ),
			'donor_email' => __( 'Email', 'awe-charityflow' ),
			'status'      => __( 'Payment Status', 'awe-charityflow' ),
			'date'        => __( 'Date', 'awe-charityflow' ),
		);
	}

	/**
	 * Column Values for Donation Transactions List Table
	 */
	public static function donation_table_column_content( $column, $post_id ) {
		$data = self::get_receipt_data( $post_id );
		$json = esc_attr( wp_json_encode( $data ) );

		switch ( $column ) {
			case 'receipt_no':
				echo '<a href="#" class="awe-open-receipt-modal" data-receipt="' . $json . '"><code style="font-weight:700; background:#e0f2fe; padding:3px 7px; border-radius:4px; color:#0369a1; font-size:12.5px; cursor:pointer;">' . esc_html( $data['receipt_no'] ) . '</code></a>';
				break;

			case 'donor_name':
				echo '<a href="#" class="awe-open-receipt-modal" data-receipt="' . $json . '"><strong style="font-size:13.5px; color:#0f172a; cursor:pointer;">' . esc_html( $data['donor_name'] ) . '</strong></a>';
				break;

			case 'amount':
				echo '<span style="font-weight:800; color:#16a34a; font-size:14px;">$' . esc_html( $data['amount'] ) . '</span>';
				break;

			case 'campaign':
				if ( ! empty( $data['campaign_url'] ) ) {
					echo '<a href="' . esc_url( $data['campaign_url'] ) . '" target="_blank" style="color:#2563eb; font-weight:600;">' . esc_html( $data['campaign_title'] ) . ' ↗</a>';
				} else {
					echo '<span style="color:#64748b; font-style:italic;">' . esc_html( $data['campaign_title'] ) . '</span>';
				}
				break;

			case 'donor_email':
				if ( ! empty( $data['donor_email'] ) ) {
					echo '<a href="mailto:' . esc_attr( $data['donor_email'] ) . '" style="color:#475569;">' . esc_html( $data['donor_email'] ) . '</a>';
				} else {
					echo '<span style="color:#94a3b8;">—</span>';
				}
				break;

			case 'status':
				echo '<span style="background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:3px 9px; border-radius:12px; font-weight:700; font-size:11px; text-transform:uppercase; letter-spacing:0.5px;">✓ ' . esc_html( $data['status'] ) . '</span>';
				break;
		}
	}

	/**
	 * Row actions for Donation Transactions (Quick Popup Modal Trigger)
	 */
	public static function donation_row_actions( $actions, $post ) {
		if ( 'awe_donation' === $post->post_type ) {
			$data = self::get_receipt_data( $post->ID );
			$json = esc_attr( wp_json_encode( $data ) );

			unset( $actions['edit'] );
			unset( $actions['inline hide-if-no-js'] );

			$view_action = array(
				'view_popup' => '<a href="#" class="awe-open-receipt-modal" data-receipt="' . $json . '" style="font-weight:700; color:#2563eb;">👁️ ' . esc_html__( 'View Details (Popup)', 'awe-charityflow' ) . '</a>',
			);
			$actions = array_merge( $view_action, $actions );
		}
		return $actions;
	}

	/**
	 * Admin styles & Modal styles for awe_donation
	 */
	public static function donation_admin_styles() {
		$screen = get_current_screen();
		if ( ! $screen || 'awe_donation' !== $screen->post_type ) {
			return;
		}
		if ( 'edit-awe_donation' === $screen->id ) {
			?>
			<script>
				jQuery(document).ready(function($) {
					var $title = $('.wrap h1.wp-heading-inline');
					if ($title.length && !$('#awe-add-donation-btn').length) {
						$title.after(' <a id="awe-add-donation-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=awe-add-donation' ) ); ?>" class="page-title-action" style="display:inline-block !important; background:#2563eb; color:#ffffff; border-color:#1d4ed8; font-weight:600; vertical-align:middle; margin-left:8px;">➕ <?php esc_html_e( 'Add Offline Donation', 'awe-charityflow' ); ?></a>');
					}
				});
			</script>
			<?php
		}
		?>
		<style>
			/* Hide Add New buttons for awe_donation */
			.page-title-action, .add-new-h2, a[href*="post-new.php?post_type=awe_donation"] {
				display: none !important;
			}
			/* Hide default publishing boxes on edit screen */
			.post-type-awe_donation #post-body-content,
			.post-type-awe_donation #submitdiv,
			.post-type-awe_donation #minor-publishing,
			.post-type-awe_donation #major-publishing-actions input[type="submit"] {
				display: none !important;
			}
			.post-type-awe_donation #poststuff #post-body.columns-2 {
				margin-right: 0 !important;
			}
			.post-type-awe_donation #postbox-container-1 {
				display: none !important;
			}
			.post-type-awe_donation #postbox-container-2 {
				width: 100% !important;
			}
			.awe-submission-card {
				background: #ffffff;
				border: 1px solid #cbd5e1;
				border-radius: 12px;
				padding: 24px 28px;
				box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04);
				max-width: 850px;
			}

			/* Popup Modal Styles */
			.awe-modal-overlay {
				position: fixed;
				top: 0;
				left: 0;
				width: 100vw;
				height: 100vh;
				background: rgba(15, 23, 42, 0.7);
				backdrop-filter: blur(4px);
				z-index: 999999;
				display: flex;
				align-items: center;
				justify-content: center;
				padding: 20px;
				box-sizing: border-box;
			}
			.awe-modal-dialog {
				background: #ffffff;
				border-radius: 14px;
				width: 100%;
				max-width: 680px;
				max-height: 92vh;
				overflow-y: auto;
				box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
				position: relative;
				padding: 28px 32px;
				box-sizing: border-box;
			}
			.awe-modal-close-btn {
				position: absolute;
				top: 18px;
				right: 22px;
				font-size: 26px;
				font-weight: 700;
				color: #64748b;
				cursor: pointer;
				background: none;
				border: none;
				line-height: 1;
				padding: 4px 8px;
				border-radius: 6px;
			}
			.awe-modal-close-btn:hover {
				color: #0f172a;
				background: #f1f5f9;
			}

			/* Print & PDF Stylesheet */
			@media print {
				body * {
					visibility: hidden !important;
				}
				#aweModalPrintableArea, #aweModalPrintableArea * {
					visibility: visible !important;
				}
				#aweModalPrintableArea {
					position: absolute !important;
					left: 0 !important;
					top: 0 !important;
					width: 100% !important;
					padding: 20px !important;
					background: #ffffff !important;
				}
				#aweAdminReceiptModal {
					position: absolute !important;
					left: 0 !important;
					top: 0 !important;
					width: 100% !important;
					background: #ffffff !important;
					display: block !important;
					padding: 0 !important;
					margin: 0 !important;
				}
				.awe-modal-dialog {
					border: none !important;
					box-shadow: none !important;
					width: 100% !important;
					max-width: 100% !important;
					padding: 0 !important;
					margin: 0 !important;
				}
				.awe-modal-close-btn, .awe-modal-footer-actions {
					display: none !important;
				}
			}
		</style>
		<?php
	}

	/**
	 * Render Popup Modal in Admin Footer
	 */
	public static function render_admin_receipt_modal() {
		$screen = get_current_screen();
		if ( ! $screen || 'awe_donation' !== $screen->post_type ) {
			return;
		}
		?>
		<div id="aweAdminReceiptModal" class="awe-modal-overlay" style="display:none;" onclick="if(event.target === this) aweCloseReceiptModal();">
			<div class="awe-modal-dialog">
				<button type="button" class="awe-modal-close-btn" onclick="aweCloseReceiptModal();" title="Close">&times;</button>
				<div id="aweModalPrintableArea">
					<!-- Injected dynamically via JS -->
				</div>
				<div class="awe-modal-footer-actions" style="margin-top:24px; padding-top:16px; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
					<button type="button" onclick="window.print();" class="button button-primary button-large" style="background:#16a34a; border-color:#15803d; font-weight:700; height:auto; padding:6px 18px;">
						🖨️ / 📥 <?php esc_html_e( 'Print & Download PDF Receipt', 'awe-charityflow' ); ?>
					</button>
					<button type="button" onclick="aweCloseReceiptModal();" class="button button-secondary button-large" style="height:auto; padding:6px 16px;">
						✕ <?php esc_html_e( 'Close', 'awe-charityflow' ); ?>
					</button>
				</div>
			</div>
		</div>

		<script>
		function aweEscapeHtml(str) {
			if (!str) return '';
			return String(str)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;')
				.replace(/'/g, '&#039;');
		}

		function aweOpenReceiptModal(data) {
			var area = document.getElementById('aweModalPrintableArea');
			if (!area) return;

			var noteHtml = data.donor_note ? '<em style="color:#334155;">"' + aweEscapeHtml(data.donor_note) + '"</em>' : '<span style="color:#94a3b8;">(No note left by donor)</span>';
			var campaignHtml = data.campaign_url ? '<a href="' + encodeURI(data.campaign_url) + '" target="_blank" style="color:#1d4ed8; font-weight:600; text-decoration:underline;">' + aweEscapeHtml(data.campaign_title) + ' ↗</a>' : '<span style="color:#64748b; font-style:italic;">' + aweEscapeHtml(data.campaign_title) + '</span>';
			var emailHtml = data.donor_email ? '<a href="mailto:' + encodeURIComponent(data.donor_email) + '" style="color:#2563eb; font-weight:500;">' + aweEscapeHtml(data.donor_email) + '</a>' : '<span style="color:#94a3b8;">(Not provided)</span>';

			area.innerHTML = 
				'<div style="border-bottom:2px solid #e2e8f0; padding-bottom:14px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">' +
					'<div>' +
						'<span style="background:#e0f2fe; color:#0369a1; padding:3px 10px; border-radius:5px; font-weight:700; font-size:11px; text-transform:uppercase; letter-spacing:0.5px;">' +
							'🧾 Verified Submission Receipt' +
						'</span>' +
						'<h2 style="margin:8px 0 0 0; font-size:1.55rem; color:#0f172a;">Receipt #' + aweEscapeHtml(data.receipt_no) + '</h2>' +
					'</div>' +
					'<div style="text-align:right;">' +
						'<span style="background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:5px 12px; border-radius:16px; font-weight:700; font-size:12px; text-transform:uppercase;">' +
							'✓ ' + aweEscapeHtml(data.status) +
						'</span>' +
						'<div style="color:#64748b; font-size:11px; margin-top:4px;">Mode: <strong>' + aweEscapeHtml(data.mode) + '</strong></div>' +
					'</div>' +
				'</div>' +
				'<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:18px 22px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">' +
					'<div>' +
						'<span style="color:#64748b; font-size:12px; font-weight:700; text-transform:uppercase;">Contribution Amount</span>' +
						'<div style="font-size:2.1rem; font-weight:800; color:#16a34a; margin-top:2px;">$' + aweEscapeHtml(data.amount) + '</div>' +
					'</div>' +
					'<div style="text-align:right;">' +
						'<span style="color:#64748b; font-size:12px; font-weight:700; text-transform:uppercase;">Payment Gateway</span>' +
						'<div style="font-size:1.1rem; font-weight:700; color:#1e293b; margin-top:3px;">💳 ' + aweEscapeHtml(data.gateway) + '</div>' +
					'</div>' +
				'</div>' +
				'<table class="widefat striped" style="border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; font-size:13px;">' +
					'<tbody>' +
						'<tr><td style="width:34%; font-weight:700; color:#475569; padding:10px 14px;">👤 Donor Name:</td><td style="font-weight:700; color:#0f172a; padding:10px 14px;">' + aweEscapeHtml(data.donor_name) + '</td></tr>' +
						'<tr><td style="font-weight:700; color:#475569; padding:10px 14px;">✉️ Donor Email:</td><td style="padding:10px 14px;">' + emailHtml + '</td></tr>' +
						'<tr><td style="font-weight:700; color:#475569; padding:10px 14px;">🎯 Campaign:</td><td style="padding:10px 14px;">' + campaignHtml + '</td></tr>' +
						'<tr><td style="font-weight:700; color:#475569; padding:10px 14px;">🆔 Transaction ID:</td><td style="padding:10px 14px;"><code style="background:#f1f5f9; padding:3px 7px; border-radius:4px; font-size:12px; color:#0f172a;">' + aweEscapeHtml(data.txn_id) + '</code></td></tr>' +
						'<tr><td style="font-weight:700; color:#475569; padding:10px 14px;">📅 Timestamp:</td><td style="padding:10px 14px; color:#334155;">' + aweEscapeHtml(data.date) + '</td></tr>' +
						'<tr><td style="font-weight:700; color:#475569; padding:10px 14px;">💬 Donor Message:</td><td style="padding:10px 14px;">' + noteHtml + '</td></tr>' +
						'<tr><td style="font-weight:700; color:#475569; padding:10px 14px;">🏛️ 501(c)(3) Status:</td><td style="padding:10px 14px; color:#059669; font-weight:600;">✓ Tax-Deductible (TAX ID: ' + aweEscapeHtml(data.tax_id) + ')</td></tr>' +
					'</tbody>' +
				'</table>' +
				'<div style="margin-top:16px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:10px 14px; font-size:11.5px; color:#64748b;">' +
					'🔒 <strong>Immutable Financial Audit Record:</strong> Payment transactions cannot be altered to maintain official 501(c)(3) tax compliance.' +
				'</div>';

			document.getElementById('aweAdminReceiptModal').style.display = 'flex';
		}

		function aweCloseReceiptModal() {
			var m = document.getElementById('aweAdminReceiptModal');
			if (m) m.style.display = 'none';
		}

		document.addEventListener('DOMContentLoaded', function() {
			document.body.addEventListener('click', function(e) {
				var btn = e.target.closest('.awe-open-receipt-modal');
				if (btn) {
					e.preventDefault();
					var raw = btn.getAttribute('data-receipt');
					if (raw) {
						try {
							var data = JSON.parse(raw);
							aweOpenReceiptModal(data);
						} catch (err) {
							console.error('Invalid receipt data:', err);
						}
					}
				}
			});

			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') aweCloseReceiptModal();
			});
		});
		</script>
		<?php
	}

	/**
	 * Register dedicated Donation Submission Meta Box
	 */
	public static function register_donation_meta_box() {
		remove_meta_box( 'submitdiv', 'awe_donation', 'side' );
		remove_meta_box( 'slugdiv', 'awe_donation', 'normal' );

		add_meta_box(
			'awe_donation_submission_view',
			__( '🧾 Official Donation Submission & Payment Receipt Details', 'awe-charityflow' ),
			array( __CLASS__, 'render_submission_details_card' ),
			'awe_donation',
			'normal',
			'high'
		);
	}

	/**
	 * Render Professional Read-Only Donation Submission & Receipt Screen
	 */
	public static function render_submission_details_card( $post ) {
		$receipt_no  = get_post_meta( $post->ID, '_awe_receipt_no', true );
		if ( empty( $receipt_no ) ) {
			$receipt_no = 'CF-' . $post->ID;
		}
		$donor_name  = get_post_meta( $post->ID, '_awe_donor_name', true );
		if ( empty( $donor_name ) ) {
			$title = get_the_title( $post->ID );
			if ( preg_match( '/from\s+(.+)$/i', $title, $m ) ) {
				$donor_name = trim( $m[1] );
			} else {
				$donor_name = $title;
			}
		}
		$donor_email = get_post_meta( $post->ID, '_awe_donor_email', true );
		$raw_amount  = get_post_meta( $post->ID, '_awe_donation_amount', true );
		if ( '' === $raw_amount || false === $raw_amount ) {
			$title = get_the_title( $post->ID );
			if ( preg_match( '/\$\s*([0-9,]+(?:\.[0-9]{2})?)/', $title, $m ) ) {
				$raw_amount = str_replace( ',', '', $m[1] );
			}
		}
		$amount      = floatval( $raw_amount );
		$campaign_id = absint( get_post_meta( $post->ID, '_awe_campaign_id', true ) );
		$gateway     = get_post_meta( $post->ID, '_awe_gateway', true );
		if ( empty( $gateway ) ) {
			$gateway = 'Stripe / Card';
		}
		$txn_id      = get_post_meta( $post->ID, '_awe_gateway_transaction_id', true );
		$mode        = get_post_meta( $post->ID, '_awe_payment_mode', true );
		if ( empty( $mode ) ) {
			$mode = 'live';
		}
		$status      = get_post_meta( $post->ID, '_awe_payment_status', true );
		if ( empty( $status ) ) {
			$status = 'completed';
		}
		$donor_note  = get_post_meta( $post->ID, '_awe_donor_note', true );
		$tax_id      = get_option( 'awe_cf_tax_id', '' );
		?>
		<div class="awe-submission-card">
			<!-- Header -->
			<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #e2e8f0; padding-bottom:16px; margin-bottom:22px;">
				<div>
					<span style="background:#e0f2fe; color:#0369a1; padding:4px 12px; border-radius:6px; font-weight:700; font-size:12px; text-transform:uppercase; letter-spacing:0.5px;">
						🧾 Verified Submission Receipt
					</span>
					<h2 style="margin:10px 0 0 0; font-size:1.65rem; color:#0f172a;">
						Receipt #<?php echo esc_html( $receipt_no ); ?>
					</h2>
				</div>
				<div style="text-align:right;">
					<span style="background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:6px 14px; border-radius:20px; font-weight:700; font-size:13px; text-transform:uppercase; letter-spacing:0.5px;">
						✓ <?php echo esc_html( strtoupper( $status ) ); ?>
					</span>
					<div style="color:#64748b; font-size:12px; margin-top:6px;">
						Mode: <strong style="color:#334155;"><?php echo esc_html( strtoupper( $mode ) ); ?></strong>
					</div>
				</div>
			</div>

			<!-- Key Financial Metric -->
			<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:20px 24px; margin-bottom:25px; display:flex; justify-content:space-between; align-items:center;">
				<div>
					<span style="color:#64748b; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">Contribution Amount</span>
					<div style="font-size:2.3rem; font-weight:800; color:#16a34a; margin-top:3px;">
						$<?php echo esc_html( number_format( $amount, 2 ) ); ?>
					</div>
				</div>
				<div style="text-align:right;">
					<span style="color:#64748b; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">Payment Gateway</span>
					<div style="font-size:1.15rem; font-weight:700; color:#1e293b; margin-top:4px;">
						💳 <?php echo esc_html( ucfirst( $gateway ) ); ?>
					</div>
				</div>
			</div>

			<!-- Donor Information Table -->
			<table class="widefat striped" style="border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; margin-bottom:20px;">
				<tbody>
					<tr>
						<td style="width:32%; font-weight:700; color:#475569; padding:12px 16px;">👤 Donor Full Name:</td>
						<td style="font-weight:700; color:#0f172a; font-size:14.5px; padding:12px 16px;"><?php echo esc_html( $donor_name ); ?></td>
					</tr>
					<tr>
						<td style="font-weight:700; color:#475569; padding:12px 16px;">✉️ Donor Email Address:</td>
						<td style="padding:12px 16px;">
							<?php if ( $donor_email ) : ?>
								<a href="mailto:<?php echo esc_attr( $donor_email ); ?>" style="color:#2563eb; font-weight:500; font-size:13.5px;"><?php echo esc_html( $donor_email ); ?></a>
							<?php else : ?>
								<span style="color:#94a3b8;">(Not provided)</span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td style="font-weight:700; color:#475569; padding:12px 16px;">🎯 Allocated Campaign:</td>
						<td style="padding:12px 16px; font-weight:600; color:#1e40af;">
							<?php if ( $campaign_id && get_post( $campaign_id ) ) : ?>
								<a href="<?php echo esc_url( get_permalink( $campaign_id ) ); ?>" target="_blank" style="color:#1d4ed8; text-decoration:underline;">
									<?php echo esc_html( get_the_title( $campaign_id ) ); ?> ↗
								</a>
							<?php else : ?>
								<span style="color:#64748b; font-style:italic;"><?php esc_html_e( 'General Charity Fund', 'awe-charityflow' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td style="font-weight:700; color:#475569; padding:12px 16px;">🆔 Gateway Transaction ID:</td>
						<td style="padding:12px 16px;"><code style="background:#f1f5f9; padding:4px 9px; border-radius:4px; font-size:13px; color:#0f172a; font-weight:600;"><?php echo esc_html( $txn_id ? $txn_id : 'N/A' ); ?></code></td>
					</tr>
					<tr>
						<td style="font-weight:700; color:#475569; padding:12px 16px;">📅 Submission Timestamp:</td>
						<td style="padding:12px 16px; color:#334155; font-size:13.5px;"><?php echo esc_html( get_the_date( 'F j, Y \a\t g:i a', $post->ID ) ); ?></td>
					</tr>
					<tr>
						<td style="font-weight:700; color:#475569; padding:12px 16px;">💬 Encouraging Message:</td>
						<td style="padding:12px 16px; font-style:italic; color:#334155; font-size:13.5px;">
							<?php echo ! empty( $donor_note ) ? '"' . esc_html( $donor_note ) . '"' : '<span style="color:#94a3b8; font-style:normal;">(No encouraging note left by donor)</span>'; ?>
						</td>
					</tr>
					<tr>
						<td style="font-weight:700; color:#475569; padding:12px 16px;">🏛️ 501(c)(3) Tax Status:</td>
						<td style="padding:12px 16px; color:#059669; font-weight:600;">
							✓ Official Tax Deductible Receipt (Federal TAX ID: <?php echo esc_html( $tax_id ); ?>)
						</td>
					</tr>
				</tbody>
			</table>

			<!-- Action Buttons -->
			<div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #e2e8f0; padding-top:18px; margin-top:20px;">
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_donation' ) ); ?>" class="button button-secondary" style="padding:4px 16px; height:auto; line-height:2;">
					← Back to All Transactions
				</a>
				<button type="button" onclick="window.print();" class="button button-primary" style="padding:4px 18px; height:auto; line-height:2;">
					🖨️ Print Tax Receipt
				</button>
			</div>

			<!-- Compliance Notice -->
			<div style="margin-top:18px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:11px 16px; font-size:12px; color:#64748b;">
				🔒 <strong>Immutable Financial Audit Record:</strong> Payment transaction records are strictly read-only to preserve tax deduction integrity and accounting compliance.
			</div>
		</div>
		<?php
	}

	/**
	 * Sanitize Trips Setting Array / JSON
	 */
	public static function sanitize_trips_setting( $trips ) {
		if ( is_string( $trips ) ) {
			$decoded = json_decode( wp_unslash( $trips ), true );
			if ( is_array( $decoded ) ) {
				$trips = $decoded;
			}
		}

		if ( ! is_array( $trips ) ) {
			return array();
		}

		$clean = array();
		foreach ( $trips as $trip ) {
			if ( empty( $trip['title'] ) ) {
				continue;
			}
			$clean[] = array(
				'id'             => ! empty( $trip['id'] ) ? sanitize_key( $trip['id'] ) : sanitize_title( $trip['title'] ),
				'title'          => sanitize_text_field( $trip['title'] ),
				'dates'          => ! empty( $trip['dates'] ) ? sanitize_text_field( $trip['dates'] ) : '',
				'badge'          => ! empty( $trip['badge'] ) ? sanitize_text_field( $trip['badge'] ) : '',
				'default_goal'   => ! empty( $trip['default_goal'] ) ? absint( $trip['default_goal'] ) : 2000,
				'default_banner' => ! empty( $trip['default_banner'] ) ? esc_url_raw( $trip['default_banner'] ) : '',
				'default_about'  => ! empty( $trip['default_about'] ) ? wp_kses_post( $trip['default_about'] ) : '',
				'is_active'      => isset( $trip['is_active'] ) && '0' === (string) $trip['is_active'] ? 0 : 1,
			);
		}
		return $clean;
	}

	/**
	 * Helper: Retrieve all configured trip destinations with default fallbacks
	 */
	public static function get_trip_destinations() {
		$saved_trips = get_option( 'awe_cf_volunteer_trips', null );
		if ( is_array( $saved_trips ) && ! empty( $saved_trips ) ) {
			return $saved_trips;
		}

		return array(
			array(
				'id'             => 'mexico_impact_build',
				'title'          => 'Chiapas, México Impact Build',
				'dates'          => 'Dec 6 - 14, 2025',
				'badge'          => 'San Cristóbal, México',
				'default_goal'   => 2000,
				'default_banner' => 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=1600&q=80',
				'default_about'  => __( "Join our global impact team in San Cristóbal de Las Casas, Chiapas, Mexico! We partner directly with local indigenous families and community leaders to construct safe, earthquake-resilient homes, install eco-stoves, and build clean water purification systems. Every dollar you raise directly funds construction materials, skilled local masonry work, and sustainable community infrastructure.", 'awe-charityflow' ),
				'is_active'      => 1,
			),
			array(
				'id'             => 'peru_impact_build',
				'title'          => 'The Amazon, Perú Impact Build',
				'dates'          => 'April 10 - 17, 2027',
				'badge'          => 'The Amazon, Perú',
				'default_goal'   => 2500,
				'default_banner' => 'https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?auto=format&fit=crop&w=1600&q=80',
				'default_about'  => __( "Travel deep into the Loreto region of the Peruvian Amazon rainforest. Our volunteer expedition works side-by-side with river communities to construct elevated flood-safe family dwellings, solar power micro-grids, and clean water rainwater collection systems. Your fundraising goal provides vital shelter and health protection for rainforest families.", 'awe-charityflow' ),
				'is_active'      => 1,
			),
			array(
				'id'             => 'romania_impact_build',
				'title'          => 'Comanesti, Romania Build',
				'dates'          => 'April 11 - 19, 2026',
				'badge'          => 'Comanesti, Romania',
				'default_goal'   => 1800,
				'default_banner' => 'https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?auto=format&fit=crop&w=1600&q=80',
				'default_about'  => __( "Partner with The Delia Foundation and local community builders in Comanesti, Bacau County, Romania. Our volunteer service project constructs energy-efficient thermal-insulated homes, hygienic indoor bathroom facilities, and community learning centers for underprivileged children and rural families. Your support changes lives forever.", 'awe-charityflow' ),
				'is_active'      => 1,
			),
			array(
				'id'             => 'international_custom_build',
				'title'          => 'International Impact Build / Custom Trip',
				'dates'          => 'Year-Round / Flexible',
				'badge'          => 'Global Impact',
				'default_goal'   => 2000,
				'default_banner' => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=1600&q=80',
				'default_about'  => __( "Our International Volunteer Service Program empowers changemakers to support urgent community housing, disaster rebuilding, and educational facility development across developing communities worldwide. 100% of peer-to-peer donations go toward high-impact sustainable building materials and local community empowerment.", 'awe-charityflow' ),
				'is_active'      => 1,
			),
		);
	}

	/**
	 * Columns for Campaign List Table (All Campaigns)
	 */
	public static function campaign_table_columns( $columns ) {
		return array(
			'cb'         => '<input type="checkbox" />',
			'avatar'     => __( 'Photo', 'awe-charityflow' ),
			'title'      => __( 'Volunteer Campaign', 'awe-charityflow' ),
			'trip'       => __( 'Destination & Badge', 'awe-charityflow' ),
			'goal'       => __( 'Fundraising Progress', 'awe-charityflow' ),
			'email'      => __( 'Volunteer Email', 'awe-charityflow' ),
			'status'     => __( 'Campaign Status', 'awe-charityflow' ),
			'date'       => __( 'Submitted Date', 'awe-charityflow' ),
		);
	}

	/**
	 * Content for Campaign List Table Columns
	 */
	public static function campaign_table_column_content( $column, $post_id ) {
		$name       = get_post_meta( $post_id, '_awe_volunteer_name', true );
		$email      = get_post_meta( $post_id, '_awe_volunteer_email', true );
		$trip       = get_post_meta( $post_id, '_awe_trip_title', true );
		$badge      = get_post_meta( $post_id, '_awe_country_badge', true );
		$goal       = floatval( get_post_meta( $post_id, '_awe_target_goal', true ) );
		$raised     = floatval( get_post_meta( $post_id, '_awe_raised_amount', true ) );
		$avatar_url = get_post_meta( $post_id, '_awe_avatar_url', true );
		$post       = get_post( $post_id );

		if ( empty( $name ) ) {
			$name = get_the_title( $post_id );
		}
		if ( ! $goal ) {
			$goal = 2000;
		}
		$pct = $goal > 0 ? min( 100, round( ( $raised / $goal ) * 100 ) ) : 0;

		switch ( $column ) {
			case 'avatar':
				if ( ! empty( $avatar_url ) ) {
					echo '<img src="' . esc_url( $avatar_url ) . '" alt="" style="width:42px; height:42px; object-fit:cover; border-radius:50%; border:2px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.1);">';
				} else {
					echo '<div style="width:42px; height:42px; border-radius:50%; background:#f1f5f9; display:flex; align-items:center; justify-content:center; font-size:18px; color:#94a3b8;">👤</div>';
				}
				break;

			case 'trip':
				if ( ! empty( $trip ) ) {
					echo '<strong style="color:#1e293b; font-size:13px; display:block;">' . esc_html( $trip ) . '</strong>';
				}
				if ( ! empty( $badge ) ) {
					echo '<span style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:11px; padding:2px 8px; border-radius:10px; font-weight:600; display:inline-block; margin-top:4px;">📍 ' . esc_html( $badge ) . '</span>';
				} else {
					echo '<span style="color:#94a3b8;">—</span>';
				}
				break;

			case 'goal':
				echo '<div style="min-width:140px;">';
				echo '<div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">';
				echo '<strong style="color:#16a34a;">$' . number_format( $raised ) . '</strong>';
				echo '<span style="color:#64748b;">Goal: $' . number_format( $goal ) . '</span>';
				echo '</div>';
				echo '<div style="height:6px; background:#e2e8f0; border-radius:3px; overflow:hidden;">';
				echo '<div style="height:100%; width:' . esc_attr( $pct ) . '%; background:linear-gradient(90deg, #16a34a, #22c55e); border-radius:3px;"></div>';
				echo '</div>';
				echo '<div style="font-size:11px; color:#64748b; margin-top:2px;">' . esc_html( $pct ) . '% funded</div>';
				echo '</div>';
				break;

			case 'email':
				if ( ! empty( $email ) ) {
					echo '<a href="mailto:' . esc_attr( $email ) . '" style="color:#2563eb; font-size:13px;">' . esc_html( $email ) . '</a>';
				} else {
					echo '<span style="color:#94a3b8;">—</span>';
				}
				break;

			case 'status':
				$status = $post->post_status;
				if ( 'publish' === $status ) {
					echo '<span style="background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:4px 10px; border-radius:12px; font-weight:700; font-size:11.5px; display:inline-flex; align-items:center; gap:4px;">✅ ' . esc_html__( 'Live / Active', 'awe-charityflow' ) . '</span>';
				} elseif ( 'pending' === $status ) {
					$approve_url = wp_nonce_url( admin_url( 'edit.php?post_type=awe_campaign&action=awe_approve_campaign&post_id=' . $post_id ), 'awe_approve_' . $post_id );
					echo '<div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">';
					echo '<span style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; padding:3px 9px; border-radius:12px; font-weight:700; font-size:11px;">⏳ ' . esc_html__( 'Pending Approval', 'awe-charityflow' ) . '</span>';
					echo '<a href="' . esc_url( $approve_url ) . '" class="button button-small button-primary awe-quick-approve-btn" data-post-id="' . esc_attr( $post_id ) . '" style="font-size:11px; padding:2px 8px; height:auto; line-height:1.6; background:#16a34a; border-color:#15803d;">🚀 ' . esc_html__( 'Approve & Publish', 'awe-charityflow' ) . '</a>';
					echo '</div>';
				} else {
					echo '<span style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:3px 8px; border-radius:10px; font-size:11px; font-weight:600;">' . esc_html( ucfirst( $status ) ) . '</span>';
				}
				break;
		}
	}

	/**
	 * Row actions for Volunteer Campaigns
	 */
	public static function campaign_row_actions( $actions, $post ) {
		if ( 'awe_campaign' === $post->post_type ) {
			if ( in_array( $post->post_status, array( 'pending', 'draft' ), true ) ) {
				$approve_url = wp_nonce_url( admin_url( 'edit.php?post_type=awe_campaign&action=awe_approve_campaign&post_id=' . $post->ID ), 'awe_approve_' . $post->ID );
				$approve_action = array(
					'quick_approve' => '<a href="' . esc_url( $approve_url ) . '" class="awe-quick-approve-btn" data-post-id="' . esc_attr( $post->ID ) . '" style="color:#16a34a; font-weight:700;">✅ ' . esc_html__( 'Approve & Publish', 'awe-charityflow' ) . '</a>',
				);
				$actions = array_merge( $approve_action, $actions );
			}
		}
		return $actions;
	}

	/**
	 * Direct Fallback GET Action for approving campaigns
	 */
	public static function handle_direct_approve_action() {
		if ( ! isset( $_GET['action'] ) || 'awe_approve_campaign' !== $_GET['action'] ) {
			return;
		}
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		if ( ! $post_id || ! check_admin_referer( 'awe_approve_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission to approve this campaign.', 'awe-charityflow' ) );
		}

		wp_update_post( array(
			'ID'          => $post_id,
			'post_status' => 'publish',
		) );

		wp_safe_redirect( admin_url( 'edit.php?post_type=awe_campaign&approved=1' ) );
		exit;
	}

	/**
	 * AJAX Handler: Quick Approve & Publish Campaign
	 */
	public static function handle_ajax_approve_campaign() {
		check_ajax_referer( 'awe_cf_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'publish_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'awe-charityflow' ) ), 403 );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || 'awe_campaign' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid campaign ID or insufficient permissions.', 'awe-charityflow' ) ), 403 );
		}

		$updated = wp_update_post( array(
			'ID'          => $post_id,
			'post_status' => 'publish',
		) );

		if ( is_wp_error( $updated ) ) {
			wp_send_json_error( array( 'message' => $updated->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message' => __( 'Campaign published & approved successfully!', 'awe-charityflow' ),
			'post_id' => $post_id,
		) );
	}

	/**
	 * Render Add Manual / Offline Donation Admin Page View
	 */
	public static function render_add_donation_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'awe-charityflow' ) );
		}

		require_once AWE_CF_PLUGIN_DIR . 'admin/views/add-donation-view.php';
	}

	/**
	 * Handle Manual / Offline Donation Form Submission
	 */
	public static function handle_manual_donation_submission() {
		if ( ! isset( $_POST['awe_submit_manual_donation'] ) ) {
			return;
		}

		// Security Nonce Verification
		check_admin_referer( 'awe_cf_add_manual_donation', 'awe_manual_donation_nonce' );

		// Capability Authorization Check
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'awe-charityflow' ), 403 );
		}

		// Sanitize Inputs
		$donor_name     = isset( $_POST['donor_name'] ) ? sanitize_text_field( wp_unslash( $_POST['donor_name'] ) ) : '';
		$donor_email    = isset( $_POST['donor_email'] ) ? sanitize_email( wp_unslash( $_POST['donor_email'] ) ) : '';
		$amount         = isset( $_POST['donation_amount'] ) ? floatval( $_POST['donation_amount'] ) : 0.0;
		$campaign_id    = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		$donor_note     = isset( $_POST['donor_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['donor_note'] ) ) : '';
		$payment_method = 'Manual Donation';
		$raw_date       = ! empty( $_POST['donation_date'] ) ? sanitize_text_field( wp_unslash( $_POST['donation_date'] ) ) : '';
		$donation_date  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw_date ) ? $raw_date : current_time( 'Y-m-d' );

		if ( empty( $donor_name ) || $amount <= 0 ) {
			wp_die( esc_html__( 'Error: Donor name and a valid donation amount greater than 0 are required.', 'awe-charityflow' ) );
		}

		// Determine Donor Tier: Gold ($1000+), Silver ($500-$999), Bronze ($0-$499)
		if ( $amount >= 1000 ) {
			$tier = 'Gold';
		} elseif ( $amount >= 500 ) {
			$tier = 'Silver';
		} else {
			$tier = 'Bronze';
		}

		// Generate Unique Receipt Number
		$receipt_no = 'CF-' . strtoupper( wp_generate_password( 8, false, false ) );

		// 1. Insert Transaction Post
		$post_title = sprintf( 'Offline Donation of $%1$s from %2$s', number_format( $amount, 2 ), $donor_name );
		$log_id     = wp_insert_post( array(
			'post_title'  => $post_title,
			'post_type'   => 'awe_donation',
			'post_status' => 'publish',
			'post_date'   => $donation_date . ' ' . current_time( 'H:i:s' ),
		) );

		if ( is_wp_error( $log_id ) || ! $log_id ) {
			wp_die( esc_html__( 'Could not record offline transaction. Please try again.', 'awe-charityflow' ) );
		}

		// 2. Set Meta Data on Donation Post
		$meta = array(
			'_awe_donation_amount'        => $amount,
			'_awe_donor_name'             => $donor_name,
			'_awe_donor_email'            => $donor_email,
			'_awe_donor_note'             => $donor_note,
			'_awe_donor_tier'             => $tier,
			'_awe_gateway'                => $payment_method,
			'_awe_gateway_transaction_id' => 'MANUAL-' . time(),
			'_awe_receipt_no'             => $receipt_no,
			'_awe_campaign_id'            => $campaign_id,
			'_awe_payment_mode'           => 'offline_manual',
			'_awe_payment_status'         => 'completed',
		);

		foreach ( $meta as $k => $v ) {
			update_post_meta( $log_id, $k, $v );
		}

		// 3. If Assigned to a Campaign: Synchronize Raised Funds & Supporters Wall
		if ( $campaign_id > 0 && 'awe_campaign' === get_post_type( $campaign_id ) ) {
			// Update Raised Amount
			$current_raised = (float) get_post_meta( $campaign_id, '_awe_raised_amount', true );
			$new_raised     = $current_raised + $amount;
			update_post_meta( $campaign_id, '_awe_raised_amount', $new_raised );

			// Update Donors Data (Recent Supporters List)
			$donors = get_post_meta( $campaign_id, '_awe_donors_data', true );
			if ( ! is_array( $donors ) ) {
				$donors = array();
			}

			$existing_count = get_post_meta( $campaign_id, '_awe_donors_count', true );
			if ( '' !== $existing_count && false !== $existing_count ) {
				$new_count = absint( $existing_count ) + 1;
			} else {
				$new_count = count( $donors ) + 1;
			}

			array_unshift( $donors, array(
				'name'    => $donor_name,
				'amount'  => $amount,
				'date'    => date_i18n( get_option( 'date_format', 'F j, Y' ), strtotime( $donation_date ) ),
				'message' => $donor_note,
			) );

			$trimmed_donors = array_slice( $donors, 0, 100 );
			update_post_meta( $campaign_id, '_awe_donors_data', $trimmed_donors );
			update_post_meta( $campaign_id, '_awe_donors_count', $new_count );
			wp_cache_delete( 'awe_cf_donors_' . $campaign_id, 'awe_charityflow' );
			delete_transient( 'awe_cf_donors_cnt_' . $campaign_id );
		}

		// 5. Redirect back to Add Donation screen with success confirmation
		wp_safe_redirect( add_query_arg( array(
			'page'           => 'awe-add-donation',
			'donation_added' => '1',
			'amount'         => number_format( $amount, 2 ),
			'donor'          => rawurlencode( $donor_name ),
		), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Handle Trashing of a Donation: Deduct from Campaign if Assigned
	 */
	public static function handle_donation_trash( $post_id ) {
		if ( 'awe_donation' !== get_post_type( $post_id ) ) {
			return;
		}

		$campaign_id = absint( get_post_meta( $post_id, '_awe_campaign_id', true ) );
		$amount      = floatval( get_post_meta( $post_id, '_awe_donation_amount', true ) );
		$donor_name  = get_post_meta( $post_id, '_awe_donor_name', true );

		if ( $campaign_id > 0 && $amount > 0 && 'awe_campaign' === get_post_type( $campaign_id ) ) {
			$current_raised = (float) get_post_meta( $campaign_id, '_awe_raised_amount', true );
			$new_raised     = max( 0, $current_raised - $amount );
			update_post_meta( $campaign_id, '_awe_raised_amount', $new_raised );

			// Remove from supporters array
			$donors = get_post_meta( $campaign_id, '_awe_donors_data', true );
			if ( is_array( $donors ) ) {
				foreach ( $donors as $k => $d ) {
					if ( isset( $d['name'], $d['amount'] ) && $d['name'] === $donor_name && floatval( $d['amount'] ) === $amount ) {
						unset( $donors[ $k ] );
						break;
					}
				}
				update_post_meta( $campaign_id, '_awe_donors_data', array_values( $donors ) );
			}

			// Decrement supporters count
			$count = absint( get_post_meta( $campaign_id, '_awe_donors_count', true ) );
			if ( $count > 0 ) {
				update_post_meta( $campaign_id, '_awe_donors_count', $count - 1 );
			}
			wp_cache_delete( 'awe_cf_donors_' . $campaign_id, 'awe_charityflow' );
			delete_transient( 'awe_cf_donors_cnt_' . $campaign_id );
		}
	}

	/**
	 * Handle Untrashing / Restoring a Donation: Re-add to Campaign
	 */
	public static function handle_donation_untrash( $post_id ) {
		if ( 'awe_donation' !== get_post_type( $post_id ) ) {
			return;
		}

		$campaign_id = absint( get_post_meta( $post_id, '_awe_campaign_id', true ) );
		$amount      = floatval( get_post_meta( $post_id, '_awe_donation_amount', true ) );
		$donor_name  = get_post_meta( $post_id, '_awe_donor_name', true );
		$donor_note  = get_post_meta( $post_id, '_awe_donor_note', true );

		if ( $campaign_id > 0 && $amount > 0 && 'awe_campaign' === get_post_type( $campaign_id ) ) {
			$current_raised = (float) get_post_meta( $campaign_id, '_awe_raised_amount', true );
			$new_raised     = $current_raised + $amount;
			update_post_meta( $campaign_id, '_awe_raised_amount', $new_raised );

			$donors = get_post_meta( $campaign_id, '_awe_donors_data', true );
			if ( ! is_array( $donors ) ) {
				$donors = array();
			}

			array_unshift( $donors, array(
				'name'    => $donor_name,
				'amount'  => $amount,
				'date'    => get_the_date( get_option( 'date_format', 'F j, Y' ), $post_id ),
				'message' => $donor_note,
			) );

			$trimmed_donors = array_slice( $donors, 0, 100 );
			update_post_meta( $campaign_id, '_awe_donors_data', $trimmed_donors );

			$count = absint( get_post_meta( $campaign_id, '_awe_donors_count', true ) );
			update_post_meta( $campaign_id, '_awe_donors_count', $count + 1 );
			wp_cache_delete( 'awe_cf_donors_' . $campaign_id, 'awe_charityflow' );
			delete_transient( 'awe_cf_donors_cnt_' . $campaign_id );
		}
	}
}
}


