<?php
/**
 * SMTP Mailer & Multi-Provider Integration (Google Workspace, Microsoft 365, Custom)
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_SMTP_Mailer' ) ) {
class AWE_CF_SMTP_Mailer {

	/**
	 * Initialize
	 */
	public static function init() {
		add_action( 'phpmailer_init', array( __CLASS__, 'configure_smtp' ) );

		// Standard WordPress mail filters to synchronize sender headers
		add_filter( 'wp_mail_from', array( __CLASS__, 'get_mail_from' ), 999 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'get_mail_from_name' ), 999 );

		// Hook into application events to schedule asynchronous background delivery
		add_action( 'awe_cf_volunteer_campaign_created', array( __CLASS__, 'schedule_campaign_creation_notification' ), 10, 5 );
		add_action( 'awe_cf_volunteer_campaign_approved', array( __CLASS__, 'schedule_campaign_approval_notification' ), 10, 1 );
		add_action( 'transition_post_status', array( __CLASS__, 'handle_campaign_status_transition' ), 10, 3 );
		add_action( 'awe_cf_donation_completed', array( __CLASS__, 'schedule_donation_receipt_email' ), 10, 8 );
		add_action( 'awe_cf_donation_completed', array( __CLASS__, 'schedule_admin_donation_notification' ), 10, 8 );
		add_action( 'awe_cf_donation_completed', array( __CLASS__, 'schedule_volunteer_donation_notification' ), 10, 8 );

		// Asynchronous background execution workers (WP-Cron)
		add_action( 'awe_cf_async_send_receipt_email', array( __CLASS__, 'send_donation_receipt_email' ), 10, 6 );
		add_action( 'awe_cf_async_send_admin_campaign_email', array( __CLASS__, 'send_campaign_creation_notification' ), 10, 5 );
		add_action( 'awe_cf_async_send_approval_email', array( __CLASS__, 'send_campaign_approval_notification' ), 10, 1 );
		add_action( 'awe_cf_async_send_admin_donation_email', array( __CLASS__, 'send_admin_donation_notification' ), 10, 6 );
		add_action( 'awe_cf_async_send_volunteer_donation_email', array( __CLASS__, 'send_volunteer_donation_notification' ), 10, 5 );

		// AJAX Live Test Email Dispatcher
		add_action( 'wp_ajax_awe_cf_send_test_email', array( __CLASS__, 'ajax_send_test_email' ) );
	}

	/**
	 * Configure PHPMailer if SMTP is enabled
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer The PHPMailer instance passed by reference.
	 */
	public static function configure_smtp( $phpmailer ) {
		$enable_smtp = get_option( 'awe_cf_enable_smtp', 'no' );
		if ( 'yes' !== $enable_smtp ) {
			return;
		}

		$provider   = get_option( 'awe_cf_smtp_provider', 'gmail' );
		$username   = get_option( 'awe_cf_smtp_username', '' );
		$password   = class_exists( 'AWE_CF_Admin_Settings' )
			? AWE_CF_Admin_Settings::get_secret( 'awe_cf_smtp_password' )
			: trim( (string) get_option( 'awe_cf_smtp_password', '' ) );

		// Resolve host, port, encryption based on provider preset if empty/default
		if ( 'gmail' === $provider ) {
			$host       = get_option( 'awe_cf_smtp_host', 'smtp.gmail.com' );
			$port       = get_option( 'awe_cf_smtp_port', 587 );
			$encryption = get_option( 'awe_cf_smtp_encryption', 'tls' );
		} elseif ( 'office365' === $provider ) {
			$host       = get_option( 'awe_cf_smtp_host', 'smtp.office365.com' );
			$port       = get_option( 'awe_cf_smtp_port', 587 );
			$encryption = get_option( 'awe_cf_smtp_encryption', 'tls' );
		} else {
			$host       = get_option( 'awe_cf_smtp_host', '' );
			$port       = get_option( 'awe_cf_smtp_port', 587 );
			$encryption = get_option( 'awe_cf_smtp_encryption', 'tls' );
		}

		$from_email = get_option( 'awe_cf_smtp_from_email', $username );
		$from_name  = get_option( 'awe_cf_smtp_from_name', get_bloginfo( 'name' ) );

		if ( empty( $username ) || empty( $password ) ) {
			return;
		}

		$phpmailer->isSMTP();
		$phpmailer->Host       = sanitize_text_field( $host );
		$phpmailer->SMTPAuth   = true;
		$phpmailer->Port       = absint( $port );
		$phpmailer->Username   = sanitize_text_field( $username );
		$phpmailer->Password   = $password;
		$phpmailer->SMTPSecure = ( 'ssl' === $encryption ) ? 'ssl' : 'tls';
		$phpmailer->From       = sanitize_email( $from_email ? $from_email : $username );
		$phpmailer->FromName   = sanitize_text_field( $from_name ? $from_name : get_bloginfo( 'name' ) );

		// Envelope Sender (MAIL FROM / Return-Path) must match authenticated account to prevent Exchange & Gmail rejections
		$phpmailer->Sender     = $phpmailer->From;

		// Hardened timeout guard (10 seconds) prevents external SMTP hangs from starving PHP worker threads
		$phpmailer->Timeout    = 10;
	}

	/**
	 * Override wp_mail sender email address when SMTP is enabled
	 *
	 * @param string $original_from Default WordPress from address.
	 * @return string
	 */
	public static function get_mail_from( $original_from ) {
		if ( 'yes' !== get_option( 'awe_cf_enable_smtp', 'no' ) ) {
			return $original_from;
		}

		$custom_from = get_option( 'awe_cf_smtp_from_email', '' );
		if ( empty( $custom_from ) ) {
			$custom_from = get_option( 'awe_cf_smtp_username', '' );
		}

		if ( ! empty( $custom_from ) && is_email( $custom_from ) ) {
			return sanitize_email( $custom_from );
		}

		return $original_from;
	}

	/**
	 * Override wp_mail sender name when SMTP is enabled
	 *
	 * @param string $original_name Default WordPress from name.
	 * @return string
	 */
	public static function get_mail_from_name( $original_name ) {
		if ( 'yes' !== get_option( 'awe_cf_enable_smtp', 'no' ) ) {
			return $original_name;
		}

		$custom_name = get_option( 'awe_cf_smtp_from_name', '' );
		if ( ! empty( $custom_name ) ) {
			return sanitize_text_field( $custom_name );
		}

		return $original_name;
	}

	/**
	 * Schedule Asynchronous Admin Campaign Notification
	 */
	public static function schedule_campaign_creation_notification( $post_id, $name, $email, $trip, $goal ) {
		$args = array( absint( $post_id ), sanitize_text_field( $name ), sanitize_email( $email ), sanitize_text_field( $trip ), (float) $goal );
		$scheduled = wp_schedule_single_event( time(), 'awe_cf_async_send_admin_campaign_email', $args );

		// Fallback to immediate send if scheduling fails or is not available (checks both false and WP_Error)
		if ( false === $scheduled || is_wp_error( $scheduled ) ) {
			self::send_campaign_creation_notification( $post_id, $name, $email, $trip, $goal );
		}
	}

	/**
	 * Schedule Asynchronous Donation Receipt Email
	 */
	public static function schedule_donation_receipt_email( $donor_name, $donor_email, $amount, $target_title, $receipt_no, $tax_id ) {
		// CRIT-04 FIX: Idempotency guard. Under simultaneous donations, multiple
		// cron events can stack for the same receipt_no. The transient prevents a
		// duplicate tax receipt being emailed to the donor.
		$idempotency_key = 'awe_cf_rcpt_sent_' . md5( $receipt_no );
		if ( get_transient( $idempotency_key ) ) {
			return;
		}
		set_transient( $idempotency_key, 1, DAY_IN_SECONDS );

		$args = array(
			sanitize_text_field( $donor_name ),
			sanitize_email( $donor_email ),
			(float) $amount,
			sanitize_text_field( $target_title ),
			sanitize_text_field( $receipt_no ),
			sanitize_text_field( $tax_id ),
		);

		$scheduled = wp_schedule_single_event( time(), 'awe_cf_async_send_receipt_email', $args );

		// Fallback to immediate send if scheduling fails or is not available (checks both false and WP_Error)
		if ( false === $scheduled || is_wp_error( $scheduled ) ) {
			self::send_donation_receipt_email( $donor_name, $donor_email, $amount, $target_title, $receipt_no, $tax_id );
		}
	}

	/**
	 * Schedule Asynchronous Admin Donation Alert
	 */
	public static function schedule_admin_donation_notification( $donor_name, $donor_email, $amount, $target_title, $receipt_no, $tax_id ) {
		// CRIT-04 FIX: Idempotency guard prevents duplicate admin alerts for the
		// same receipt_no when cron events stack under high-donation load.
		$idempotency_key = 'awe_cf_adm_notif_' . md5( $receipt_no );
		if ( get_transient( $idempotency_key ) ) {
			return;
		}
		set_transient( $idempotency_key, 1, DAY_IN_SECONDS );

		$args = array(
			sanitize_text_field( $donor_name ),
			sanitize_email( $donor_email ),
			(float) $amount,
			sanitize_text_field( $target_title ),
			sanitize_text_field( $receipt_no ),
			sanitize_text_field( $tax_id ),
		);

		$scheduled = wp_schedule_single_event( time(), 'awe_cf_async_send_admin_donation_email', $args );

		// Fallback to immediate send if scheduling fails
		if ( false === $scheduled || is_wp_error( $scheduled ) ) {
			self::send_admin_donation_notification( $donor_name, $donor_email, $amount, $target_title, $receipt_no, $tax_id );
		}
	}

	/**
	 * Send Campaign Creation Notification to Admin (Worker)
	 */
	public static function send_campaign_creation_notification( $post_id, $name, $email, $trip, $goal ) {
		$admin_email = get_option( 'awe_cf_notification_email', get_option( 'admin_email' ) );
		$subject     = sprintf( __( 'New Volunteer Campaign Created: %s', 'awe-charityflow' ), $name );

		// MED-A FIX: Wrap all user-sourced variables with esc_html() in email bodies.
		// While wp_mail() sends plain text here, esc_html() ensures no hidden control
		// characters or special entities from attacker-controlled meta values leak into
		// the message body or cause unexpected rendering in rich email clients.
		$body  = "Hello Admin,\n\n";
		$body .= "A new volunteer peer-to-peer campaign has been created:\n\n";
		$body .= "Volunteer Name: " . esc_html( $name ) . "\n";
		$body .= "Volunteer Email: " . esc_html( $email ) . "\n";
		$body .= "Trip Destination: " . esc_html( $trip ) . "\n";
		$body .= "Target Goal: $" . number_format( $goal, 2 ) . " USD\n";
		$body .= "Edit / View Campaign: " . admin_url( 'post.php?post=' . $post_id . '&action=edit' ) . "\n\n";
		$body .= "Best regards,\nAWE CharityFlow Engine";

		wp_mail( $admin_email, $subject, $body );
	}

	/**
	 * Send Donation Receipt Email to Donor (Worker)
	 */
	public static function send_donation_receipt_email( $donor_name, $donor_email, $amount, $target_title, $receipt_no, $tax_id ) {
		// BUG-04 FIX: sanitize_text_field() prevents any potential newline/header injection
		$subject = sanitize_text_field( sprintf( __( 'Official 501(c)(3) Tax Receipt - %s', 'awe-charityflow' ), get_bloginfo( 'name' ) ) );

		// MED-A FIX: esc_html() on all user-sourced variables in the body.
		$body  = "Dear " . esc_html( $donor_name ) . ",\n\n";
		$body .= "Thank you for your generous tax-deductible contribution to " . esc_html( get_bloginfo( 'name' ) ) . "!\n\n";
		$body .= "--- DONATION RECEIPT DETAILS ---\n";
		$body .= "Receipt Number: " . esc_html( $receipt_no ) . "\n";
		$body .= "Federal TAX ID: " . esc_html( $tax_id ) . " (501(c)(3) Certified)\n";
		$body .= "Designated Campaign: " . esc_html( $target_title ) . "\n";
		$body .= "Donation Amount: $" . number_format( $amount, 2 ) . " USD\n";
		$body .= "Date: " . date_i18n( get_option( 'date_format' ) ) . "\n\n";
		$body .= "No goods or services were provided in exchange for this contribution. Please retain this email for your tax deduction records.\n\n";
		$body .= "With sincere gratitude,\n" . esc_html( get_bloginfo( 'name' ) );

		wp_mail( $donor_email, $subject, $body );
	}

	/**
	 * Send Donation Alert Email to Admin (Worker)
	 */
	public static function send_admin_donation_notification( $donor_name, $donor_email, $amount, $target_title, $receipt_no, $tax_id ) {
		$admin_email = get_option( 'awe_cf_notification_email', get_option( 'admin_email' ) );
		$subject     = sanitize_text_field( sprintf( __( '🎉 New Donation: $%s received for %s', 'awe-charityflow' ), number_format( $amount, 2 ), $target_title ) );

		// MED-A FIX: esc_html() on all user-sourced meta values in the body.
		$body  = "Hello Admin,\n\n";
		$body .= "A new online donation has been successfully received!\n\n";
		$body .= "--- DONATION SUMMARY ---\n";
		$body .= "Donor Name: " . esc_html( $donor_name ) . "\n";
		$body .= "Donor Email: " . esc_html( $donor_email ) . "\n";
		$body .= "Campaign: " . esc_html( $target_title ) . "\n";
		$body .= "Amount: $" . number_format( $amount, 2 ) . " USD\n";
		$body .= "Receipt Number: " . esc_html( $receipt_no ) . "\n";
		$body .= "Date: " . date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) . "\n\n";
		$body .= "View all donations in your CharityFlow Transaction Ledger:\n";
		$body .= admin_url( 'edit.php?post_type=awe_donation' ) . "\n\n";
		$body .= "Best regards,\nAWE CharityFlow Engine";

		wp_mail( $admin_email, $subject, $body );
	}

	/**
	 * Transition Hook: Handle post status change to publish for awe_campaign
	 */
	public static function handle_campaign_status_transition( $new_status, $old_status, $post ) {
		if ( ! $post || 'awe_campaign' !== $post->post_type ) {
			return;
		}
		if ( 'publish' === $new_status && 'publish' !== $old_status ) {
			self::schedule_campaign_approval_notification( $post->ID );
		}
	}

	/**
	 * Schedule Asynchronous Volunteer Campaign Approval Notification
	 */
	public static function schedule_campaign_approval_notification( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return;
		}
		if ( get_post_meta( $post_id, '_awe_approval_email_sent', true ) ) {
			return;
		}

		$scheduled = wp_schedule_single_event( time(), 'awe_cf_async_send_approval_email', array( $post_id ) );
		if ( false === $scheduled || is_wp_error( $scheduled ) ) {
			self::send_campaign_approval_notification( $post_id );
		}
	}

	/**
	 * Send Volunteer Campaign Approval Email (Worker)
	 */
	public static function send_campaign_approval_notification( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return;
		}
		if ( get_post_meta( $post_id, '_awe_approval_email_sent', true ) ) {
			return;
		}

		$email = get_post_meta( $post_id, '_awe_volunteer_email', true );
		if ( empty( $email ) || ! is_email( $email ) ) {
			return;
		}

		$name  = get_post_meta( $post_id, '_awe_volunteer_name', true );
		$trip  = get_post_meta( $post_id, '_awe_trip_title', true );
		$goal  = get_post_meta( $post_id, '_awe_target_goal', true );
		$url   = get_permalink( $post_id );
		$site  = get_bloginfo( 'name' );

		if ( empty( $name ) ) {
			$name = get_the_title( $post_id );
		}
		if ( empty( $trip ) ) {
			$trip = __( 'Volunteer Impact Build', 'awe-charityflow' );
		}

		$subject = sanitize_text_field( sprintf( __( '🎉 Your Volunteer Campaign is Approved & Live! - %s', 'awe-charityflow' ), $site ) );

		$share_text = sprintf( __( 'Hi! I am raising funds for the %s volunteer trip. Please support my fundraising goal: %s', 'awe-charityflow' ), $trip, $url );
		$wa_url     = 'https://api.whatsapp.com/send?text=' . rawurlencode( $share_text );
		$fb_url     = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url );
		$tw_url     = 'https://twitter.com/intent/tweet?text=' . rawurlencode( sprintf( __( 'I am raising funds for %s! Support my campaign here:', 'awe-charityflow' ), $trip ) ) . '&url=' . rawurlencode( $url );
		$li_url     = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url );

		$body  = "Dear " . esc_html( $name ) . ",\n\n";
		$body .= "Great news! Your volunteer fundraising campaign for \"" . esc_html( $trip ) . "\" has been reviewed and officially APPROVED by our leadership team!\n\n";
		$body .= "Your personal fundraising page is now LIVE and accepting donations:\n";
		$body .= "👉 " . esc_url( $url ) . "\n\n";
		$body .= "--- YOUR CAMPAIGN DETAILS ---\n";
		$body .= "• Designated Trip: " . esc_html( $trip ) . "\n";
		$body .= "• Fundraising Goal: $" . number_format( floatval( $goal ), 2 ) . " USD\n";
		$body .= "• Live Page Link: " . esc_url( $url ) . "\n\n";
		$body .= "--- 1-CLICK SHARE WITH SUPPORTERS & CIRCLES ---\n";
		$body .= "Share on WhatsApp: " . $wa_url . "\n";
		$body .= "Share on Facebook: " . $fb_url . "\n";
		$body .= "Share on X (Twitter): " . $tw_url . "\n";
		$body .= "Share on LinkedIn: " . $li_url . "\n\n";
		$body .= "--- LIVE DONATION TRACKING ---\n";
		$body .= "Visit your campaign page at any time to see who has donated, read encouraging messages from your supporters, and watch your progress bar reach 100%!\n\n";
		$body .= "Thank you for your dedication to creating a lasting global impact.\n\n";
		$body .= "With sincere gratitude,\n" . $site . " Team";

		$sent = wp_mail( $email, $subject, $body );
		if ( $sent ) {
			update_post_meta( $post_id, '_awe_approval_email_sent', time() );
		}
	}

	/**
	 * Schedule Volunteer Donation Notification
	 */
	public static function schedule_volunteer_donation_notification( $donor_name, $donor_email, $amount, $target_title, $receipt_no, $tax_id, $campaign_id = 0, $donor_note = '' ) {
		$campaign_id = absint( $campaign_id );
		if ( ! $campaign_id ) {
			return;
		}

		$vol_email = get_post_meta( $campaign_id, '_awe_volunteer_email', true );
		if ( empty( $vol_email ) || ! is_email( $vol_email ) ) {
			return;
		}

		$args = array(
			absint( $campaign_id ),
			sanitize_text_field( $donor_name ),
			(float) $amount,
			sanitize_text_field( $donor_note ),
			sanitize_text_field( $target_title ),
		);

		$scheduled = wp_schedule_single_event( time(), 'awe_cf_async_send_volunteer_donation_email', $args );
		if ( false === $scheduled || is_wp_error( $scheduled ) ) {
			self::send_volunteer_donation_notification( $campaign_id, $donor_name, $amount, $donor_note, $target_title );
		}
	}

	/**
	 * Send Volunteer Donation Alert Email (Worker)
	 */
	public static function send_volunteer_donation_notification( $campaign_id, $donor_name, $amount, $donor_note, $target_title ) {
		$vol_email = get_post_meta( $campaign_id, '_awe_volunteer_email', true );
		if ( empty( $vol_email ) || ! is_email( $vol_email ) ) {
			return;
		}

		$vol_name = get_post_meta( $campaign_id, '_awe_volunteer_name', true );
		$raised   = floatval( get_post_meta( $campaign_id, '_awe_raised_amount', true ) );
		$goal     = floatval( get_post_meta( $campaign_id, '_awe_target_goal', true ) );
		$url      = get_permalink( $campaign_id );
		$site     = get_bloginfo( 'name' );

		if ( empty( $vol_name ) ) {
			$vol_name = __( 'Volunteer', 'awe-charityflow' );
		}

		$subject = sanitize_text_field( sprintf( __( '🎉 New Donation! %s just supported your campaign (+$%s)', 'awe-charityflow' ), $donor_name, number_format( $amount, 2 ) ) );

		$body  = "Hi " . esc_html( $vol_name ) . ",\n\n";
		$body .= "Exciting news! You just received a new contribution on your volunteer fundraising page!\n\n";
		$body .= "--- DONATION DETAILS ---\n";
		$body .= "• Supporter: " . esc_html( $donor_name ) . "\n";
		$body .= "• Amount: $" . number_format( $amount, 2 ) . " USD\n";
		if ( ! empty( $donor_note ) ) {
			$body .= "• Message from Supporter: \"" . esc_html( $donor_note ) . "\"\n";
		}
		$body .= "• Total Raised So Far: $" . number_format( $raised, 2 ) . " / $" . number_format( $goal, 2 ) . " USD\n\n";
		$body .= "View your live donor wall & supporter list on your campaign page:\n";
		$body .= "👉 " . esc_url( $url ) . "\n\n";
		$body .= "Keep up the amazing work!\n\n";
		$body .= "Best regards,\n" . $site . " Team";

		wp_mail( $vol_email, $subject, $body );
	}

	/**
	 * AJAX Handler for Instant Test Email Dispatch
	 */
	public static function ajax_send_test_email() {
		// Strict CSRF and Capability check
		check_ajax_referer( 'awe_cf_admin_test_email', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized permission.', 'awe-charityflow' ) ) );
		}

		$recipient = isset( $_POST['test_email'] ) ? sanitize_email( wp_unslash( $_POST['test_email'] ) ) : '';
		if ( empty( $recipient ) || ! is_email( $recipient ) ) {
			$current_user = wp_get_current_user();
			$recipient    = $current_user->user_email;
		}

		$subject = sprintf( __( '✅ [AWE CharityFlow] Test Email from %s', 'awe-charityflow' ), get_bloginfo( 'name' ) );
		$body    = "Congratulations!\n\n";
		$body   .= "Your SMTP configuration in AWE CharityFlow is working perfectly.\n\n";
		$body   .= "Mailer Provider: " . esc_html( get_option( 'awe_cf_smtp_provider', 'gmail' ) ) . "\n";
		$body   .= "Host: " . esc_html( get_option( 'awe_cf_smtp_host', 'smtp.gmail.com' ) ) . "\n";
		$body   .= "Port: " . absint( get_option( 'awe_cf_smtp_port', 587 ) ) . "\n";
		$body   .= "Authenticated User: " . esc_html( get_option( 'awe_cf_smtp_username', '' ) ) . "\n";
		$body   .= "Admin Alert Email: " . esc_html( get_option( 'awe_cf_notification_email', get_option( 'admin_email' ) ) ) . "\n";
		$body   .= "Timestamp: " . date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) . "\n\n";
		$body   .= "Best regards,\nAWE CharityFlow Team";

		$mail_error = '';
		$error_callback = function( $wp_error ) use ( &$mail_error ) {
			if ( is_wp_error( $wp_error ) ) {
				$mail_error = $wp_error->get_error_message();
			}
		};

		add_action( 'wp_mail_failed', $error_callback );

		$sent = wp_mail( $recipient, $subject, $body );

		remove_action( 'wp_mail_failed', $error_callback );

		if ( $sent ) {
			wp_send_json_success( array(
				'message'   => sprintf( esc_html__( 'Success! Test email was successfully dispatched to %s. Please check your inbox (or spam folder).', 'awe-charityflow' ), esc_html( $recipient ) ),
				'recipient' => esc_html( $recipient ),
			) );
		} else {
			$error_detail = ! empty( $mail_error ) ? $mail_error : esc_html__( 'Unable to send email. Please verify your SMTP credentials, App Password, and port settings.', 'awe-charityflow' );
			wp_send_json_error( array(
				'message' => $error_detail,
			) );
		}
	}
}
}

