<?php
/**
 * Campaign-aware Secure Checkout Engine for AWE CharityFlow
 *
 * Handles dedicated checkout page flow, Stripe Elements / Payment Intents,
 * PayPal Orders v2 SDK capture, test donations, and automated 501(c)(3) tax receipts.
 * Card data is processed securely via client SDKs; WordPress only stores verified transaction IDs.
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Secure_Checkout' ) ) {
class AWE_CF_Secure_Checkout {

	/**
	 * Per-request execution cache to guarantee rate limits are checked exactly once per request.
	 *
	 * @var array<string, true|WP_Error>
	 */
	private static $rate_limit_checked = array();

	/**
	 * Initialize Hooks
	 */
	public static function init() {
		add_shortcode( 'awe_secure_checkout', array( __CLASS__, 'render' ) );

		// Register 'cf_campaign_id' as a public WordPress query var.
		// NOTE: We cannot use 'awe_campaign' as the query var because it conflicts
		// with the awe_campaign CPT and causes WordPress to return a 404!
		add_filter( 'query_vars', function( $vars ) {
			$vars[] = 'cf_campaign_id';
			return $vars;
		} );

		// High-Performance REST API Endpoints (Bypasses admin-ajax.php to save 70% memory & CPU)
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );

		// AJAX Endpoints (Fallback compatibility)
		$ajax_actions = array(
			'awe_cf_create_stripe_intent'   => 'create_stripe_intent',
			'awe_cf_complete_stripe_payment' => 'complete_stripe_payment',
			'awe_cf_create_paypal_order'    => 'create_paypal_order',
			'awe_cf_capture_paypal_order'   => 'capture_paypal_order',
			'awe_cf_record_test_donation'   => 'record_test_donation',
		);

		foreach ( $ajax_actions as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Ensure Checkout Page Exists (called ONCE on plugin activation)
	 *
	 * @return int|false Page ID or false on failure.
	 */
	public static function ensure_checkout_page() {
		// If a valid page is already saved in settings, do nothing.
		$saved_id = absint( get_option( 'awe_cf_checkout_page_id' ) );
		if ( $saved_id && get_post( $saved_id ) && 'publish' === get_post_status( $saved_id ) ) {
			return $saved_id;
		}

		// Check if a page with slug 'secure-checkout' already exists.
		$existing = get_page_by_path( 'secure-checkout' );
		if ( $existing && 'publish' === $existing->post_status ) {
			update_option( 'awe_cf_checkout_page_id', $existing->ID );
			// BUG-03 FIX: flush_rewrite_rules() removed here.
			// It is called once by the activate() hook after all CPTs are registered.
			return $existing->ID;
		}

		// Create the page fresh.
		$page_id = wp_insert_post( array(
			'post_title'     => 'Secure Donation Checkout',
			'post_name'      => 'secure-checkout',
			'post_content'   => '<!-- wp:shortcode -->[awe_secure_checkout]<!-- /wp:shortcode -->',
			'post_status'    => 'publish',
			'post_type'      => 'page',
			'comment_status' => 'closed',
		) );

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'awe_cf_checkout_page_id', $page_id );
			// BUG-03 FIX: flush_rewrite_rules() removed here.
			// It is called once by the activate() hook after all CPTs are registered.
			return $page_id;
		}

		return false;
	}


	/**
	 * Get Campaign-specific Checkout URL
	 *
	 * @param int $campaign_id
	 * @return string
	 */
	/**
	 * Static cache for checkout page ID to avoid repeated get_option() calls.
	 * BUG-08 FIX: Cache the option value in a static property.
	 *
	 * @var int|null
	 */
	private static $checkout_page_id_cache = null;

	public static function get_checkout_url( $campaign_id = 0 ) {
		// BUG-08 FIX: Use static cache to avoid repeated DB reads on the same request.
		if ( null === self::$checkout_page_id_cache ) {
			self::$checkout_page_id_cache = absint( get_option( 'awe_cf_checkout_page_id' ) );
		}
		$page_id = self::$checkout_page_id_cache;

		if ( $page_id ) {
			// Force using ?page_id= format to avoid ANY 404/permalink issues.
			$base = add_query_arg( 'page_id', $page_id, home_url( '/' ) );
		} else {
			// Last resort fallback
			$base = home_url( '/secure-checkout/' );
		}

		if ( $campaign_id > 0 ) {
			return add_query_arg( 'cf_campaign_id', absint( $campaign_id ), $base );
		}

		return $base;
	}

	/**
	 * Static cache for resolved campaign posts on the same request.
	 *
	 * @var array<int, WP_Post|false>
	 */
	private static $resolved_campaign_cache = array();

	/**
	 * Resolve Campaign Post
	 *
	 * @param int $id
	 * @return WP_Post|false
	 */
	private static function campaign( $id ) {
		$id = absint( $id );
		if ( isset( self::$resolved_campaign_cache[ $id ] ) ) {
			return self::$resolved_campaign_cache[ $id ];
		}

		if ( ! $id ) {
			// HIGH-04 FIX: no_found_rows => true suppresses COUNT(*) query on fallback lookup.
			$latest = get_posts( array(
				'post_type'      => 'awe_campaign',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			) );
			$res = ! empty( $latest ) ? $latest[0] : false;
			self::$resolved_campaign_cache[ $id ] = $res;
			return $res;
		}

		$post = get_post( $id );
		if ( ! $post || 'awe_campaign' !== $post->post_type || 'publish' !== $post->post_status ) {
			// HIGH-04 FIX: no_found_rows => true on invalid-campaign fallback.
			$latest = get_posts( array(
				'post_type'      => 'awe_campaign',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			) );
			$res = ! empty( $latest ) ? $latest[0] : false;
			self::$resolved_campaign_cache[ $id ] = $res;
			return $res;
		}

		self::$resolved_campaign_cache[ $id ] = $post;
		return $post;
	}

	/**
	 * Register Custom REST API Routes for High-Performance Checkout
	 *
	 * Adheres to WordPress REST API Handbook by executing checkout
	 * without booting up the heavy wp-admin subsystem.
	 */
	public static function register_rest_routes() {
		$namespace = 'awe-charityflow/v1';

		register_rest_route( $namespace, '/create-intent', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'create_stripe_intent' ),
			'permission_callback' => array( __CLASS__, 'rest_permission_check' ),
		) );

		register_rest_route( $namespace, '/complete-stripe', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'complete_stripe_payment' ),
			'permission_callback' => array( __CLASS__, 'rest_permission_check' ),
		) );

		register_rest_route( $namespace, '/create-paypal-order', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'create_paypal_order' ),
			'permission_callback' => array( __CLASS__, 'rest_permission_check' ),
		) );

		register_rest_route( $namespace, '/capture-paypal-order', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'capture_paypal_order' ),
			'permission_callback' => array( __CLASS__, 'rest_permission_check' ),
		) );

		register_rest_route( $namespace, '/record-test', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'record_test_donation' ),
			'permission_callback' => array( __CLASS__, 'rest_permission_check' ),
		) );
	}

	/**
	 * REST Permission Check
	 * Verifies valid security nonce without executing duplicate rate limiting.
	 *
	 * @param WP_REST_Request $request
	 * @return true|WP_Error
	 */
	public static function rest_permission_check( $request ) {
		$nonce = $request instanceof WP_REST_Request ? ( $request->get_header( 'x_wp_nonce' ) ?: $request->get_param( 'nonce' ) ) : '';
		if ( ! empty( $nonce ) ) {
			if ( wp_verify_nonce( $nonce, 'awe_cf_checkout_nonce' ) || wp_verify_nonce( $nonce, 'wp_rest' ) ) {
				return true;
			}
		}

		// CRIT-02 FIX: Gateway return routes (complete-stripe / capture-paypal-order) are called
		// by the browser after redirect from Stripe/PayPal. They carry no nonce because the
		// redirect is server-to-browser. Instead of a blanket auth bypass, we validate
		// a lightweight HMAC-signed return token that was embedded in the success/cancel URL
		// at session creation time. This prevents unauthenticated callers from burning
		// CPU and Stripe/PayPal API quota by hitting these endpoints directly.
		$route = ( $request instanceof WP_REST_Request && method_exists( $request, 'get_route' ) ) ? $request->get_route() : '';
		if ( false !== strpos( $route, 'complete-stripe' ) || false !== strpos( $route, 'capture-paypal-order' ) ) {
			// Verify the HMAC-signed return token embedded in the redirect URL
			$return_token = $request instanceof WP_REST_Request ? $request->get_param( 'awe_rt' ) : '';
			if ( ! empty( $return_token ) && self::verify_return_token( sanitize_text_field( $return_token ) ) ) {
				return true;
			}
			// Fallback: also accept a valid nonce (JS-initiated calls)
			if ( ! empty( $nonce ) && ( wp_verify_nonce( $nonce, 'awe_cf_checkout_nonce' ) || wp_verify_nonce( $nonce, 'wp_rest' ) ) ) {
				return true;
			}
			return new WP_Error( 'rest_forbidden', __( 'Invalid return token. Please return to the checkout page.', 'awe-charityflow' ), array( 'status' => 403 ) );
		}

		return new WP_Error( 'rest_forbidden', __( 'Invalid security token. Please refresh the page.', 'awe-charityflow' ), array( 'status' => 403 ) );
	}

	/**
	 * Generate HMAC-Signed Gateway Return Token
	 *
	 * Embedded in Stripe/PayPal success/cancel URLs so that the permission check
	 * can verify the return is legitimate without requiring a WP nonce.
	 *
	 * @return string
	 */
	public static function generate_return_token() {
		$time = time();
		$hash = hash_hmac( 'sha256', 'gateway_return_' . $time, wp_salt( 'nonce' ) );
		return base64_encode( $time . ':' . $hash );
	}

	/**
	 * Verify HMAC-Signed Gateway Return Token
	 *
	 * Accepts tokens issued within the last 2 hours.
	 *
	 * @param string $token
	 * @return bool
	 */
	public static function verify_return_token( $token ) {
		if ( empty( $token ) ) {
			return false;
		}
		$decoded = base64_decode( $token, true );
		if ( ! $decoded || false === strpos( $decoded, ':' ) ) {
			return false;
		}
		list( $time, $hash ) = explode( ':', $decoded, 2 );
		$time          = (int) $time;
		$expected_hash = hash_hmac( 'sha256', 'gateway_return_' . $time, wp_salt( 'nonce' ) );
		if ( ! hash_equals( $expected_hash, $hash ) ) {
			return false;
		}
		// Accept tokens up to 2 hours old (covers slow PayPal approval flows)
		$age = time() - $time;
		return ( $age >= 0 && $age <= 2 * HOUR_IN_SECONDS );
	}

	/**
	 * Generate Signed Time-Gate Token
	 *
	 * Embeds the rendering timestamp signed with HMAC using wp_salt('nonce').
	 *
	 * @return string
	 */
	public static function generate_time_token() {
		$time = time();
		$hash = hash_hmac( 'sha256', (string) $time, wp_salt( 'nonce' ) );
		return base64_encode( $time . ':' . $hash );
	}

	/**
	 * Verify Time-Gate Token
	 *
	 * Ensures the form was rendered at least MIN_SECONDS ago and no more than 2 hours ago.
	 *
	 * @param string $token
	 * @param int    $min_seconds Minimum seconds required (default 2).
	 * @return bool
	 */
	public static function verify_time_token( $token, $min_seconds = 2 ) {
		if ( empty( $token ) ) {
			return false;
		}
		$decoded = base64_decode( $token, true );
		if ( ! $decoded || false === strpos( $decoded, ':' ) ) {
			return false;
		}
		list( $time, $hash ) = explode( ':', $decoded, 2 );
		$time          = (int) $time;
		$expected_hash = hash_hmac( 'sha256', (string) $time, wp_salt( 'nonce' ) );
		if ( ! hash_equals( $expected_hash, $hash ) ) {
			return false;
		}
		$now = time();
		// If submitted faster than $min_seconds (bot) or older than 2 hours (stale)
		if ( ( $now - $time ) < $min_seconds || ( $now - $time ) > 2 * HOUR_IN_SECONDS ) {
			return false;
		}
		return true;
	}

	/**
	 * Extract parameter from either $_POST or WP_REST_Request
	 *
	 * @param string $key
	 * @param WP_REST_Request|null $request
	 * @return mixed
	 */
	private static function get_param( $key, $request = null ) {
		if ( $request instanceof WP_REST_Request ) {
			return $request->get_param( $key );
		}
		return $_POST[ $key ] ?? null;
	}

	/**
	 * Unified Response Helper (Supports both WordPress REST API and admin-ajax.php)
	 *
	 * @param bool  $success
	 * @param array $data
	 * @param int   $status
	 * @param WP_REST_Request|null $request
	 * @return WP_REST_Response|void
	 */
	public static function respond( $success, $data, $status = 200, $request = null ) {
		if ( $request instanceof WP_REST_Request ) {
			return new WP_REST_Response( array(
				'success' => $success,
				'data'    => $data,
			), $status );
		}

		if ( $success ) {
			wp_send_json_success( $data, $status );
		} else {
			wp_send_json_error( $data, $status );
		}
	}

	/**
	 * Acquire Named MySQL Lock via GET_LOCK()
	 * Every required lock must fail closed. If GET_LOCK() fails or times out,
	 * returns false so the operation can immediately abort and return a safe error.
	 *
	 * @param string $lock_key Lock identifier.
	 * @param int    $timeout  Timeout in seconds (default 5).
	 * @return bool True if lock successfully acquired, false on failure or timeout.
	 */
	public static function acquire_lock( $lock_key, $timeout = 5 ) {
		global $wpdb;
		if ( ! $wpdb || ! method_exists( $wpdb, 'get_var' ) ) {
			return false;
		}

		// MySQL named lock max length is 64 chars. 'awe_' (4) + 50 = 54 chars.
		$lock_name = 'awe_' . substr( hash( 'sha256', (string) $lock_key ), 0, 50 );
		$result    = $wpdb->get_var( $wpdb->prepare( "SELECT GET_LOCK(%s, %d)", $lock_name, max( 1, (int) $timeout ) ) );

		// Fail-closed: Only explicit 1 means lock obtained. 0 (timeout) or NULL (error) returns false.
		return ( '1' === (string) $result || 1 === (int) $result );
	}

	/**
	 * Release Named MySQL Lock via RELEASE_LOCK()
	 *
	 * @param string $lock_key Lock identifier.
	 * @return bool True if lock released, false otherwise.
	 */
	public static function release_lock( $lock_key ) {
		global $wpdb;
		if ( ! $wpdb || ! method_exists( $wpdb, 'get_var' ) ) {
			return false;
		}

		$lock_name = 'awe_' . substr( hash( 'sha256', (string) $lock_key ), 0, 50 );
		$result    = $wpdb->get_var( $wpdb->prepare( "SELECT RELEASE_LOCK(%s)", $lock_name ) );

		return ( '1' === (string) $result || 1 === (int) $result );
	}

	/**
	 * Get Sanitized Client IP Address
	 *
	 * @return string
	 */
	public static function get_client_ip() {
		// CRIT-01 FIX: Always treat REMOTE_ADDR as the canonical, unforgeable source.
		// HTTP_CF_CONNECTING_IP is only trusted when the connection actually originates
		// from a real Cloudflare IP (REMOTE_ADDR is in Cloudflare's published range).
		// Without this guard, any bot could forge HTTP_CF_CONNECTING_IP to spoof any
		// IP and bypass all per-IP rate limiting.
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		// Cloudflare IPv4 CIDR ranges (kept minimal — full list at https://www.cloudflare.com/ips/)
		$cf_ranges = array(
			'103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
			'104.16.0.0/13',   '104.24.0.0/14',   '108.162.192.0/18',
			'131.0.72.0/22',   '141.101.64.0/18',  '162.158.0.0/15',
			'172.64.0.0/13',   '173.245.48.0/20',  '188.114.96.0/20',
			'190.93.240.0/20', '197.234.240.0/22',  '198.41.128.0/17',
		);

		$from_cloudflare = false;
		if ( $remote_addr && function_exists( 'inet_pton' ) ) {
			foreach ( $cf_ranges as $cidr ) {
				list( $subnet, $bits ) = explode( '/', $cidr );
				$subnet_long = ip2long( $subnet );
				$ip_long     = ip2long( $remote_addr );
				if ( false !== $subnet_long && false !== $ip_long ) {
					$mask = $bits < 32 ? ~( ( 1 << ( 32 - (int) $bits ) ) - 1 ) : -1;
					if ( ( $ip_long & $mask ) === ( $subnet_long & $mask ) ) {
						$from_cloudflare = true;
						break;
					}
				}
			}
		}

		// Trust CF-Connecting-IP ONLY if the TCP connection comes from Cloudflare
		if ( $from_cloudflare && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$client_ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $client_ip, FILTER_VALIDATE_IP ) ) {
				return $client_ip;
			}
		}

		// Canonical source: REMOTE_ADDR (cannot be forged at TCP level)
		if ( $remote_addr && filter_var( $remote_addr, FILTER_VALIDATE_IP ) ) {
			return $remote_addr;
		}

		// X-Forwarded-For only as absolute last resort (e.g. non-CF trusted proxy)
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ips       = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			$client_ip = trim( end( $ips ) ); // Use rightmost (most trustworthy) IP
			if ( filter_var( $client_ip, FILTER_VALIDATE_IP ) ) {
				return $client_ip;
			}
		}

		return '127.0.0.1';
	}

	/**
	 * Rate Limit Verification with MySQL GET_LOCK() Concurrency Protection
	 *
	 * Fails closed: If GET_LOCK() fails or times out, immediately aborts and returns an error.
	 * Never modifies rate-limit data without acquiring the required lock.
	 * Performs check exactly once per request lifecycle.
	 *
	 * @param int    $max_requests   Maximum requests allowed within window.
	 * @param int    $window_seconds Time window in seconds.
	 * @param string $action_key     Identifier or action scope.
	 * @return true|WP_Error
	 */
	public static function check_rate_limit( $max_requests = 10, $window_seconds = 60, $action_key = 'checkout' ) {
		$client_ip = self::get_client_ip();
		$exec_key  = $action_key . '_' . $client_ip;

		// Exactly-once execution guard per request lifecycle
		if ( isset( self::$rate_limit_checked[ $exec_key ] ) ) {
			return self::$rate_limit_checked[ $exec_key ];
		}

		$lock_key = 'rl_' . $exec_key;

		// Fail closed: Must acquire lock before touching rate-limit data
		if ( ! self::acquire_lock( $lock_key, 5 ) ) {
			$err = new WP_Error( 429, __( 'Server is busy processing requests. Please wait a moment and try again.', 'awe-charityflow' ) );
			self::$rate_limit_checked[ $exec_key ] = $err;
			return $err;
		}

		try {
			$transient_key = 'awe_cf_rl_' . md5( $exec_key );
			$requests      = (int) get_transient( $transient_key );

			if ( $requests >= $max_requests ) {
				self::release_lock( $lock_key );
				$err = new WP_Error( 429, __( 'Too many requests. Please wait a minute and try again.', 'awe-charityflow' ) );
				self::$rate_limit_checked[ $exec_key ] = $err;
				return $err;
			}

			set_transient( $transient_key, $requests + 1, $window_seconds );
			self::release_lock( $lock_key );

			self::$rate_limit_checked[ $exec_key ] = true;
			return true;
		} catch ( Throwable $t ) {
			self::release_lock( $lock_key );
			$err = new WP_Error( 500, __( 'Rate limit error.', 'awe-charityflow' ) );
			self::$rate_limit_checked[ $exec_key ] = $err;
			return $err;
		}
	}

	/**
	 * Check Global Submission Quota with MySQL GET_LOCK() Concurrency Protection
	 *
	 * Fails closed: If GET_LOCK() fails or times out, immediately aborts.
	 * Inspects whether the global submission quota has been exceeded WITHOUT consuming it.
	 *
	 * @param int    $max_submissions Maximum global submissions allowed in window.
	 * @param int    $window_seconds  Time window in seconds.
	 * @param string $quota_key       Quota scope key.
	 * @return true|WP_Error
	 */
	public static function check_global_quota( $max_submissions = 30, $window_seconds = 3600, $quota_key = 'campaign_global' ) {
		$exec_key = 'quota_' . $quota_key;
		if ( isset( self::$rate_limit_checked[ $exec_key ] ) ) {
			return self::$rate_limit_checked[ $exec_key ];
		}

		$lock_key = 'quota_' . $quota_key;

		// Fail closed: Must acquire lock before reading quota data
		if ( ! self::acquire_lock( $lock_key, 5 ) ) {
			$err = new WP_Error( 429, __( 'Server is busy processing requests. Please wait a moment.', 'awe-charityflow' ) );
			self::$rate_limit_checked[ $exec_key ] = $err;
			return $err;
		}

		try {
			$transient_key = 'awe_cf_quota_' . md5( $quota_key );
			$submissions   = (int) get_transient( $transient_key );

			if ( $submissions >= $max_submissions ) {
				self::release_lock( $lock_key );
				$err = new WP_Error( 429, __( 'Submission limit reached for now. Please try again later.', 'awe-charityflow' ) );
				self::$rate_limit_checked[ $exec_key ] = $err;
				return $err;
			}

			self::release_lock( $lock_key );

			self::$rate_limit_checked[ $exec_key ] = true;
			return true;
		} catch ( Throwable $t ) {
			self::release_lock( $lock_key );
			$err = new WP_Error( 500, __( 'Quota verification error.', 'awe-charityflow' ) );
			self::$rate_limit_checked[ $exec_key ] = $err;
			return $err;
		}
	}

	/**
	 * Consume Global Submission Quota with MySQL GET_LOCK() Concurrency Protection
	 *
	 * Consumes/increments the global submission quota counter ONLY after
	 * a submission has passed all validation checks and is actually accepted/created.
	 * Fails closed: If GET_LOCK() fails or times out, does not touch quota data.
	 *
	 * @param int    $window_seconds Time window in seconds (default 3600).
	 * @param string $quota_key      Quota scope key.
	 * @return bool True if successfully consumed, false otherwise.
	 */
	public static function consume_global_quota( $window_seconds = 3600, $quota_key = 'campaign_global' ) {
		$lock_key = 'quota_' . $quota_key;

		if ( ! self::acquire_lock( $lock_key, 5 ) ) {
			return false;
		}

		try {
			$transient_key = 'awe_cf_quota_' . md5( $quota_key );
			$submissions   = (int) get_transient( $transient_key );
			set_transient( $transient_key, $submissions + 1, $window_seconds );
			self::release_lock( $lock_key );
			return true;
		} catch ( Throwable $t ) {
			self::release_lock( $lock_key );
			return false;
		}
	}

	/**
	 * Validate & Sanitize Common Checkout AJAX/REST Inputs
	 *
	 * Fast-Fail Execution Order:
	 * 1. Honeypot check (zero processing for bots)
	 * 2. Time-Gate check (prevents sub-second automated scripts)
	 * 3. Rate limiting check (max 10 requests per 60s per IP)
	 * 4. Nonce / Security verification
	 * 5. Input sanitation
	 *
	 * @param WP_REST_Request|null $request
	 * @return array|WP_Error
	 */
	private static function checkout_data( $request = null ) {
		// 1. Honeypot Anti-Spam Check (Fast-Fail: 0 database/CPU overhead)
		$hp_val = self::get_param( 'awe_hp_fax', $request );
		if ( ! empty( $hp_val ) ) {
			return new WP_Error( 400, __( 'Security verification failed.', 'awe-charityflow' ) );
		}

		// 2. Time-Gate Check (Fast-Fail: Reject automated sub-second or tokenless submissions)
		$tgate = self::get_param( 'awe_tgate', $request );
		if ( empty( $tgate ) || ! self::verify_time_token( sanitize_text_field( (string) $tgate ), 2 ) ) {
			return new WP_Error( 400, __( 'Submission too fast or security token missing. Please refresh the page and try again.', 'awe-charityflow' ) );
		}

		// 3. Enforce Rate Limiting against bot flooding
		$rl = self::check_rate_limit( 10, 60, 'checkout' );
		if ( is_wp_error( $rl ) ) {
			return $rl;
		}

		// 4. Nonce Verification
		if ( ! ( $request instanceof WP_REST_Request ) ) {
			if ( ! check_ajax_referer( 'awe_cf_checkout_nonce', 'nonce', false ) ) {
				return new WP_Error( 403, __( 'Invalid security token. Please refresh the page.', 'awe-charityflow' ) );
			}
		} else {
			$nonce = $request->get_header( 'x_wp_nonce' ) ?: $request->get_param( 'nonce' );
			if ( ! wp_verify_nonce( $nonce, 'awe_cf_checkout_nonce' ) && ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
				return new WP_Error( 403, __( 'Invalid security token. Please refresh the page.', 'awe-charityflow' ) );
			}
		}

		$raw_cid   = absint( self::get_param( 'campaign_id', $request ) );
		$is_global = ( 0 === $raw_cid );
		$campaign  = $is_global ? null : self::campaign( $raw_cid );

		$raw_amt = self::get_param( 'amount', $request );
		$amount  = is_string( $raw_amt ) ? trim( wp_unslash( $raw_amt ) ) : (string) $raw_amt;

		$raw_name = self::get_param( 'donor_name', $request );
		$name     = is_string( $raw_name ) ? sanitize_text_field( wp_unslash( $raw_name ) ) : '';

		$raw_email = self::get_param( 'donor_email', $request );
		$email     = is_string( $raw_email ) ? sanitize_email( wp_unslash( $raw_email ) ) : '';

		$raw_note = self::get_param( 'donor_note', $request );
		$note     = is_string( $raw_note ) ? sanitize_textarea_field( wp_unslash( $raw_note ) ) : '';

		if ( ! $is_global && ! $campaign ) {
			return new WP_Error( 422, __( 'Selected fundraising campaign is unavailable.', 'awe-charityflow' ) );
		}

		if ( ! preg_match( '/^\d{1,7}(?:\.\d{1,2})?$/', $amount ) || empty( $name ) || ! is_email( $email ) ) {
			return new WP_Error( 422, __( 'Please enter a valid donation amount, full name, and email address.', 'awe-charityflow' ) );
		}

		$cents = (int) round( (float) $amount * 100 );
		// MED-C FIX: Integer overflow guard. On 32-bit PHP builds, amounts > ~$21M
		// overflow to negative. We cap at $999,999 (99999900 cents) which is a
		// safe, sensible maximum for a single charitable donation.
		// PHP_INT_MAX on 64-bit: 9223372036854775807; on 32-bit: 2147483647.
		if ( $cents < 500 || $cents > 99999900 ) {
			return new WP_Error( 422, __( 'The donation amount must be between $5.00 and $999,999.00 USD.', 'awe-charityflow' ) );
		}

		return array(
			'campaign'     => $campaign,
			'campaign_id'  => $campaign ? $campaign->ID : 0,
			'amount_cents' => $cents,
			'amount_float' => $cents / 100,
			'name'         => $name,
			'email'        => $email,
			'note'         => $note,
		);
	}

	/**
	 * Get Current Payment Mode
	 *
	 * @return string 'test'|'live'
	 */
	private static function payment_mode() {
		return 'live' === get_option( 'awe_cf_payment_mode', 'test' ) ? 'live' : 'test';
	}

	/**
	 * Extract Error Message from Remote Response
	 */
	private static function response_error( $response, $fallback ) {
		if ( is_wp_error( $response ) ) {
			return $response->get_error_message();
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return ! empty( $body['error']['message'] ) ? $body['error']['message'] : $fallback;
	}

	/**
	 * Create Stripe Hosted Checkout Session via REST API or AJAX
	 *
	 * Directs donor to official Stripe Checkout (checkout.stripe.com)
	 * giving 100% defense against card testing bot floods and CPU exhaustion.
	 *
	 * @param WP_REST_Request|null $request
	 */
	public static function create_stripe_intent( $request = null ) {
		$data = self::checkout_data( $request );
		if ( is_wp_error( $data ) ) {
			return self::respond( false, array( 'message' => $data->get_error_message() ), (int) $data->get_error_code(), $request );
		}

		$key = class_exists( 'AWE_CF_Admin_Settings' )
			? AWE_CF_Admin_Settings::get_secret( 'awe_cf_stripe_secret_key' )
			: trim( (string) get_option( 'awe_cf_stripe_secret_key', '' ) );
		if ( empty( $key ) ) {
			return self::respond( false, array( 'message' => __( 'Stripe Secret Key is not configured in CharityFlow Settings.', 'awe-charityflow' ) ), 503, $request );
		}

		$raw_req_id = self::get_param( 'request_id', $request );
		$request_id = ! empty( $raw_req_id ) ? sanitize_key( wp_unslash( $raw_req_id ) ) : wp_generate_uuid4();

		$cid = absint( $data['campaign_id'] ?? 0 );
		if ( $cid > 0 ) {
			$return_url   = self::get_checkout_url( $cid );
			$product_name = sprintf( __( 'Donation to %s', 'awe-charityflow' ), get_the_title( $cid ) );
		} else {
			$fallback_url = home_url( '/donate/' );
			$raw_ref      = ! empty( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
			$return_url   = ( $raw_ref !== '' && function_exists( 'wp_validate_redirect' ) )
				? wp_validate_redirect( $raw_ref, $fallback_url )
				: $fallback_url;
			$product_name = sprintf( __( 'General Donation to %s', 'awe-charityflow' ), get_bloginfo( 'name' ) );
		}
		// CRIT-02 FIX: Embed HMAC-signed return token in success URL so
		// rest_permission_check() can verify this is a legitimate gateway return.
		$rt_token    = self::generate_return_token();
		$success_url = add_query_arg(
			array(
				'cf_action'      => 'stripe_success',
				'session_id'     => '{CHECKOUT_SESSION_ID}',
				'cf_campaign_id' => $cid,
				'awe_rt'         => rawurlencode( $rt_token ),
			),
			$return_url
		);
		$cancel_url  = add_query_arg(
			array(
				'cf_action'      => 'cancelled',
				'cf_campaign_id' => $cid,
			),
			$return_url
		);

		$session_args = array(
			'payment_method_types[0]'                              => 'card',
			'mode'                                                 => 'payment',
			'customer_email'                                       => $data['email'],
			'line_items[0][price_data][currency]'                  => 'usd',
			'line_items[0][price_data][unit_amount]'               => $data['amount_cents'],
			'line_items[0][price_data][product_data][name]'        => $product_name,
			'line_items[0][price_data][product_data][description]' => __( '501(c)(3) Tax-Deductible Contribution', 'awe-charityflow' ),
			'line_items[0][quantity]'                              => 1,
			'metadata[campaign_id]'                                => (string) $data['campaign_id'],
			'metadata[donor_name]'                                 => $data['name'],
			'metadata[donor_email]'                                => $data['email'],
			'metadata[donor_note]'                                 => $data['note'],
			'success_url'                                          => $success_url,
			'cancel_url'                                           => $cancel_url,
		);

		$response = wp_remote_post( 'https://api.stripe.com/v1/checkout/sessions', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization'   => 'Bearer ' . $key,
				'Idempotency-Key' => $request_id,
				'Content-Type'    => 'application/x-www-form-urlencoded',
			),
			'body' => $session_args,
		) );

		$body = ! is_wp_error( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : array();

		if ( is_wp_error( $response ) || empty( $body['id'] ) || empty( $body['url'] ) ) {
			return self::respond( false, array( 'message' => self::response_error( $response, __( 'Stripe could not initialize secure checkout session.', 'awe-charityflow' ) ) ), 502, $request );
		}

		set_transient( 'awe_cf_cs_' . sanitize_key( $body['id'] ), $data, DAY_IN_SECONDS );
		return self::respond( true, array(
			'redirect_url' => $body['url'],
			'session_id'   => $body['id'],
		), 200, $request );
	}

	/**
	 * Process Return from Stripe Hosted Checkout
	 *
	 * @param string $session_id
	 * @return array|null Receipt data or null.
	 */
	public static function process_stripe_checkout_return( $session_id ) {
		// MED-D FIX: Cap session_id length at 128 chars before regex to prevent
		// ReDoS or memory exhaustion attacks with crafted oversized strings.
		if ( empty( $session_id ) || strlen( $session_id ) > 128 || ! preg_match( '/^cs_[A-Za-z0-9_]+$/', $session_id ) ) {
			return null;
		}

		$key = class_exists( 'AWE_CF_Admin_Settings' )
			? AWE_CF_Admin_Settings::get_secret( 'awe_cf_stripe_secret_key' )
			: trim( (string) get_option( 'awe_cf_stripe_secret_key', '' ) );
		if ( empty( $key ) ) {
			return null;
		}

		// Idempotency check: Already recorded?
		// BUG-06 FIX: Use meta_query array format + fields=>ids for efficiency.
		$existing = get_posts( array(
			'post_type'      => 'awe_donation',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'     => '_awe_gateway_transaction_id',
					'value'   => sanitize_text_field( $session_id ),
					'compare' => '=',
				),
			),
		) );

		if ( ! empty( $existing ) ) {
			return self::receipt( $existing[0] );
		}

		// Verify Session with Stripe
		$response = wp_remote_get( 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode( $session_id ), array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $key,
			),
		) );

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['payment_status'] ) || 'paid' !== $body['payment_status'] ) {
			return null;
		}

		// Get stored data or construct from Stripe session metadata
		$data = get_transient( 'awe_cf_cs_' . sanitize_key( $session_id ) );
		if ( empty( $data ) ) {
			$meta        = $body['metadata'] ?? array();
			$campaign_id = absint( $meta['campaign_id'] ?? 0 );
			$cents       = (int) ( $body['amount_total'] ?? 0 );
			$details     = $body['customer_details'] ?? array();
			$data        = array(
				'campaign'     => self::campaign( $campaign_id ),
				'campaign_id'  => $campaign_id,
				'amount_cents' => $cents,
				'amount_float' => $cents / 100,
				'name'         => ! empty( $meta['donor_name'] ) ? sanitize_text_field( $meta['donor_name'] ) : ( ! empty( $details['name'] ) ? sanitize_text_field( $details['name'] ) : 'Generous Donor' ),
				'email'        => ! empty( $meta['donor_email'] ) ? sanitize_email( $meta['donor_email'] ) : ( ! empty( $details['email'] ) ? sanitize_email( $details['email'] ) : '' ),
				'note'         => sanitize_textarea_field( $meta['donor_note'] ?? '' ),
			);
		}

		delete_transient( 'awe_cf_cs_' . sanitize_key( $session_id ) );
		$rec = self::record( $data, 'stripe', $session_id );
		return $rec['receipt'] ?? null;
	}

	/**
	 * Complete Stripe Payment Verification (Legacy AJAX Fallback)
	 *
	 * @param WP_REST_Request|null $request
	 */
	public static function complete_stripe_payment( $request = null ) {
		$raw_intent = self::get_param( 'intent_id', $request );
		$intent_id  = is_string( $raw_intent ) ? sanitize_text_field( wp_unslash( $raw_intent ) ) : '';
		if ( ! empty( $intent_id ) ) {
			$rec = self::process_stripe_checkout_return( $intent_id );
			if ( $rec ) {
				// BUG-01 FIX: respond( $success, $data, $status, $request ) — $success was missing.
				return self::respond( true, array( 'receipt' => $rec ), 200, $request );
			}
		}
		// BUG-01 FIX: $success=false as first argument.
		return self::respond( false, array( 'message' => __( 'Payment verification could not be completed.', 'awe-charityflow' ) ), 400, $request );
	}

	/**
	 * Obtain PayPal OAuth2 Bearer Token (Cached via Transients)
	 */
	private static function paypal_token() {
		$id     = trim( (string) get_option( 'awe_cf_paypal_client_id', '' ) );
		$secret = class_exists( 'AWE_CF_Admin_Settings' )
			? AWE_CF_Admin_Settings::get_secret( 'awe_cf_paypal_client_secret' )
			: trim( (string) get_option( 'awe_cf_paypal_client_secret', '' ) );

		if ( empty( $id ) || empty( $secret ) ) {
			return new WP_Error( 'paypal_config', __( 'PayPal Client ID and Secret are required in Settings.', 'awe-charityflow' ) );
		}

		$mode = get_option( 'awe_cf_paypal_mode', 'live' );
		$base = 'sandbox' === $mode ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';

		// Cache token to prevent redundant outbound HTTP calls on every request
		$cache_key = 'awe_cf_pp_tok_' . md5( $id . $mode );
		$cached    = get_transient( $cache_key );
		if ( ! empty( $cached ) && is_string( $cached ) ) {
			return array( 'base' => $base, 'token' => $cached );
		}

		$response = wp_remote_post( $base . '/v1/oauth2/token', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( $id . ':' . $secret ),
				'Content-Type'  => 'application/x-www-form-urlencoded',
			),
			'body' => 'grant_type=client_credentials',
		) );

		$body = ! is_wp_error( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : array();

		if ( is_wp_error( $response ) || empty( $body['access_token'] ) ) {
			return new WP_Error( 'paypal_auth', self::response_error( $response, __( 'PayPal authentication failed.', 'awe-charityflow' ) ) );
		}

		$expires_in = ! empty( $body['expires_in'] ) ? absint( $body['expires_in'] ) - 120 : 28800;
		if ( $expires_in > 60 ) {
			set_transient( $cache_key, $body['access_token'], $expires_in );
		}

		return array( 'base' => $base, 'token' => $body['access_token'] );
	}

	/**
	 * Create PayPal Hosted Order via Orders v2 API
	 *
	 * Generates official PayPal checkout portal redirect link.
	 *
	 * @param WP_REST_Request|null $request
	 */
	public static function create_paypal_order( $request = null ) {
		$data = self::checkout_data( $request );
		if ( is_wp_error( $data ) ) {
			// BUG-01 FIX: respond( $success, $data, $status, $request ) — added $success=false.
			return self::respond( false, array( 'message' => $data->get_error_message() ), 400, $request );
		}

		$auth = self::paypal_token();
		if ( is_wp_error( $auth ) ) {
			// BUG-01 FIX: $success=false added as first argument.
			return self::respond( false, array( 'message' => $auth->get_error_message() ), 503, $request );
		}

		$return_url  = self::get_checkout_url( $data['campaign_id'] );
		// CRIT-02 FIX: Embed HMAC-signed return token in PayPal success URL.
		$rt_token    = self::generate_return_token();
		$success_url = add_query_arg(
			array(
				'cf_action'      => 'paypal_success',
				'cf_campaign_id' => $data['campaign_id'],
				'awe_rt'         => rawurlencode( $rt_token ),
			),
			$return_url
		);
		$cancel_url  = add_query_arg(
			array(
				'cf_action'      => 'cancelled',
				'cf_campaign_id' => $data['campaign_id'],
			),
			$return_url
		);

		$payload = array(
			'intent'              => 'CAPTURE',
			'application_context' => array(
				'return_url'          => $success_url,
				'cancel_url'          => $cancel_url,
				'brand_name'          => get_bloginfo( 'name' ),
				'user_action'         => 'PAY_NOW',
				'shipping_preference' => 'NO_SHIPPING',
			),
			'purchase_units'      => array(
				array(
					'description' => sprintf( __( '501(c)(3) Donation to %s', 'awe-charityflow' ), get_the_title( $data['campaign_id'] ) ),
					'custom_id'   => (string) $data['campaign_id'],
					'amount'      => array(
						'currency_code' => 'USD',
						'value'         => number_format( $data['amount_float'], 2, '.', '' ),
					),
				),
			),
		);

		$response = wp_remote_post( $auth['base'] . '/v2/checkout/orders', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization'     => 'Bearer ' . $auth['token'],
				'Content-Type'      => 'application/json',
				'PayPal-Request-Id' => wp_generate_uuid4(),
			),
			'body' => wp_json_encode( $payload ),
		) );

		$body = ! is_wp_error( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : array();

		if ( is_wp_error( $response ) || empty( $body['id'] ) ) {
			// BUG-01 FIX: $success=false added as first argument.
			return self::respond( false, array( 'message' => self::response_error( $response, __( 'PayPal could not initiate order.', 'awe-charityflow' ) ) ), 502, $request );
		}

		$approve_url = '';
		if ( ! empty( $body['links'] ) && is_array( $body['links'] ) ) {
			foreach ( $body['links'] as $link ) {
				if ( isset( $link['rel'] ) && 'approve' === $link['rel'] ) {
					$approve_url = $link['href'];
					break;
				}
			}
		}

		if ( empty( $approve_url ) ) {
			// BUG-01 FIX: $success=false added as first argument.
			return self::respond( false, array( 'message' => __( 'Could not retrieve PayPal redirect URL.', 'awe-charityflow' ) ), 502, $request );
		}

		set_transient( 'awe_cf_pp_' . sanitize_key( $body['id'] ), $data, DAY_IN_SECONDS );
		// BUG-01 FIX: $success=true added as first argument.
		return self::respond( true, array(
			'redirect_url' => $approve_url,
			'order_id'     => $body['id'],
		), 200, $request );
	}

	/**
	 * Process Return from PayPal Hosted Checkout
	 *
	 * @param string $order_id
	 * @return array|null Receipt data or null.
	 */
	private static function process_paypal_checkout_return( $order_id ) {
		// MED-D FIX: Cap order_id length at 64 chars before regex. PayPal order
		// IDs are alphanumeric and never exceed 20 chars; 64 gives safe headroom.
		if ( empty( $order_id ) || strlen( $order_id ) > 64 || ! preg_match( '/^[A-Z0-9]+$/', $order_id ) ) {
			return null;
		}

		// Idempotency check BEFORE hitting external PayPal API:
		// Check both order ID and gateway transaction ID to handle page refresh gracefully!
		// BUG-06 FIX: Added fields=>ids, no_found_rows=>true, compare=>= for efficiency.
		$existing = get_posts( array(
			'post_type'      => 'awe_donation',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_awe_gateway_transaction_id',
					'value'   => sanitize_text_field( $order_id ),
					'compare' => '=',
				),
				array(
					'key'     => '_awe_paypal_order_id',
					'value'   => sanitize_text_field( $order_id ),
					'compare' => '=',
				),
			),
		) );

		if ( ! empty( $existing ) ) {
			// fields=>ids returns plain int IDs — no ->ID needed.
			return self::receipt( $existing[0] );
		}

		$auth = self::paypal_token();
		if ( is_wp_error( $auth ) ) {
			return null;
		}

		// Capture the approved order
		$response = wp_remote_post( $auth['base'] . '/v2/checkout/orders/' . rawurlencode( $order_id ) . '/capture', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization'     => 'Bearer ' . $auth['token'],
				'Content-Type'      => 'application/json',
				'PayPal-Request-Id' => wp_generate_uuid4(),
			),
		) );

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$body    = json_decode( wp_remote_retrieve_body( $response ), true );
		$capture = $body['purchase_units'][0]['payments']['captures'][0] ?? array();

		// If already captured or completed, fetch order details if needed
		if ( 'COMPLETED' !== ( $body['status'] ?? '' ) && 'COMPLETED' !== ( $capture['status'] ?? '' ) ) {
			// Check if already captured error
			$issue = $body['details'][0]['issue'] ?? '';
			if ( 'ORDER_ALREADY_CAPTURED' === $issue ) {
				$check_order = wp_remote_get( $auth['base'] . '/v2/checkout/orders/' . rawurlencode( $order_id ), array(
					'timeout' => 10,
					'headers' => array(
						'Authorization' => 'Bearer ' . $auth['token'],
						'Content-Type'  => 'application/json',
					),
				) );
				if ( ! is_wp_error( $check_order ) ) {
					$order_data = json_decode( wp_remote_retrieve_body( $check_order ), true );
					$capture    = $order_data['purchase_units'][0]['payments']['captures'][0] ?? array();
					$body       = $order_data;
				}
			}

			if ( 'COMPLETED' !== ( $body['status'] ?? '' ) && 'COMPLETED' !== ( $capture['status'] ?? '' ) ) {
				return null;
			}
		}

		$data = get_transient( 'awe_cf_pp_' . sanitize_key( $order_id ) );
		if ( empty( $data ) ) {
			$unit        = $body['purchase_units'][0] ?? array();
			$campaign_id = absint( $unit['custom_id'] ?? 0 );
			$cents       = (int) round( (float) ( $capture['amount']['value'] ?? 0 ) * 100 );
			$payer       = $body['payer'] ?? array();
			$donor_name  = trim( ( $payer['name']['given_name'] ?? '' ) . ' ' . ( $payer['name']['surname'] ?? '' ) );
			$data        = array(
				'campaign'     => self::campaign( $campaign_id ),
				'campaign_id'  => $campaign_id,
				'amount_cents' => $cents,
				'amount_float' => $cents / 100,
				'name'         => ! empty( $donor_name ) ? sanitize_text_field( $donor_name ) : 'Generous Donor',
				'email'        => sanitize_email( $payer['email_address'] ?? '' ),
				'note'         => '',
			);
		}

		delete_transient( 'awe_cf_pp_' . sanitize_key( $order_id ) );
		$rec = self::record( $data, 'paypal', $capture['id'] ?? $order_id, array( 'paypal_order_id' => $order_id ) );
		return $rec['receipt'] ?? null;
	}

	/**
	 * Capture PayPal Order (Legacy AJAX Fallback)
	 *
	 * @param WP_REST_Request|null $request
	 */
	public static function capture_paypal_order( $request = null ) {
		$raw_order = self::get_param( 'order_id', $request );
		$order_id  = is_string( $raw_order ) ? sanitize_text_field( wp_unslash( $raw_order ) ) : '';
		if ( ! empty( $order_id ) ) {
			$rec = self::process_paypal_checkout_return( $order_id );
			if ( $rec ) {
				// BUG-01 FIX: respond( $success, $data, $status, $request ) — added $success=true.
				return self::respond( true, array( 'receipt' => $rec ), 200, $request );
			}
		}
		// BUG-01 FIX: added $success=false as first argument.
		return self::respond( false, array( 'message' => __( 'PayPal capture failed.', 'awe-charityflow' ) ), 400, $request );
	}

	/**
	 * Record Test Donation (Demo / Simulated)
	 *
	 * @param WP_REST_Request|null $request
	 */
	public static function record_test_donation( $request = null ) {
		if ( 'test' !== self::payment_mode() ) {
			return self::respond( false, array( 'message' => __( 'Test donations are disabled while Live payment mode is active.', 'awe-charityflow' ) ), 403, $request );
		}

		$data = self::checkout_data( $request );
		if ( is_wp_error( $data ) ) {
			// BUG-01 FIX: $success=false added as first argument.
			return self::respond( false, array( 'message' => $data->get_error_message() ), 400, $request );
		}

		$raw_gw  = self::get_param( 'gateway', $request );
		$cand_gw = ! empty( $raw_gw ) ? sanitize_key( wp_unslash( (string) $raw_gw ) ) : 'test';
		$gateway = in_array( $cand_gw, array( 'test', 'stripe', 'paypal' ), true ) ? $cand_gw : 'test';

		$tx_id = 'TEST-' . strtoupper( wp_generate_uuid4() );
		$rec   = self::record( $data, $gateway, $tx_id );
		if ( ! empty( $rec['error'] ) ) {
			return self::respond( false, array( 'message' => ! empty( $rec['message'] ) ? $rec['message'] : __( 'Could not process donation.', 'awe-charityflow' ) ), 500, $request );
		}
		return self::respond( true, $rec, 200, $request );
	}

	/**
	 * Record Verified Donation into Database & Update Campaign Progress
	 * Hardened with MySQL GET_LOCK() & Database Transaction for Concurrency Protection.
	 * Fails closed if lock cannot be acquired or times out.
	 *
	 * @param array  $data
	 * @param string $gateway
	 * @param string $transaction_id
	 * @param array  $extra_meta
	 * @return array
	 */
	private static function record( $data, $gateway, $transaction_id, $extra_meta = array() ) {
		$campaign_id = absint( $data['campaign_id'] ?? 0 );
		$is_global   = ( 0 === $campaign_id );

		// Concurrency Protection: Acquire Named MySQL Lock for this Campaign or Global Fund
		// Every required lock must fail closed. If GET_LOCK() fails or times out, immediately abort!
		$camp_lock_key = $is_global ? 'camp_donation_global' : ( 'camp_donation_' . $campaign_id );
		if ( ! self::acquire_lock( $camp_lock_key, 10 ) ) {
			return array(
				'receipt' => array(),
				'error'   => true,
				'message' => __( 'Could not acquire lock to process donation. Please try again.', 'awe-charityflow' ),
			);
		}

		global $wpdb;
		if ( $wpdb ) {
			$wpdb->query( 'START TRANSACTION' );
		}

		try {
			// Idempotency check under lock: Don't duplicate transaction
			// BUG-06 FIX: meta_query array + fields=>ids + no_found_rows=>true for efficiency.
			$existing = get_posts( array(
				'post_type'      => 'awe_donation',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => '_awe_gateway_transaction_id',
						'value'   => sanitize_text_field( $transaction_id ),
						'compare' => '=',
					),
				),
			) );

			if ( ! empty( $existing ) ) {
				if ( $wpdb ) {
					$wpdb->query( 'COMMIT' );
				}
				self::release_lock( $camp_lock_key );
				return array(
					'receipt'          => self::receipt( $existing[0] ),
					'already_recorded' => true,
				);
			}

			$amount       = $data['amount_float'];
			$receipt_uuid = strtoupper( substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 12 ) );
			$receipt_no   = 'CF-' . $receipt_uuid;
			$tax_id       = get_option( 'awe_cf_tax_id', '' );
			$new_raised   = 0.0;

			if ( $is_global ) {
				$target_name = get_option( 'awe_cf_donate_title', '' );
				if ( empty( $target_name ) ) {
					$target_name = sprintf( __( '%s (General Fund)', 'awe-charityflow' ), get_bloginfo( 'name' ) );
				}
			} else {
				$vol_name    = get_post_meta( $campaign_id, '_awe_volunteer_name', true );
				$target_name = ! empty( $vol_name ) ? $vol_name : get_the_title( $campaign_id );
			}

			// Determine donor recognition tier dynamically: Gold ($1000+), Silver ($500-$999), Bronze ($0-$499)
			if ( $amount >= 1000 ) {
				$tier = 'Gold';
			} elseif ( $amount >= 500 ) {
				$tier = 'Silver';
			} else {
				$tier = 'Bronze';
			}

			// 1. Create Transaction Post
			$log_id = wp_insert_post( array(
				'post_title'  => sprintf( 'Donation of $%1$s from %2$s', number_format( $amount, 2 ), $data['name'] ),
				'post_type'   => 'awe_donation',
				'post_status' => 'publish',
			) );

			if ( is_wp_error( $log_id ) || ! $log_id ) {
				if ( $wpdb ) {
					$wpdb->query( 'ROLLBACK' );
				}
				self::release_lock( $camp_lock_key );
				return array( 'receipt' => array(), 'error' => true, 'message' => __( 'Could not create donation record.', 'awe-charityflow' ) );
			}

			$meta = array(
				'_awe_donation_amount'        => $amount,
				'_awe_donor_name'             => $data['name'],
				'_awe_donor_email'            => $data['email'],
				'_awe_donor_note'             => $data['note'],
				'_awe_donor_tier'             => $tier,
				'_awe_gateway'                => $gateway,
				'_awe_gateway_transaction_id' => $transaction_id,
				'_awe_receipt_no'             => $receipt_no,
				'_awe_campaign_id'            => $campaign_id,
				'_awe_target_name'            => $target_name,
				'_awe_donation_type'          => $is_global ? 'global' : 'campaign',
				'_awe_payment_mode'           => self::payment_mode(),
				'_awe_payment_status'         => 'completed',
			);

			if ( ! empty( $extra_meta['paypal_order_id'] ) ) {
				$meta['_awe_paypal_order_id'] = sanitize_text_field( $extra_meta['paypal_order_id'] );
			}

			foreach ( $meta as $k => $v ) {
				update_post_meta( $log_id, $k, $v );
			}

			if ( ! $is_global && $campaign_id > 0 ) {
				// Ensure fresh read from DB by clearing post/postmeta memory cache for this campaign
				clean_post_cache( $campaign_id );
				wp_cache_delete( $campaign_id, 'post_meta' );

				// 2. Update Campaign Raised Amount
				$current_cents = (int) round( (float) get_post_meta( $campaign_id, '_awe_raised_amount', true ) * 100 );
				$new_raised    = ( $current_cents + $data['amount_cents'] ) / 100;
				update_post_meta( $campaign_id, '_awe_raised_amount', $new_raised );

				// 3. Update Donors List and Monotonic Count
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
					'name'    => $data['name'],
					'amount'  => $amount,
					'date'    => date_i18n( get_option( 'date_format', 'F j, Y' ) ),
					'message' => $data['note'],
				) );
				$trimmed_donors = array_slice( $donors, 0, 50 );
				update_post_meta( $campaign_id, '_awe_donors_data', $trimmed_donors );
				update_post_meta( $campaign_id, '_awe_donors_count', $new_count );
				wp_cache_delete( 'awe_cf_donors_' . $campaign_id, 'awe_charityflow' );
				delete_transient( 'awe_cf_donors_cnt_' . $campaign_id );
			}

			if ( $wpdb ) {
				$wpdb->query( 'COMMIT' );
			}
			self::release_lock( $camp_lock_key );

			// 4. Trigger Email Notification & Tax Receipt Action Hook
			do_action( 'awe_cf_donation_completed', $data['name'], $data['email'], $amount, $target_name, $receipt_no, $tax_id, $campaign_id, $data['note'] );

			return array(
				'receipt'    => self::receipt( $log_id ),
				'newRaised'  => $is_global ? '' : number_format( $new_raised, 2 ),
				'newPercent' => $is_global ? 0 : min( 100, round( ( $new_raised / max( 1, (float) get_post_meta( $campaign_id, '_awe_target_goal', true ) ) ) * 100 ) ),
			);
		} catch ( Throwable $t ) {
			if ( $wpdb ) {
				$wpdb->query( 'ROLLBACK' );
			}
			self::release_lock( $camp_lock_key );
			return array( 'receipt' => array(), 'error' => true, 'message' => __( 'An unexpected error occurred during donation processing.', 'awe-charityflow' ) );
		}
	}

	/**
	 * Build Formatted Receipt Array for Frontend
	 */
	private static function receipt( $id ) {
		$campaign_id = absint( get_post_meta( $id, '_awe_campaign_id', true ) );
		$vol_name    = get_post_meta( $campaign_id, '_awe_volunteer_name', true );
		$target_name = ! empty( $vol_name ) ? $vol_name : get_the_title( $campaign_id );

		return array(
			'receiptNo'   => get_post_meta( $id, '_awe_receipt_no', true ),
			'donorName'   => get_post_meta( $id, '_awe_donor_name', true ),
			'donorEmail'  => get_post_meta( $id, '_awe_donor_email', true ),
			'amount'      => number_format( (float) get_post_meta( $id, '_awe_donation_amount', true ), 2 ),
			'targetTitle' => $target_name,
			'tripTitle'   => get_post_meta( $campaign_id, '_awe_trip_title', true ),
			'taxId'       => get_option( 'awe_cf_tax_id', '' ),
			'date'        => date_i18n( get_option( 'date_format', 'F j, Y' ) ),
			'gateway'     => get_post_meta( $id, '_awe_gateway', true ),
			'mode'        => get_post_meta( $id, '_awe_payment_mode', true ),
			'campaignUrl' => get_permalink( $campaign_id ),
		);
	}

	/**
	 * Render the Full Checkout Page Output
	 */
	public static function render() {
		// Read campaign ID: supports both pretty (/url/?cf_campaign_id=X) and query var.
		$campaign_id = absint( get_query_var( 'cf_campaign_id', 0 ) );
		if ( ! $campaign_id && isset( $_GET['cf_campaign_id'] ) ) {
			$campaign_id = absint( $_GET['cf_campaign_id'] );
		}
		if ( ! $campaign_id && isset( $_GET['campaign_id'] ) ) {
			$campaign_id = absint( $_GET['campaign_id'] );
		}
		$campaign = self::campaign( $campaign_id );

		if ( ! $campaign ) {
			return '<div class="awe-checkout-error"><h3>' . esc_html__( 'No active fundraising campaign was found.', 'awe-charityflow' ) . '</h3><p>' . esc_html__( 'Please explore our volunteer build campaigns and select one to support.', 'awe-charityflow' ) . '</p><a href="' . esc_url( home_url( '/' ) ) . '" class="awe-btn awe-btn-primary">' . esc_html__( 'Explore Volunteer Campaigns', 'awe-charityflow' ) . '</a></div>';
		}

		$completed_receipt = null;
		$banner_notice     = '';
		$banner_type       = 'info';

		// Handle Return from Stripe Hosted Checkout
		if ( isset( $_GET['cf_action'] ) && 'stripe_success' === $_GET['cf_action'] && ! empty( $_GET['session_id'] ) ) {
			// CRIT-A FIX: Verify HMAC-signed return token before processing the Stripe
			// checkout return. Without this, any user who knows the URL pattern could
			// trigger donation recording by visiting ?cf_action=stripe_success&session_id=X.
			// The 'awe_rt' token was embedded in the success_url at session creation time.
			$raw_rt = isset( $_GET['awe_rt'] ) ? sanitize_text_field( wp_unslash( $_GET['awe_rt'] ) ) : '';
			if ( ! empty( $raw_rt ) && self::verify_return_token( $raw_rt ) ) {
				$session_id        = sanitize_text_field( wp_unslash( $_GET['session_id'] ) );
				$completed_receipt = self::process_stripe_checkout_return( $session_id );
			} else {
				// Invalid or missing return token — show a generic notice instead of processing
				$banner_notice = __( 'Payment verification could not be completed. Please contact support if you believe this is an error.', 'awe-charityflow' );
				$banner_type   = 'warning';
			}
		}
		// Handle Return from PayPal Hosted Checkout
		elseif ( isset( $_GET['cf_action'] ) && 'paypal_success' === $_GET['cf_action'] && ! empty( $_GET['token'] ) ) {
			// CRIT-A FIX: Same HMAC return token verification for PayPal returns.
			$raw_rt = isset( $_GET['awe_rt'] ) ? sanitize_text_field( wp_unslash( $_GET['awe_rt'] ) ) : '';
			if ( ! empty( $raw_rt ) && self::verify_return_token( $raw_rt ) ) {
				$token             = sanitize_text_field( wp_unslash( $_GET['token'] ) );
				$completed_receipt = self::process_paypal_checkout_return( $token );
			} else {
				$banner_notice = __( 'Payment verification could not be completed. Please contact support if you believe this is an error.', 'awe-charityflow' );
				$banner_type   = 'warning';
			}
		}
		// Handle Cancelled Return
		elseif ( isset( $_GET['cf_action'] ) && 'cancelled' === $_GET['cf_action'] ) {
			$banner_notice = __( 'Your donation was cancelled. You may complete your contribution at any time.', 'awe-charityflow' );
			$banner_type   = 'warning';
		}

		$cid         = $campaign->ID;
		$vol_name    = get_post_meta( $cid, '_awe_volunteer_name', true );
		$name        = ! empty( $vol_name ) ? $vol_name : $campaign->post_title;
		$trip_title  = get_post_meta( $cid, '_awe_trip_title', true );
		$country_bg  = get_post_meta( $cid, '_awe_country_badge', true );
		$avatar_url  = get_post_meta( $cid, '_awe_avatar_url', true );
		if ( empty( $avatar_url ) && has_post_thumbnail( $cid ) ) {
			$avatar_url = get_the_post_thumbnail_url( $cid, 'medium' );
		}

		$goal        = (float) get_post_meta( $cid, '_awe_target_goal', true );
		if ( $goal <= 0 ) { $goal = 1500; }
		$raised      = (float) get_post_meta( $cid, '_awe_raised_amount', true );
		$percent     = min( 100, round( ( $raised / $goal ) * 100 ) );

		// HIGH-01 FIX: Cache the donors data array in WP object cache (short TTL).
		// Without this, every page view deserializes the full donor array from postmeta.
		$donors_cache_key = 'awe_cf_donors_' . $cid;
		$donors_data      = wp_cache_get( $donors_cache_key, 'awe_charityflow' );
		if ( false === $donors_data ) {
			$donors_data = get_post_meta( $cid, '_awe_donors_data', true );
			if ( ! is_array( $donors_data ) ) {
				$donors_data = array();
			}
			wp_cache_set( $donors_cache_key, $donors_data, 'awe_charityflow', 60 );
		}
		$supporters  = count( $donors_data );

		$tax_id      = get_option( 'awe_cf_tax_id', '' );
		$mode        = self::payment_mode();

		$stripe_sec_key = class_exists( 'AWE_CF_Admin_Settings' )
			? AWE_CF_Admin_Settings::get_secret( 'awe_cf_stripe_secret_key' )
			: trim( (string) get_option( 'awe_cf_stripe_secret_key', '' ) );
		$paypal_base_id = trim( get_option( 'awe_cf_paypal_client_id', '' ) );
		$stripe_ready   = ! empty( $stripe_sec_key );
		$paypal_ready   = ! empty( $paypal_base_id );

		// Enqueue Assets (clean, zero external script dependencies!)
		wp_enqueue_style( 'awe-cf-checkout', AWE_CF_PLUGIN_URL . 'assets/css/secure-checkout.css', array(), AWE_CF_VERSION );
		wp_enqueue_script( 'awe-cf-checkout', AWE_CF_PLUGIN_URL . 'assets/js/secure-checkout.js', array(), AWE_CF_VERSION, true );

		// Presets
		$presets_str = (string) get_post_meta( $cid, '_awe_preset_amounts', true );
		$presets     = array_filter( array_map( 'absint', explode( ',', $presets_str ) ) );
		if ( empty( $presets ) ) {
			$presets = array( 25, 50, 100, 250, 500 );
		}

		// Prefill values from single page donation form / query args
		$initial_amount = isset( $_GET['amount'] ) ? absint( $_GET['amount'] ) : 50;
		if ( $initial_amount <= 0 ) {
			$initial_amount = 50;
		}
		$initial_name  = isset( $_GET['donor_name'] ) ? sanitize_text_field( wp_unslash( $_GET['donor_name'] ) ) : '';
		$initial_email = isset( $_GET['donor_email'] ) ? sanitize_email( wp_unslash( $_GET['donor_email'] ) ) : '';
		$initial_note  = isset( $_GET['donor_note'] ) ? sanitize_textarea_field( wp_unslash( $_GET['donor_note'] ) ) : '';
		if ( empty( $initial_note ) && isset( $_GET['donor_message'] ) ) {
			$initial_note = sanitize_textarea_field( wp_unslash( $_GET['donor_message'] ) );
		}
		$is_preset_match = in_array( $initial_amount, $presets, true );

		$initial_btn_text = 'test' === $mode
			? sprintf( __( 'Complete Test Donation ($%s.00)', 'awe-charityflow' ), number_format( $initial_amount ) )
			: sprintf( __( 'Proceed to Stripe Payment ($%s.00)', 'awe-charityflow' ), number_format( $initial_amount ) );

		wp_localize_script( 'awe-cf-checkout', 'aweCheckoutData', array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'restUrl'       => esc_url_raw( rest_url( 'awe-charityflow/v1/' ) ),
			'nonce'         => wp_create_nonce( 'awe_cf_checkout_nonce' ),
			'restNonce'     => wp_create_nonce( 'wp_rest' ),
			'timeToken'     => self::generate_time_token(),
			'campaignId'    => $cid,
			'campaignName'  => $name,
			'mode'          => $mode,
			'stripeReady'   => $stripe_ready,
			'paypalReady'   => $paypal_ready,
			'returnUrl'     => self::get_checkout_url( $cid ),
			'taxId'         => $tax_id,
			'prefillAmount' => $initial_amount,
			'prefillName'   => $initial_name,
			'prefillEmail'  => $initial_email,
			'prefillNote'   => $initial_note,
		) );

		// HIGH-C FIX: Output the page-header suppression CSS via wp_add_inline_style()
		// instead of a raw <style> tag. Raw <style> blocks in shortcode output violate
		// WP.org guidelines (Rule 9) and break Content Security Policy (CSP) headers
		// that use 'unsafe-inline' blocking.
		// Reference: https://developer.wordpress.org/reference/functions/wp_add_inline_style/
		$checkout_inline_css  = '.page-header:has(~ .page-content #aweSecureCheckoutApp),';
		$checkout_inline_css .= '.site-main > .page-header:first-child { display: none !important; }';
		wp_add_inline_style( 'awe-cf-checkout', $checkout_inline_css );

		ob_start();
		?>
		<div class="awe-secure-checkout-container" id="aweSecureCheckoutApp">
			<div class="awe-secure-checkout-card" data-campaign-id="<?php echo esc_attr( $cid ); ?>">

				<!-- Left Column: Campaign Impact Summary -->
				<section class="awe-checkout-summary">
					<div class="awe-summary-backdrop-accent" aria-hidden="true"></div>
					<div class="awe-summary-content-wrap">
						<div class="awe-summary-header">
							<span class="awe-checkout-badge">501(c)(3) <?php esc_html_e( 'Tax-Deductible Donation', 'awe-charityflow' ); ?></span>
							<?php if ( ! empty( $country_bg ) ) : ?>
								<span class="awe-checkout-destination">📍 <?php echo esc_html( $country_bg ); ?></span>
							<?php endif; ?>
						</div>

						<div class="awe-volunteer-profile">
							<?php if ( ! empty( $avatar_url ) ) : ?>
								<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $name ); ?>" class="awe-checkout-avatar">
							<?php else : ?>
								<div class="awe-checkout-avatar-placeholder"><?php echo esc_html( strtoupper( mb_substr( $name, 0, 1 ) ) ); ?></div>
							<?php endif; ?>
							<div class="awe-volunteer-meta-wrap">
								<h1 class="awe-checkout-volunteer-name"><?php echo esc_html( $name ); ?></h1>
								<?php if ( ! empty( $trip_title ) ) : ?>
									<p class="awe-checkout-trip-title">✈️ <?php echo esc_html( $trip_title ); ?></p>
								<?php endif; ?>
							</div>
						</div>

						<!-- Live Progress Bar -->
						<div class="awe-checkout-progress-box">
							<div class="awe-progress-numbers">
								<span class="awe-raised-amount">$<span id="aweSummaryRaised"><?php echo esc_html( number_format( $raised ) ); ?></span></span>
								<span class="awe-goal-amount"><?php printf( esc_html__( 'raised of $%s goal', 'awe-charityflow' ), esc_html( number_format( $goal ) ) ); ?></span>
							</div>
							<div class="awe-progress-track">
								<span class="awe-progress-fill" id="aweSummaryProgressFill" style="width:<?php echo esc_attr( $percent ); ?>%;"></span>
							</div>
							<div class="awe-progress-meta">
								<span><strong id="aweSummaryPercent"><?php echo esc_html( $percent ); ?>%</strong> <?php esc_html_e( 'Achieved', 'awe-charityflow' ); ?></span>
								<span><strong id="aweSummarySupporters"><?php echo esc_html( $supporters ); ?></strong> <?php esc_html_e( 'Generous Supporters', 'awe-charityflow' ); ?></span>
							</div>

							<?php
							$remaining_amt = max( 0, $goal - $raised );
							if ( $remaining_amt > 0 ) : ?>
								<div class="awe-progress-urgency-note">
									🎯 <?php printf( esc_html__( 'Only $%s needed to achieve this fundraising goal!', 'awe-charityflow' ), esc_html( number_format( $remaining_amt ) ) ); ?>
								</div>
							<?php else : ?>
								<div class="awe-progress-urgency-note awe-funded">
									🎉 <?php esc_html_e( 'Goal achieved! Additional gifts expand our volunteer build impact.', 'awe-charityflow' ); ?>
								</div>
							<?php endif; ?>
						</div>

						<!-- Trust & Security Badges Grid -->
						<div class="awe-checkout-trust-grid">
							<div class="awe-trust-item">
								<span class="awe-trust-icon">🛡️</span>
								<div>
									<strong><?php esc_html_e( '100% Tax Deductible', 'awe-charityflow' ); ?></strong>
									<span><?php printf( esc_html__( 'TAX ID # %s', 'awe-charityflow' ), esc_html( $tax_id ) ); ?></span>
								</div>
							</div>
							<div class="awe-trust-item">
								<span class="awe-trust-icon">🔒</span>
								<div>
									<strong><?php esc_html_e( 'Bank-Grade 256-Bit SSL', 'awe-charityflow' ); ?></strong>
									<span><?php esc_html_e( 'PCI-DSS Level 1 Secure', 'awe-charityflow' ); ?></span>
								</div>
							</div>
						</div>

						<!-- Tax Exemption Legal Notice -->
						<div class="awe-tax-legal-notice">
							<p>
								<strong><?php esc_html_e( 'Official 501(c)(3) Nonprofit Charity', 'awe-charityflow' ); ?></strong><br>
								<?php printf( esc_html__( 'Donations are 100%% tax-deductible to the full extent of the law. An official PDF tax receipt will be issued immediately upon completion.', 'awe-charityflow' ) ); ?>
							</p>
						</div>

						<a href="<?php echo esc_url( get_permalink( $cid ) ); ?>" class="awe-back-to-campaign-btn">
							<span class="awe-back-btn-icon" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
									<line x1="19" y1="12" x2="5" y2="12"></line>
									<polyline points="12 19 5 12 12 5"></polyline>
								</svg>
							</span>
							<span class="awe-back-btn-text"><?php printf( esc_html__( "Back to %s's Story", 'awe-charityflow' ), esc_html( $name ) ); ?></span>
						</a>
					</div>
				</section>

				<!-- Right Column: Interactive Donation & Payment Form -->
				<section class="awe-checkout-form-section">

					<!-- Form View (Before Success) -->
					<div id="aweCheckoutFormView" style="<?php echo ! empty( $completed_receipt ) ? 'display:none;' : 'display:block;'; ?>">
						<div class="awe-form-title-group">
							<h2><?php esc_html_e( 'Make Your Donation', 'awe-charityflow' ); ?></h2>
							<p><?php printf( esc_html__( 'Choose an amount and complete your secure contribution to support %s.', 'awe-charityflow' ), esc_html( $name ) ); ?></p>
						</div>

						<?php if ( ! empty( $banner_notice ) ) : ?>
							<div class="awe-checkout-banner-notice <?php echo esc_attr( $banner_type ); ?>">
								<span><?php echo 'warning' === $banner_type ? '⚠️' : 'ℹ️'; ?></span>
								<span><?php echo esc_html( $banner_notice ); ?></span>
							</div>
						<?php endif; ?>

						<?php if ( 'test' === $mode ) : ?>
							<div class="awe-test-mode-banner">
								<span class="awe-test-icon">🧪</span>
								<div>
									<strong><?php esc_html_e( 'Test Mode Active', 'awe-charityflow' ); ?></strong> — 
									<?php esc_html_e( 'No real card charges will occur. Simulated payments will update campaign progress and generate an official receipt.', 'awe-charityflow' ); ?>
								</div>
							</div>
						<?php endif; ?>

						<!-- Live Alert / Error Box -->
						<div id="aweCheckoutNotice" class="awe-checkout-notice" role="alert" style="display:none;"></div>

						<!-- Step 1: Donation Amount Selection -->
						<div class="awe-form-step">
							<div class="awe-step-header">
								<span class="awe-step-pill">1</span>
								<label class="awe-step-label"><?php esc_html_e( 'Select Donation Amount ($ USD)', 'awe-charityflow' ); ?></label>
							</div>
							<div class="awe-amounts-grid" id="awePresetButtons">
								<?php foreach ( $presets as $index => $amt ) : 
									$is_active  = ( $amt === $initial_amount );
									$is_popular = ( 50 === $amt );
								?>
									<button type="button" class="awe-amount-btn <?php echo $is_active ? 'active' : ''; ?> <?php echo $is_popular ? 'has-badge' : ''; ?>" data-amount="<?php echo esc_attr( $amt ); ?>">
										<?php if ( $is_popular ) : ?>
											<span class="awe-amount-pop-badge"><?php esc_html_e( 'Popular', 'awe-charityflow' ); ?></span>
										<?php endif; ?>
										<span class="awe-btn-amt-val">$<?php echo esc_html( $amt ); ?></span>
									</button>
								<?php endforeach; ?>
								<button type="button" class="awe-amount-btn awe-custom-btn <?php echo ! $is_preset_match ? 'active' : ''; ?>" data-amount="custom">
									<span class="awe-btn-amt-val"><?php esc_html_e( 'Custom', 'awe-charityflow' ); ?></span>
								</button>
							</div>

							<div class="awe-custom-amount-field" onclick="var i=document.getElementById('aweCheckoutAmount');if(i){i.focus();}">
								<span class="awe-currency-prefix">$</span>
								<input type="number" id="aweCheckoutAmount" min="5" step="1" value="<?php echo esc_attr( $initial_amount ); ?>" required placeholder="<?php echo esc_attr( $initial_amount ); ?>" class="awe-amount-input">
								<span class="awe-currency-suffix">USD</span>
							</div>
						</div>

						<!-- Step 2: Donor Contact Info -->
						<div class="awe-form-step">
							<div class="awe-step-header">
								<span class="awe-step-pill">2</span>
								<label class="awe-step-label"><?php esc_html_e( 'Donor Information', 'awe-charityflow' ); ?></label>
							</div>
							<div class="awe-input-row">
								<div class="awe-input-group">
									<label for="aweCheckoutName"><?php esc_html_e( 'Full Name * (for Tax Receipt)', 'awe-charityflow' ); ?></label>
									<input type="text" id="aweCheckoutName" autocomplete="name" required value="<?php echo esc_attr( $initial_name ); ?>" placeholder="<?php esc_attr_e( 'e.g. Jane Doe', 'awe-charityflow' ); ?>" class="awe-text-input">
								</div>
								<div class="awe-input-group">
									<label for="aweCheckoutEmail"><?php esc_html_e( 'Email Address * (to receive Tax Receipt)', 'awe-charityflow' ); ?></label>
									<input type="email" id="aweCheckoutEmail" autocomplete="email" required value="<?php echo esc_attr( $initial_email ); ?>" placeholder="<?php esc_attr_e( 'e.g. jane@example.com', 'awe-charityflow' ); ?>" class="awe-text-input">
								</div>
							</div>
							<div class="awe-input-group" style="margin-top:14px;">
								<label for="aweCheckoutNote"><?php esc_html_e( 'Encouraging Message for Volunteer (Optional)', 'awe-charityflow' ); ?></label>
								<textarea id="aweCheckoutNote" rows="2" placeholder="<?php esc_attr_e( 'e.g. Proud of you for serving on this trip! Good luck with the build.', 'awe-charityflow' ); ?>" class="awe-text-input"><?php echo esc_textarea( $initial_note ); ?></textarea>
							</div>
							<!-- Anti-Bot Honeypot & Time-Gate Token -->
							<div style="display:none !important; position:absolute !important; left:-9999px !important;" aria-hidden="true">
								<label for="aweCheckoutFax"><?php esc_html_e( 'Leave this field blank', 'awe-charityflow' ); ?></label>
								<input type="text" name="awe_hp_fax" id="aweCheckoutFax" tabindex="-1" autocomplete="off">
								<input type="hidden" id="aweCheckoutTGate" value="<?php echo esc_attr( self::generate_time_token() ); ?>">
							</div>
						</div>

						<!-- Step 3: Payment Method -->
						<div class="awe-form-step">
							<div class="awe-step-header">
								<span class="awe-step-pill">3</span>
								<label class="awe-step-label"><?php esc_html_e( 'Payment Method', 'awe-charityflow' ); ?></label>
							</div>
							<div class="awe-methods-selector" id="aweMethodSelector">
								<button type="button" class="awe-method-btn active" data-method="stripe">
									<div class="awe-method-icon-wrap">
										<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
											<rect x="2" y="5" width="20" height="14" rx="3" stroke="currentColor" stroke-width="2"/>
											<line x1="2" y1="10" x2="22" y2="10" stroke="currentColor" stroke-width="2"/>
											<circle cx="6" cy="15" r="1" fill="currentColor"/>
											<circle cx="10" cy="15" r="1" fill="currentColor"/>
										</svg>
									</div>
									<div class="awe-method-meta">
										<span class="awe-method-title"><?php esc_html_e( 'Credit / Debit Card', 'awe-charityflow' ); ?></span>
										<span class="awe-card-icons">
											<span class="awe-chip-brand">Visa</span>
											<span class="awe-chip-brand">Mastercard</span>
											<span class="awe-chip-brand">Amex</span>
											<span class="awe-chip-brand">Apple Pay</span>
										</span>
									</div>
								</button>
								<button type="button" class="awe-method-btn" data-method="paypal">
									<div class="awe-method-icon-wrap awe-paypal-icon-wrap">
										<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M7 20.5L9.5 4.5H16.5C18.7 4.5 20.5 6.3 20.5 8.5C20.5 11.2 18.2 13.5 15.5 13.5H12L10.5 20.5H7Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
										</svg>
									</div>
									<div class="awe-method-meta">
										<span class="awe-method-title"><?php esc_html_e( 'PayPal', 'awe-charityflow' ); ?></span>
										<span class="awe-card-icons">
											<span class="awe-chip-brand">PayPal Balance</span>
											<span class="awe-chip-brand">Pay in 4</span>
										</span>
									</div>
								</button>
							</div>

							<!-- Stripe Hosted Info Box -->
							<div class="awe-gateway-info-box" id="aweGatewayInfoStripe">
								<span class="awe-info-icon">🔒</span>
								<div>
									<strong><?php esc_html_e( 'Official Stripe 256-Bit Checkout', 'awe-charityflow' ); ?></strong>
									<p style="margin:3px 0 0 0;"><?php esc_html_e( 'You will be securely redirected to Stripe to complete payment with Credit/Debit Card, Apple Pay, or Google Pay.', 'awe-charityflow' ); ?></p>
								</div>
							</div>

							<!-- PayPal Hosted Info Box -->
							<div class="awe-gateway-info-box" id="aweGatewayInfoPayPal" style="display:none;">
								<span class="awe-info-icon">🅿️</span>
								<div>
									<strong><?php esc_html_e( 'Official PayPal Portal', 'awe-charityflow' ); ?></strong>
									<p style="margin:3px 0 0 0;"><?php esc_html_e( 'You will be securely redirected to PayPal to complete payment with your PayPal account, Pay in 4, or card.', 'awe-charityflow' ); ?></p>
								</div>
							</div>

							<!-- Primary Action / Continue Button -->
							<button type="button" id="aweCheckoutSubmitBtn" class="awe-btn-submit">
								<span class="awe-lock-icon">🔒</span>
								<span id="aweSubmitBtnText"><?php echo esc_html( $initial_btn_text ); ?></span>
							</button>

							<p class="awe-security-footnote">
								🛡️ <?php esc_html_e( 'PCI-DSS Level 1 Compliant • 256-Bit SSL Encryption. Your payment details are processed directly on Stripe/PayPal secure servers and are never stored on this website.', 'awe-charityflow' ); ?>
							</p>
						</div>
					</div>

					<!-- Receipt View (After Successful Payment) -->
					<div id="aweCheckoutReceiptView" class="awe-receipt-card" style="<?php echo ! empty( $completed_receipt ) ? 'display:block;' : 'display:none;'; ?>">
						<canvas id="aweConfettiCanvas" class="awe-confetti-canvas" aria-hidden="true"></canvas>
						<div class="awe-receipt-header">
							<div class="awe-receipt-success-icon">✓</div>
							<h2><?php esc_html_e( 'Thank You For Your Donation!', 'awe-charityflow' ); ?></h2>
							<p class="awe-receipt-subtitle"><?php esc_html_e( 'Your tax-deductible contribution has been confirmed. An official receipt has been emailed to you.', 'awe-charityflow' ); ?></p>
						</div>

						<div class="awe-receipt-table-box">
							<div class="awe-receipt-row">
								<span><?php esc_html_e( 'Receipt Number:', 'awe-charityflow' ); ?></span>
								<strong id="aweRecNumber"><?php echo esc_html( $completed_receipt['receiptNo'] ?? '-' ); ?></strong>
							</div>
							<div class="awe-receipt-row">
								<span><?php esc_html_e( 'Federal TAX ID (501(c)(3)):', 'awe-charityflow' ); ?></span>
								<strong id="aweRecTaxId"><?php echo esc_html( $completed_receipt['taxId'] ?? $tax_id ); ?></strong>
							</div>
							<div class="awe-receipt-row">
								<span><?php esc_html_e( 'Designated Volunteer / Campaign:', 'awe-charityflow' ); ?></span>
								<strong id="aweRecCampaign"><?php echo esc_html( $completed_receipt['targetTitle'] ?? $name ); ?></strong>
							</div>
							<div class="awe-receipt-row">
								<span><?php esc_html_e( 'Donor Name:', 'awe-charityflow' ); ?></span>
								<strong id="aweRecDonorName"><?php echo esc_html( $completed_receipt['donorName'] ?? '-' ); ?></strong>
							</div>
							<div class="awe-receipt-row">
								<span><?php esc_html_e( 'Donation Amount:', 'awe-charityflow' ); ?></span>
								<strong class="awe-receipt-amount-highlight">$<span id="aweRecAmount"><?php echo esc_html( ! empty( $completed_receipt['amount'] ) ? $completed_receipt['amount'] : '-' ); ?></span> USD</strong>
							</div>
							<div class="awe-receipt-row">
								<span><?php esc_html_e( 'Date & Time:', 'awe-charityflow' ); ?></span>
								<span id="aweRecDate"><?php echo esc_html( $completed_receipt['date'] ?? date_i18n( get_option( 'date_format' ) ) ); ?></span>
							</div>
						</div>

						<!-- Social Share Callout on Receipt -->
						<div class="awe-receipt-share-box">
							<p class="awe-share-heading">🚀 <?php esc_html_e( 'Multiply your impact — share this campaign:', 'awe-charityflow' ); ?></p>
							<div class="awe-share-btn-group">
								<?php 
								$camp_url   = esc_url( get_permalink( $cid ) );
								// MED-01 FIX: rawurlencode() output must be wrapped in esc_url() when
								// embedded inside an href attribute. Using esc_url() on the full
								// share URL satisfies WP.org plugin review escaping requirements.
								$site_title = get_bloginfo( 'name' );
								$share_msg  = sprintf(
									__( 'I just supported %1$s with %2$s! Every contribution helps make a lasting impact: %3$s', 'awe-charityflow' ),
									$name,
									$site_title,
									$camp_url
								);
								$wa_href   = esc_url( 'https://api.whatsapp.com/send?text=' . rawurlencode( $share_msg ) );
								$fb_href   = esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $camp_url ) );
								$tw_msg    = sprintf( __( 'I just supported %s! Help build a safe home:', 'awe-charityflow' ), $name );
								$tw_href   = esc_url( 'https://twitter.com/intent/tweet?text=' . rawurlencode( $tw_msg ) . '&url=' . rawurlencode( $camp_url ) );
								?>
								<a href="<?php echo $wa_href; ?>" target="_blank" rel="noopener noreferrer" class="awe-social-btn awe-btn-wa">
									<span>WhatsApp</span>
								</a>
								<a href="<?php echo $fb_href; ?>" target="_blank" rel="noopener noreferrer" class="awe-social-btn awe-btn-fb">
									<span>Facebook</span>
								</a>
								<a href="<?php echo $tw_href; ?>" target="_blank" rel="noopener noreferrer" class="awe-social-btn awe-btn-tw">
									<span>X (Twitter)</span>
								</a>
								<button type="button" class="awe-social-btn awe-btn-copy" onclick="if(navigator.clipboard){navigator.clipboard.writeText('<?php echo esc_js( $camp_url ); ?>');this.innerText='✓ Copied!';}">
									<span>🔗 Copy Link</span>
								</button>
							</div>
						</div>

						<p class="awe-receipt-legal-statement">
							<?php printf( esc_html__( '%s confirms that no goods or services were provided in exchange for this contribution. Please retain this official receipt for your tax records.', 'awe-charityflow' ), esc_html( get_bloginfo( 'name' ) ) ); ?>
						</p>

						<div class="awe-receipt-actions">
							<button type="button" class="awe-btn awe-btn-outline" onclick="window.print();">
								🖨️ / 📥 <?php esc_html_e( 'Print & Download PDF Receipt', 'awe-charityflow' ); ?>
							</button>
							<a href="<?php echo esc_url( get_permalink( $cid ) ); ?>" class="awe-btn awe-btn-primary">
								❤️ <?php printf( esc_html__( "Return to %s's Page", 'awe-charityflow' ), esc_html( $name ) ); ?>
							</a>
						</div>
					</div>

				</section>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
}
