<?php
/**
 * Frontend Volunteer Campaign Submission Form Handler
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Frontend_Form' ) ) {
class AWE_CF_Frontend_Form {

	/**
	 * Initialize
	 */
	public static function init() {
		add_shortcode( 'awe_volunteer_form', array( __CLASS__, 'render_form_shortcode' ) );
		add_action( 'wp_ajax_awe_submit_volunteer_campaign', array( __CLASS__, 'handle_ajax_submission' ) );
		add_action( 'wp_ajax_nopriv_awe_submit_volunteer_campaign', array( __CLASS__, 'handle_ajax_submission' ) );
	}

	/**
	 * Get configured volunteer trip destinations
	 *
	 * @return array
	 */
	public static function get_trips() {
		if ( class_exists( 'AWE_CF_Admin_Settings' ) && method_exists( 'AWE_CF_Admin_Settings', 'get_trip_destinations' ) ) {
			return AWE_CF_Admin_Settings::get_trip_destinations();
		}

		if ( defined( 'AWE_CF_PLUGIN_DIR' ) && file_exists( AWE_CF_PLUGIN_DIR . 'admin/class-admin-settings.php' ) ) {
			require_once AWE_CF_PLUGIN_DIR . 'admin/class-admin-settings.php';
			if ( class_exists( 'AWE_CF_Admin_Settings' ) && method_exists( 'AWE_CF_Admin_Settings', 'get_trip_destinations' ) ) {
				return AWE_CF_Admin_Settings::get_trip_destinations();
			}
		}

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
				'id'             => 'custom_volunteer_trip',
				'title'          => 'International Impact Build / Custom Trip (Year-Round / Flexible)',
				'dates'          => 'Flexible Dates',
				'badge'          => 'Global Impact',
				'default_goal'   => 2000,
				'default_banner' => '',
				'default_about'  => __( "Our global volunteer impact builds empower individuals, families, and community groups to make a lasting difference in the developing world. By participating in this build, you are stepping onto the front lines to help provide secure, clean housing and sustainable community facilities for families in need.", 'awe-charityflow' ),
				'is_active'      => 1,
			),
		);
	}

	/**
	 * Render Frontend Form Shortcode
	 */
	public static function render_form_shortcode() {
		ob_start();

		$all_trips    = self::get_trips();
		$trips        = array_filter( $all_trips, function( $t ) {
			return ! isset( $t['is_active'] ) || 1 === (int) $t['is_active'];
		} );
		if ( empty( $trips ) ) {
			$trips = $all_trips;
		}

		$first_trip        = reset( $trips );
		$default_goal      = ! empty( $first_trip['default_goal'] ) ? $first_trip['default_goal'] : 2000;
		$btn_text          = get_option( 'awe_cf_vol_button_text', __( '🚀 Publish My Fundraising Page', 'awe-charityflow' ) );
		if ( empty( $btn_text ) ) {
			$btn_text = __( '🚀 Publish My Fundraising Page', 'awe-charityflow' );
		}

		$label_color       = get_option( 'awe_cf_vol_label_color', '#1e293b' );
		$placeholder_color = get_option( 'awe_cf_vol_placeholder_color', '#94a3b8' );
		$border_radius     = get_option( 'awe_cf_vol_border_radius', '6' );
		$btn_bg            = get_option( 'awe_cf_vol_btn_bg', '#cb4154' );
		$btn_hover_bg      = get_option( 'awe_cf_vol_btn_hover_bg', '#b91c1c' );
		$btn_text_color    = get_option( 'awe_cf_vol_btn_text_color', '#ffffff' );

		// CRIT-05 FIX: $min_goal and $max_goal were never defined, causing PHP Notices
		// and empty min/max attributes on the goal input — allowing bots to submit
		// arbitrary values. Now derived from admin settings with sane defaults.
		$min_goal = absint( get_option( 'awe_cf_vol_min_goal', 100 ) );
		if ( $min_goal <= 0 ) { $min_goal = 100; }
		$max_goal = absint( get_option( 'awe_cf_vol_max_goal', 50000 ) );
		if ( $max_goal <= $min_goal ) { $max_goal = 50000; }

		// LOW-01 FIX: Inline <style> blocks in shortcode output violate WP.org guidelines
		// (Rule 9) and break CSP headers. Output as wp_add_inline_style() instead,
		// attached to the already-registered awe-cf-frontend stylesheet handle.
		$custom_css = '#aweVolunteerCampaignForm.awe-card-form{border-radius:' . absint( $border_radius ) . 'px;}';
		$custom_css .= '#aweVolunteerCampaignForm .awe-label{color:' . esc_attr( $label_color ) . ' !important;}';
		$custom_css .= '#aweVolunteerCampaignForm .awe-control{border-radius:' . absint( $border_radius ) . 'px !important;}';
		$custom_css .= '#aweVolunteerCampaignForm .awe-control::placeholder{color:' . esc_attr( $placeholder_color ) . ' !important;}';
		$custom_css .= '#aweVolunteerCampaignForm .awe-currency-symbol{background:' . esc_attr( $btn_bg ) . ' !important;color:' . esc_attr( $btn_text_color ) . ' !important;border-color:' . esc_attr( $btn_bg ) . ' !important;}';
		$custom_css .= '#aweVolunteerCampaignForm .awe-btn-submit{background:' . esc_attr( $btn_bg ) . ' !important;border-color:' . esc_attr( $btn_hover_bg ) . ' !important;color:' . esc_attr( $btn_text_color ) . ' !important;border-radius:' . absint( $border_radius ) . 'px !important;transition:all 0.2s ease !important;}';
		$custom_css .= '#aweVolunteerCampaignForm .awe-btn-submit:hover{background:' . esc_attr( $btn_hover_bg ) . ' !important;border-color:' . esc_attr( $btn_hover_bg ) . ' !important;}';
		wp_add_inline_style( 'awe-cf-frontend', $custom_css );
		?>
		<div class="awe-form-container">
			<form id="aweVolunteerCampaignForm" class="awe-card-form" method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'awe_cf_frontend_nonce', 'awe_form_nonce' ); ?>
				
				<!-- Honeypot anti-spam field -->
				<input type="text" name="awe_honey_name" class="awe-hidden-honeypot" style="display:none !important;" tabindex="-1" autocomplete="off">

				<div class="awe-form-group">
					<label class="awe-label"><?php esc_html_e( 'Full Name *', 'awe-charityflow' ); ?></label>
					<input type="text" name="vol_name" class="awe-control" required placeholder="<?php esc_attr_e( 'Full Name', 'awe-charityflow' ); ?>">
				</div>

				<div class="awe-form-group">
					<label class="awe-label"><?php esc_html_e( 'Email Address *', 'awe-charityflow' ); ?></label>
					<input type="email" name="vol_email" class="awe-control" required placeholder="<?php esc_attr_e( 'Email Address', 'awe-charityflow' ); ?>">
				</div>

				<?php 
				$enable_dropdown = ( 'yes' === get_option( 'awe_cf_enable_trip_dropdown', 'no' ) );
				if ( $enable_dropdown ) : 
				?>
				<div class="awe-form-group">
					<label class="awe-label"><?php esc_html_e( 'Trip Destination / Project *', 'awe-charityflow' ); ?></label>
					<select name="vol_trip" id="awe_vol_trip_select" class="awe-control" required>
						<option value="" disabled selected><?php esc_html_e( '— Select Your Trip Destination —', 'awe-charityflow' ); ?></option>
						<?php foreach ( $trips as $trip ) : 
							$label = $trip['title'];
							if ( ! empty( $trip['dates'] ) ) {
								$label .= ' (' . $trip['dates'] . ')';
							}
						?>
							<option value="<?php echo esc_attr( $trip['title'] ); ?>"
							        data-goal="<?php echo esc_attr( $trip['default_goal'] ?? 2000 ); ?>"
							        data-badge="<?php echo esc_attr( $trip['badge'] ?? '' ); ?>"
							        data-dates="<?php echo esc_attr( $trip['dates'] ?? '' ); ?>"
							        data-banner="<?php echo esc_attr( $trip['default_banner'] ?? '' ); ?>"
							        data-about="<?php echo esc_attr( wp_strip_all_tags( $trip['default_about'] ?? '' ) ); ?>">
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<!-- Dynamic Trip Details Preview Card -->
					<div id="awe_vol_trip_info_card" class="awe-selected-trip-card" style="display:none; margin-top:10px; background:#f8fafc; border:1px solid #e2e8f0; border-left:4px solid <?php echo esc_attr( $btn_bg ); ?>; border-radius:8px; padding:12px 14px;">
						<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:6px;">
							<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
								<span id="awe_vol_preview_badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:11.5px; padding:2px 8px; border-radius:12px; font-weight:700;">
									📍 <?php echo esc_html( $first_trip['badge'] ?? 'Global Impact' ); ?>
								</span>
								<span id="awe_vol_preview_dates" style="font-size:12px; color:#475569; font-weight:600;">
									📅 <?php echo esc_html( $first_trip['dates'] ?? 'Fixed Dates' ); ?>
								</span>
							</div>
							<span style="font-size:11px; color:#16a34a; font-weight:700; background:#f0fdf4; border:1px solid #bbf7d0; padding:2px 8px; border-radius:10px;">
								✓ <?php esc_html_e( 'Official Trip Template', 'awe-charityflow' ); ?>
							</span>
						</div>
						<div id="awe_vol_preview_about" style="font-size:12px; color:#475569; line-height:1.5;">
							<?php echo esc_html( wp_trim_words( wp_strip_all_tags( $first_trip['default_about'] ?? '' ), 30, '...' ) ); ?>
						</div>
					</div>
				</div>
				<?php else : ?>
				<div class="awe-form-group">
					<label class="awe-label"><?php esc_html_e( 'Project *', 'awe-charityflow' ); ?></label>
					<input type="text" name="vol_trip" id="awe_vol_trip_input" class="awe-control" required placeholder="<?php esc_attr_e( 'Project Name', 'awe-charityflow' ); ?>">
				</div>
				<?php endif; ?>

				<div class="awe-form-group">
					<label class="awe-label"><?php esc_html_e( 'Fundraising Target Goal ($ USD) *', 'awe-charityflow' ); ?></label>
					<div class="awe-input-prefix-wrap">
						<span class="awe-currency-symbol">$</span>
						<input type="number" id="awe_vol_goal_input" name="vol_goal" class="awe-control" required min="<?php echo esc_attr( $min_goal ); ?>" max="<?php echo esc_attr( $max_goal ); ?>" value="<?php echo esc_attr( $default_goal ); ?>">
					</div>
				</div>

				<!-- 2-Column Row for Avatar & Banner Image Upload (50% each on Desktop, Stacked on Mobile) -->
				<div class="awe-upload-row">
					<div class="awe-upload-col">
						<label class="awe-label">
							<?php esc_html_e( 'Profile Photo', 'awe-charityflow' ); ?>
							<small style="font-weight:normal; color:#64748b;">(<?php esc_html_e( 'Optional', 'awe-charityflow' ); ?>)</small>
						</label>
						<div class="awe-upload-card" id="awe_avatar_upload_box">
							<input type="file" id="awe_vol_avatar_input" name="vol_avatar" accept="image/jpeg,image/png,image/webp" class="awe-file-input-hidden">
							<div class="awe-upload-content" id="awe_avatar_placeholder">
								<div class="awe-upload-icon-box">📷</div>
								<div class="awe-upload-text-group">
									<span class="awe-upload-heading"><?php esc_html_e( 'Choose Profile Photo', 'awe-charityflow' ); ?></span>
									<span class="awe-upload-subtext"><?php esc_html_e( 'JPG, PNG, or WebP (Max 2MB)', 'awe-charityflow' ); ?></span>
								</div>
							</div>
							<div class="awe-upload-preview-wrap" id="awe_avatar_preview" style="display:none;">
								<img id="awe_avatar_preview_img" src="" alt="Avatar Preview" class="awe-preview-thumb">
								<div class="awe-preview-details">
									<span class="awe-preview-file-name" id="awe_avatar_filename"></span>
									<div class="awe-preview-btn-row">
										<button type="button" class="awe-btn-change-file" id="awe_avatar_change_btn">🔄 <?php esc_html_e( 'Change', 'awe-charityflow' ); ?></button>
										<button type="button" class="awe-btn-remove-file" id="awe_avatar_remove_btn">✕ <?php esc_html_e( 'Remove', 'awe-charityflow' ); ?></button>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="awe-upload-col">
						<label class="awe-label">
							<?php esc_html_e( 'Trip Banner Cover Image', 'awe-charityflow' ); ?> 
							<small style="font-weight:normal; color:#64748b;">(<?php esc_html_e( 'Optional', 'awe-charityflow' ); ?>)</small>
						</label>
						<div class="awe-upload-card" id="awe_banner_upload_box">
							<input type="file" id="awe_vol_banner_input" name="vol_banner" accept="image/jpeg,image/png,image/webp" class="awe-file-input-hidden">
							<div class="awe-upload-content" id="awe_banner_placeholder">
								<div class="awe-upload-icon-box">🖼️</div>
								<div class="awe-upload-text-group">
									<span class="awe-upload-heading"><?php esc_html_e( 'Choose Banner Cover', 'awe-charityflow' ); ?></span>
									<span class="awe-upload-subtext"><?php esc_html_e( 'Optional header image (Max 4MB)', 'awe-charityflow' ); ?></span>
								</div>
							</div>
							<div class="awe-upload-preview-wrap" id="awe_banner_preview" style="display:none;">
								<img id="awe_banner_preview_img" src="" alt="Banner Preview" class="awe-preview-thumb">
								<div class="awe-preview-details">
									<span class="awe-preview-file-name" id="awe_banner_filename"></span>
									<div class="awe-preview-btn-row">
										<button type="button" class="awe-btn-change-file" id="awe_banner_change_btn">🔄 <?php esc_html_e( 'Change', 'awe-charityflow' ); ?></button>
										<button type="button" class="awe-btn-remove-file" id="awe_banner_remove_btn">✕ <?php esc_html_e( 'Remove', 'awe-charityflow' ); ?></button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="awe-form-group">
					<label class="awe-label"><?php esc_html_e( 'Your Personal Story & Motivation *', 'awe-charityflow' ); ?></label>
					<textarea name="vol_story" rows="5" class="awe-control" required placeholder="<?php esc_attr_e( 'Share a brief paragraph about why you are joining this trip and asking for support...', 'awe-charityflow' ); ?>"></textarea>
				</div>

				<?php 
				$cf_turnstile_site_key = trim( get_option( 'awe_cf_turnstile_site_key', '' ) );
				if ( ! empty( $cf_turnstile_site_key ) ) : 
				?>
					<div class="awe-form-group awe-turnstile-container" style="margin-bottom:1.25rem;">
						<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $cf_turnstile_site_key ); ?>" data-theme="light"></div>
					</div>
					<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
				<?php endif; ?>

				<div class="awe-form-actions">
					<button type="submit" class="awe-btn awe-btn-primary awe-btn-submit awe-btn-lg" style="width:100%;">
						<?php echo esc_html( $btn_text ); ?>
					</button>
				</div>

				<div class="awe-form-feedback" style="display:none; margin-top:1rem;"></div>
			</form>

			<!-- 1. Celebratory Congratulations Live Campaign Modal -->
			<div id="aweCampaignSuccessModal" class="awe-modal-overlay" style="display:none;">
				<div class="awe-modal-dialog awe-modal-celebrate">
					<button type="button" class="awe-modal-close-btn" aria-label="Close">&times;</button>
					
					<div class="awe-modal-head-celebrate">
						<div class="awe-modal-emoji-badge">🎉</div>
						<h3 class="awe-modal-headline"><?php esc_html_e( 'Congratulations! Your Page is Live!', 'awe-charityflow' ); ?></h3>
						<p class="awe-modal-subheadline"><?php esc_html_e( 'Your peer-to-peer volunteer fundraising campaign is officially published and ready to accept donations.', 'awe-charityflow' ); ?></p>
					</div>

					<div class="awe-modal-inner-body">
						<!-- Campaign Meta Card -->
						<div class="awe-modal-info-card">
							<div class="awe-info-pill">
								<span class="awe-info-label"><?php esc_html_e( 'Volunteer:', 'awe-charityflow' ); ?></span>
								<strong id="aweSuccessVolName" class="awe-info-val">—</strong>
							</div>
							<div class="awe-info-pill">
								<span class="awe-info-label"><?php esc_html_e( 'Trip / Project:', 'awe-charityflow' ); ?></span>
								<strong id="aweSuccessTripName" class="awe-info-val">—</strong>
							</div>
							<div class="awe-info-pill">
								<span class="awe-info-label"><?php esc_html_e( 'Target Goal:', 'awe-charityflow' ); ?></span>
								<strong id="aweSuccessGoalVal" class="awe-info-val" style="color:#16a34a;">—</strong>
							</div>
						</div>

						<!-- Unique Shareable URL Box -->
						<div class="awe-share-link-section">
							<label class="awe-share-heading">🔗 <?php esc_html_e( 'Your Unique Campaign Share Link:', 'awe-charityflow' ); ?></label>
							<div class="awe-share-input-row">
								<input type="text" id="aweSuccessShareUrl" readonly class="awe-control awe-share-input-field" value="">
								<button type="button" id="aweModalCopyLinkBtn" class="awe-btn awe-btn-primary">
									📋 <?php esc_html_e( 'Copy Link', 'awe-charityflow' ); ?>
								</button>
							</div>
							<div id="aweModalCopiedToast" style="display:none; font-size:12.5px; color:#15803d; font-weight:700; margin-top:4px;">
								✓ <?php esc_html_e( 'Link copied to clipboard! Share it with friends & family.', 'awe-charityflow' ); ?>
							</div>
						</div>

						<!-- 1-Click Social Sharing -->
						<div class="awe-social-share-section">
							<label class="awe-share-heading">📢 <?php esc_html_e( 'Share Instantly to Social Media & Circles:', 'awe-charityflow' ); ?></label>
							<div class="awe-social-buttons-grid">
								<a href="#" id="aweSocialWhatsApp" target="_blank" rel="noopener noreferrer" class="awe-social-share-btn awe-social-whatsapp">
									<span>💬</span> WhatsApp
								</a>
								<a href="#" id="aweSocialFacebook" target="_blank" rel="noopener noreferrer" class="awe-social-share-btn awe-social-facebook">
									<span>📘</span> Facebook
								</a>
								<a href="#" id="aweSocialTwitter" target="_blank" rel="noopener noreferrer" class="awe-social-share-btn awe-social-twitter">
									<span>🐦</span> X (Twitter)
								</a>
								<a href="#" id="aweSocialLinkedIn" target="_blank" rel="noopener noreferrer" class="awe-social-share-btn awe-social-linkedin">
									<span>💼</span> LinkedIn
								</a>
							</div>
						</div>

						<!-- Live Tracking Callout & Action Button -->
						<div class="awe-modal-cta-wrap" style="margin-top:1.5rem;">
							<a href="#" id="aweModalViewCampaignBtn" class="awe-btn awe-btn-primary awe-btn-lg" style="width:100%; justify-content:center; text-decoration:none; font-size:1.05rem;">
								🚀 <?php esc_html_e( 'View Live Campaign & Track Donations', 'awe-charityflow' ); ?>
							</a>
						</div>

						<div class="awe-modal-track-hint">
							📈 <strong><?php esc_html_e( 'Live Supporter Tracking:', 'awe-charityflow' ); ?></strong>
							<?php esc_html_e( 'You can visit your campaign page anytime to see your live progress bar, real-time total raised, and encouraging donor messages.', 'awe-charityflow' ); ?>
						</div>
					</div>
				</div>
			</div>

			<!-- 2. Pending Review Moderation Modal -->
			<div id="aweCampaignPendingModal" class="awe-modal-overlay" style="display:none;">
				<div class="awe-modal-dialog">
					<button type="button" class="awe-modal-close-btn" aria-label="Close">&times;</button>
					
					<div class="awe-modal-head-celebrate">
						<div class="awe-modal-emoji-badge" style="background:#fef3c7; color:#b45309;">⏳</div>
						<h3 class="awe-modal-headline"><?php esc_html_e( 'Campaign Submitted for Review', 'awe-charityflow' ); ?></h3>
						<p class="awe-modal-subheadline"><?php esc_html_e( 'Thank you for stepping up to make a global difference!', 'awe-charityflow' ); ?></p>
					</div>

					<div class="awe-modal-inner-body">
						<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:18px; margin-bottom:18px; font-size:14px; color:#334155; line-height:1.6;">
							<p style="margin:0 0 10px 0;">
								<?php esc_html_e( 'Your volunteer campaign has been sent to our leadership team for quick moderation. Once approved, you will receive an official confirmation email at:', 'awe-charityflow' ); ?>
							</p>
							<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:6px; padding:8px 12px; font-weight:700; color:#2563eb; margin-bottom:12px;" id="awePendingEmailDisplay">
								volunteer@example.com
							</div>
							<p style="margin:0 0 6px 0; font-weight:600; color:#1e293b;">
								<?php esc_html_e( 'Your approval email will include:', 'awe-charityflow' ); ?>
							</p>
							<ul style="margin:0; padding-left:20px; font-size:13px; color:#475569;">
								<li><?php esc_html_e( 'Your unique live campaign shareable link', 'awe-charityflow' ); ?></li>
								<li><?php esc_html_e( 'Live donation and supporter comment tracking access', 'awe-charityflow' ); ?></li>
								<li><?php esc_html_e( 'Quick fundraising tips to help you reach your goal', 'awe-charityflow' ); ?></li>
							</ul>
						</div>

						<div class="awe-modal-cta-wrap">
							<button type="button" class="awe-btn awe-btn-primary awe-modal-dismiss-btn" style="width:100%; justify-content:center;">
								👍 <?php esc_html_e( 'Got it, Thank You!', 'awe-charityflow' ); ?>
							</button>
						</div>
					</div>
				</div>
			</div>

		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Handle AJAX Form Submission
	 */
	public static function handle_ajax_submission() {
		// Nonce Check
		$nonce = ! empty( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : ( ! empty( $_POST['awe_form_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['awe_form_nonce'] ) ) : '' );
		if ( ! wp_verify_nonce( $nonce, 'awe_cf_frontend_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security token expired. Please refresh the page and try again.', 'awe-charityflow' ) ), 403 );
			wp_die();
		}

		// Honeypot Check
		// MED-03 FIX: Added explicit wp_die() after wp_send_json_error() for defense-in-depth.
		// Without this, if wp_send_json_error() were filtered to not terminate, code
		// would continue executing after the honeypot check.
		if ( ! empty( $_POST['awe_honey_name'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Spam detected.', 'awe-charityflow' ) ) );
			wp_die();
		}

		// 1. Cloudflare Turnstile / CAPTCHA Protection
		// Safely bypass if not configured to keep legitimate submissions working
		$turnstile_secret = class_exists( 'AWE_CF_Admin_Settings' )
			? AWE_CF_Admin_Settings::get_secret( 'awe_cf_turnstile_secret_key' )
			: trim( (string) get_option( 'awe_cf_turnstile_secret_key', '' ) );
		if ( ! empty( $turnstile_secret ) ) {
			$cf_token = ! empty( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
			if ( empty( $cf_token ) ) {
				wp_send_json_error( array( 'message' => __( 'Please complete the Cloudflare security verification.', 'awe-charityflow' ) ), 400 );
				wp_die();
			}

			$client_ip = class_exists( 'AWE_CF_Secure_Checkout' ) ? AWE_CF_Secure_Checkout::get_client_ip() : ( $_SERVER['REMOTE_ADDR'] ?? '' );
			$verify_response = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
				'timeout' => 5,
				'body'    => array(
					'secret'   => $turnstile_secret,
					'response' => $cf_token,
					'remoteip' => $client_ip,
				),
			) );

			if ( is_wp_error( $verify_response ) ) {
				wp_send_json_error( array( 'message' => __( 'Security verification service unavailable. Please try again.', 'awe-charityflow' ) ), 400 );
				wp_die();
			}

			$verify_body = json_decode( wp_remote_retrieve_body( $verify_response ), true );
			if ( empty( $verify_body['success'] ) ) {
				wp_send_json_error( array( 'message' => __( 'Security verification failed. Please try again.', 'awe-charityflow' ) ), 400 );
				wp_die();
			}
		}

		// 2. Stronger Per-IP Rate Limiting (max 3 submissions per 10 minutes per IP) with fail-closed GET_LOCK()
		// MED-04 FIX: Rate limit and global quota checks now happen BEFORE any file I/O.
		// Previously, media_handle_upload() (disk write) ran before rate limiting, allowing
		// bots that bypass Turnstile to fill server disk with uploads.
		if ( class_exists( 'AWE_CF_Secure_Checkout' ) ) {
			$rl = AWE_CF_Secure_Checkout::check_rate_limit( 3, 600, 'campaign_submit' );
			if ( is_wp_error( $rl ) ) {
				wp_send_json_error( array( 'message' => $rl->get_error_message() ), 429 );
				wp_die();
			}

			// 3. Reasonable Global Submission Quota (max 30 submissions per hour globally) with fail-closed GET_LOCK()
			$quota = AWE_CF_Secure_Checkout::check_global_quota( 30, 3600, 'campaign_global' );
			if ( is_wp_error( $quota ) ) {
				wp_send_json_error( array( 'message' => $quota->get_error_message() ), 429 );
				wp_die();
			}
		}

		$name   = isset( $_POST['vol_name'] ) ? sanitize_text_field( wp_unslash( $_POST['vol_name'] ) ) : '';
		$email  = isset( $_POST['vol_email'] ) ? sanitize_email( wp_unslash( $_POST['vol_email'] ) ) : '';
		$trip   = isset( $_POST['vol_trip'] ) ? sanitize_text_field( wp_unslash( $_POST['vol_trip'] ) ) : '';
		$goal   = isset( $_POST['vol_goal'] ) ? absint( $_POST['vol_goal'] ) : 2000;
		$story  = isset( $_POST['vol_story'] ) ? wp_kses_post( wp_unslash( $_POST['vol_story'] ) ) : '';

		// Server-side goal bounds validation
		$min_goal = absint( get_option( 'awe_cf_vol_min_goal', 100 ) );
		if ( $min_goal <= 0 ) {
			$min_goal = 100;
		}
		$max_goal = absint( get_option( 'awe_cf_vol_max_goal', 50000 ) );
		if ( $max_goal <= $min_goal ) {
			$max_goal = 50000;
		}
		if ( $goal < $min_goal || $goal > $max_goal ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						__( 'Target goal must be between $%1$s and $%2$s USD.', 'awe-charityflow' ),
						number_format( $min_goal ),
						number_format( $max_goal )
					),
				),
				422
			);
			wp_die();
		}

		// Validate vol_trip: if dropdown mode is enabled, enforce known trip whitelist.
		// If text input mode is enabled, accept any user-defined project name.
		$enable_dropdown = ( 'yes' === get_option( 'awe_cf_enable_trip_dropdown', 'no' ) );
		if ( $enable_dropdown && ! empty( $trip ) ) {
			$known_trips = self::get_trips();
			$valid_trip  = false;
			foreach ( $known_trips as $kt ) {
				if ( isset( $kt['title'] ) && strcasecmp( trim( $kt['title'] ), trim( $trip ) ) === 0 ) {
					$valid_trip = true;
					break;
				}
			}
			if ( ! $valid_trip && ! empty( $known_trips ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid trip selection. Please choose a valid trip destination.', 'awe-charityflow' ) ), 422 );
				wp_die();
			}
		}
		if ( empty( $trip ) ) {
			$trip = __( 'Community Build Project', 'awe-charityflow' );
		}

		if ( empty( $name ) || empty( $email ) || empty( $story ) ) {
			wp_send_json_error( array( 'message' => __( 'Please fill in all required fields.', 'awe-charityflow' ) ) );
			wp_die();
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		// Handle Avatar Upload
		$avatar_url           = '';
		$avatar_attachment_id = 0;
		if ( ! empty( $_FILES['vol_avatar']['name'] ) ) {
			if ( ! isset( $_FILES['vol_avatar']['error'] ) || UPLOAD_ERR_OK !== (int) $_FILES['vol_avatar']['error'] ) {
				wp_send_json_error( array( 'message' => __( 'Avatar upload failed. Please try again.', 'awe-charityflow' ) ) );
				wp_die();
			}
			$max_bytes = 2 * 1024 * 1024; // 2MB
			if ( ! empty( $_FILES['vol_avatar']['size'] ) && $_FILES['vol_avatar']['size'] > $max_bytes ) {
				wp_send_json_error( array( 'message' => __( 'Avatar image exceeds the 2MB size limit.', 'awe-charityflow' ) ) );
				wp_die();
			}

			// CRIT-C FIX: Use wp_check_filetype_and_ext() instead of wp_check_filetype().
			// wp_check_filetype() only checks the file extension — a PHP or EXE file renamed
			// to .jpg would pass the old check. wp_check_filetype_and_ext() inspects the
			// actual file content (via finfo/getimagesize) and rejects mismatched MIME types.
			// Reference: https://developer.wordpress.org/reference/functions/wp_check_filetype_and_ext/
			$avatar_tmp  = isset( $_FILES['vol_avatar']['tmp_name'] ) ? $_FILES['vol_avatar']['tmp_name'] : '';
			$avatar_name = sanitize_file_name( wp_unslash( $_FILES['vol_avatar']['name'] ) );
			$file_check  = wp_check_filetype_and_ext( $avatar_tmp, $avatar_name );
			$allowed     = array( 'image/jpeg', 'image/png', 'image/webp' );
			if ( empty( $file_check['type'] ) || ! in_array( $file_check['type'], $allowed, true ) ) {
				wp_send_json_error( array( 'message' => __( 'Only JPG, PNG, and WebP images are allowed for avatars.', 'awe-charityflow' ) ) );
				wp_die();
			}

			$avatar_attachment_id = media_handle_upload( 'vol_avatar', 0 );
			if ( ! is_wp_error( $avatar_attachment_id ) ) {
				$avatar_url = wp_get_attachment_url( $avatar_attachment_id );
			}
		}

		// Handle Optional Banner Cover Upload
		$banner_url           = '';
		$banner_attachment_id = 0;
		if ( ! empty( $_FILES['vol_banner']['name'] ) ) {
			if ( ! isset( $_FILES['vol_banner']['error'] ) || UPLOAD_ERR_OK !== (int) $_FILES['vol_banner']['error'] ) {
				wp_send_json_error( array( 'message' => __( 'Banner upload failed. Please try again.', 'awe-charityflow' ) ) );
				wp_die();
			}
			$max_bytes = 4 * 1024 * 1024; // 4MB
			if ( ! empty( $_FILES['vol_banner']['size'] ) && $_FILES['vol_banner']['size'] > $max_bytes ) {
				wp_send_json_error( array( 'message' => __( 'Banner image exceeds the 4MB size limit.', 'awe-charityflow' ) ) );
				wp_die();
			}

			// CRIT-C FIX: Use wp_check_filetype_and_ext() for real MIME type inspection.
			// Prevents uploading malicious files (e.g. PHP shells) with an image extension.
			$banner_tmp  = isset( $_FILES['vol_banner']['tmp_name'] ) ? $_FILES['vol_banner']['tmp_name'] : '';
			$banner_name = sanitize_file_name( wp_unslash( $_FILES['vol_banner']['name'] ) );
			$file_check  = wp_check_filetype_and_ext( $banner_tmp, $banner_name );
			$allowed     = array( 'image/jpeg', 'image/png', 'image/webp' );
			if ( empty( $file_check['type'] ) || ! in_array( $file_check['type'], $allowed, true ) ) {
				wp_send_json_error( array( 'message' => __( 'Only JPG, PNG, and WebP images are allowed for banners.', 'awe-charityflow' ) ) );
				wp_die();
			}

			$banner_attachment_id = media_handle_upload( 'vol_banner', 0 );
			if ( ! is_wp_error( $banner_attachment_id ) ) {
				$banner_url = wp_get_attachment_url( $banner_attachment_id );
			}
		}

		// Find trip configurations (default description, badge, dates, default banner)
		$all_trips      = self::get_trips();
		$trip_about     = '';
		$trip_badge     = '';
		$trip_dates     = '';
		$default_banner = '';

		foreach ( $all_trips as $t ) {
			if ( strcasecmp( trim( $t['title'] ), trim( $trip ) ) === 0 || false !== stripos( $trip, $t['title'] ) ) {
				$trip_about     = $t['default_about'] ?? '';
				$trip_badge     = $t['badge'] ?? '';
				$trip_dates     = $t['dates'] ?? '';
				$default_banner = $t['default_banner'] ?? '';
				break;
			}
		}

		// Fallback badge if not found
		if ( empty( $trip_badge ) ) {
			if ( false !== stripos( $trip, 'México' ) || false !== stripos( $trip, 'Mexico' ) ) {
				$trip_badge = 'San Cristóbal, México';
			} elseif ( false !== stripos( $trip, 'Perú' ) || false !== stripos( $trip, 'Peru' ) ) {
				$trip_badge = 'The Amazon, Perú';
			} elseif ( false !== stripos( $trip, 'Romania' ) ) {
				$trip_badge = 'Comanesti, Romania';
			} else {
				$trip_badge = 'Global Impact';
			}
		}

		// Fallback project description if empty
		if ( empty( $trip_about ) ) {
			$trip_about = __( 'Join our international volunteer impact team to help build safe housing, clean water systems, and sustainable community infrastructure for families in need.', 'awe-charityflow' );
		}

		// Cover image: user uploaded banner or trip default fallback
		$cover_url = ! empty( $banner_url ) ? $banner_url : $default_banner;

		// Auto approval setting (Default: pending or publish)
		$post_status = get_option( 'awe_cf_auto_approve_campaigns', 'pending' );

		$post_data = array(
			'post_title'   => $name,
			'post_content' => $trip_about, // Official Project Description / About the Trip
			'post_status'  => $post_status,
			'post_type'    => 'awe_campaign',
		);

		// Concurrency Protection: Acquire Named MySQL Lock for this Campaign Submission
		// Every required lock must fail closed. If GET_LOCK() fails or times out, immediately abort!
		$client_ip     = class_exists( 'AWE_CF_Secure_Checkout' ) ? AWE_CF_Secure_Checkout::get_client_ip() : ( $_SERVER['REMOTE_ADDR'] ?? '' );
		$camp_sub_lock = 'camp_sub_' . md5( $email . '_' . $client_ip );
		if ( class_exists( 'AWE_CF_Secure_Checkout' ) && ! AWE_CF_Secure_Checkout::acquire_lock( $camp_sub_lock, 10 ) ) {
			if ( $avatar_attachment_id > 0 && ! is_wp_error( $avatar_attachment_id ) ) {
				wp_delete_attachment( $avatar_attachment_id, true );
			}
			if ( $banner_attachment_id > 0 && ! is_wp_error( $banner_attachment_id ) ) {
				wp_delete_attachment( $banner_attachment_id, true );
			}
			wp_send_json_error( array( 'message' => __( 'Server is busy processing submissions. Please wait a moment and try again.', 'awe-charityflow' ) ), 429 );
		}

		try {
			$post_id = wp_insert_post( $post_data );

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				if ( class_exists( 'AWE_CF_Secure_Checkout' ) ) {
					AWE_CF_Secure_Checkout::release_lock( $camp_sub_lock );
				}
				if ( $avatar_attachment_id > 0 && ! is_wp_error( $avatar_attachment_id ) ) {
					wp_delete_attachment( $avatar_attachment_id, true );
				}
				if ( $banner_attachment_id > 0 && ! is_wp_error( $banner_attachment_id ) ) {
					wp_delete_attachment( $banner_attachment_id, true );
				}
				wp_send_json_error( array( 'message' => __( 'Could not create campaign. Please try again.', 'awe-charityflow' ) ) );
			}

			// Save Campaign Meta
			update_post_meta( $post_id, '_awe_volunteer_name', $name );
			update_post_meta( $post_id, '_awe_volunteer_email', $email );
			update_post_meta( $post_id, '_awe_country_badge', $trip_badge );
			update_post_meta( $post_id, '_awe_trip_title', $trip );
			update_post_meta( $post_id, '_awe_trip_dates', $trip_dates );
			update_post_meta( $post_id, '_awe_target_goal', $goal );
			update_post_meta( $post_id, '_awe_raised_amount', 0 );
			update_post_meta( $post_id, '_awe_preset_amounts', '25, 50, 100, 250, 500' );
			update_post_meta( $post_id, '_awe_volunteer_story', $story ); // Personal story in meta
			if ( $avatar_url ) {
				update_post_meta( $post_id, '_awe_avatar_url', $avatar_url );
			}
			if ( $cover_url ) {
				update_post_meta( $post_id, '_awe_cover_url', $cover_url );
			}

			// Attach thumbnail if avatar or banner uploaded
			if ( ! empty( $avatar_attachment_id ) && ! is_wp_error( $avatar_attachment_id ) ) {
				set_post_thumbnail( $post_id, $avatar_attachment_id );
			} elseif ( ! empty( $banner_attachment_id ) && ! is_wp_error( $banner_attachment_id ) ) {
				set_post_thumbnail( $post_id, $banner_attachment_id );
			}

			// Consume global submission quota ONLY after campaign is accepted/created
			if ( class_exists( 'AWE_CF_Secure_Checkout' ) ) {
				AWE_CF_Secure_Checkout::consume_global_quota( 3600, 'campaign_global' );
			}

			if ( class_exists( 'AWE_CF_Secure_Checkout' ) ) {
				AWE_CF_Secure_Checkout::release_lock( $camp_sub_lock );
			}
		} catch ( Throwable $t ) {
			if ( class_exists( 'AWE_CF_Secure_Checkout' ) ) {
				AWE_CF_Secure_Checkout::release_lock( $camp_sub_lock );
			}
			wp_send_json_error( array( 'message' => __( 'Campaign submission could not be completed. Please try again.', 'awe-charityflow' ) ) );
		}

		// Trigger Email Notification to Admin & Volunteer
		do_action( 'awe_cf_volunteer_campaign_created', $post_id, $name, $email, $trip, $goal );

		if ( 'pending' === $post_status ) {
			wp_send_json_success( array(
				'isPending'   => true,
				'name'        => $name,
				'email'       => $email,
				'trip'        => $trip,
				'goal'        => '$' . number_format( $goal ),
				'message'     => __( '🎉 Thank you! Your volunteer campaign has been submitted for review.', 'awe-charityflow' ),
			) );
		} else {
			$campaign_url = get_permalink( $post_id );
			$share_msg    = sprintf( __( 'Hi! I am raising funds for the %s volunteer trip. Please support my fundraising goal: %s', 'awe-charityflow' ), $trip, $campaign_url );
			
			wp_send_json_success( array(
				'isPending'    => false,
				'name'         => $name,
				'email'        => $email,
				'trip'         => $trip,
				'goal'         => '$' . number_format( $goal ),
				'campaignUrl'  => $campaign_url,
				'whatsappUrl'  => 'https://api.whatsapp.com/send?text=' . rawurlencode( $share_msg ),
				'facebookUrl'  => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $campaign_url ),
				'twitterUrl'   => 'https://twitter.com/intent/tweet?text=' . rawurlencode( sprintf( __( 'I am raising funds for %s! Support my campaign here:', 'awe-charityflow' ), $trip ) ) . '&url=' . rawurlencode( $campaign_url ),
				'linkedinUrl'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $campaign_url ),
				'message'      => __( '🎉 Congratulations! Your campaign is live!', 'awe-charityflow' ),
			) );
		}
	}
}
}

