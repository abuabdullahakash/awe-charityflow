<?php
/**
 * Uninstall cleanup for AWE CharityFlow Master.
 *
 * Removes plugin configuration options, transients, and scheduled cron hooks
 * while preserving historical campaign, donation, and compliance document posts
 * for 501(c)(3) financial audit integrity.
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// 1. Delete all plugin options and transients stored in wp_options.
if ( $wpdb ) {
	$opt_like       = $wpdb->esc_like( 'awe_cf_' ) . '%';
	$trans_like     = $wpdb->esc_like( '_transient_awe_cf_' ) . '%';
	$trans_to_like  = $wpdb->esc_like( '_transient_timeout_awe_cf_' ) . '%';

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$opt_like,
			$trans_like,
			$trans_to_like
		)
	);
}

// 2. Unschedule all AWE CharityFlow async cron hooks cleanly.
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
	} elseif ( function_exists( 'wp_clear_scheduled_hook' ) ) {
		wp_clear_scheduled_hook( $hook );
	}
}
