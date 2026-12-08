<?php
/**
 * Admin Settings Hub View - Full Width & Clean Vertical Sidebar Navigation
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap awe-admin-wrap awe-settings-hub-wrap">
	
	<!-- Top Executive Header -->
	<div class="awe-admin-header-flex" style="margin-bottom:20px; padding-bottom:16px; border-bottom:1px solid #cbd5e1;">
		<div>
			<h1 style="font-size:24px; font-weight:800; color:#0f172a; margin:0 0 4px 0; display:flex; align-items:center; gap:10px;">
				<span>❤️</span> <?php esc_html_e( 'AWE CharityFlow Pro V4 – Settings Hub', 'awe-charityflow' ); ?> 
				<span class="awe-version-tag">v<?php echo esc_html( AWE_CF_VERSION ); ?></span>
			</h1>
			<p class="awe-subtitle" style="margin:0; color:#64748b; font-size:13.5px;">
				<?php esc_html_e( 'Enterprise Non-Profit Peer-to-Peer Fundraising, Payments & Elementor Engine', 'awe-charityflow' ); ?>
			</p>
		</div>
		<div class="awe-header-actions" style="display:flex; gap:8px;">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=awe-charityflow' ) ); ?>" class="button button-secondary" style="font-weight:600;">
				📊 <?php esc_html_e( 'Analytics Dashboard', 'awe-charityflow' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_campaign' ) ); ?>" class="button button-secondary" style="font-weight:600;">
				👥 <?php esc_html_e( 'All Campaigns', 'awe-charityflow' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_donation' ) ); ?>" class="button button-secondary" style="font-weight:600;">
				🧾 <?php esc_html_e( 'Transactions', 'awe-charityflow' ); ?>
			</a>
		</div>
	</div>

	<!-- Master 2-Panel Layout: Vertical Sidebar Menu + Full-Width Content Pane -->
	<div class="awe-settings-master-layout">
		
		<!-- LEFT SIDEBAR NAVIGATION MENU -->
		<aside class="awe-settings-sidebar-nav">
			<div class="awe-sidebar-nav-header">
				<span class="awe-sidebar-nav-title"><?php esc_html_e( 'SETTINGS NAVIGATION', 'awe-charityflow' ); ?></span>
			</div>
			
			<nav class="awe-sidebar-nav-menu">
				<a href="?page=awe-charityflow-settings&tab=general" class="awe-nav-item <?php echo ( $current_tab === 'general' ) ? 'active' : ''; ?>">
					<span class="awe-nav-icon">⚙️</span>
					<div class="awe-nav-info">
						<span class="awe-nav-label"><?php esc_html_e( 'General & Tax ID', 'awe-charityflow' ); ?></span>
						<span class="awe-nav-sub"><?php esc_html_e( '501(c)(3) tax ID, currency, emails', 'awe-charityflow' ); ?></span>
					</div>
				</a>

				<a href="?page=awe-charityflow-settings&tab=gateways" class="awe-nav-item <?php echo ( $current_tab === 'gateways' ) ? 'active' : ''; ?>">
					<span class="awe-nav-icon">💳</span>
					<div class="awe-nav-info">
						<span class="awe-nav-label"><?php esc_html_e( 'Stripe & PayPal Gateways', 'awe-charityflow' ); ?></span>
						<span class="awe-nav-sub"><?php esc_html_e( 'Live/Test mode, API credentials', 'awe-charityflow' ); ?></span>
					</div>
				</a>

				<a href="?page=awe-charityflow-settings&tab=smtp" class="awe-nav-item <?php echo ( $current_tab === 'smtp' ) ? 'active' : ''; ?>">
					<span class="awe-nav-icon">✉️</span>
					<div class="awe-nav-info">
						<span class="awe-nav-label"><?php esc_html_e( 'Microsoft 365 / SMTP Mailer', 'awe-charityflow' ); ?></span>
						<span class="awe-nav-sub"><?php esc_html_e( '100% inbox delivery & diagnostics', 'awe-charityflow' ); ?></span>
					</div>
				</a>

				<a href="?page=awe-charityflow-settings&tab=form_builder" class="awe-nav-item <?php echo ( $current_tab === 'form_builder' ) ? 'active' : ''; ?>">
					<span class="awe-nav-icon">📝</span>
					<div class="awe-nav-info">
						<span class="awe-nav-label"><?php esc_html_e( 'Volunteer Form & Trips', 'awe-charityflow' ); ?></span>
						<span class="awe-nav-sub"><?php esc_html_e( 'Trip destinations & live preview', 'awe-charityflow' ); ?></span>
					</div>
				</a>

				<a href="?page=awe-charityflow-settings&tab=shortcodes" class="awe-nav-item <?php echo ( $current_tab === 'shortcodes' ) ? 'active' : ''; ?>">
					<span class="awe-nav-icon">🎯</span>
					<div class="awe-nav-info">
						<span class="awe-nav-label"><?php esc_html_e( 'Elementor Loop & Tags Guide', 'awe-charityflow' ); ?></span>
						<span class="awe-nav-sub"><?php esc_html_e( 'Loop grid queries & dynamic tags', 'awe-charityflow' ); ?></span>
					</div>
				</a>

				<a href="?page=awe-charityflow-settings&tab=donate_form" class="awe-nav-item <?php echo ( $current_tab === 'donate_form' ) ? 'active' : ''; ?>">
					<span class="awe-nav-icon">💖</span>
					<div class="awe-nav-info">
						<span class="awe-nav-label"><?php esc_html_e( 'Donate Form', 'awe-charityflow' ); ?></span>
						<span class="awe-nav-sub"><?php esc_html_e( 'Global donate & Stripe settings', 'awe-charityflow' ); ?></span>
					</div>
				</a>
			</nav>

			<!-- Sidebar Quick Access Links -->
			<div class="awe-sidebar-quick-links">
				<span class="awe-sidebar-quick-title"><?php esc_html_e( '⚡ QUICK ACCESS', 'awe-charityflow' ); ?></span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=awe-charityflow' ) ); ?>" class="awe-quick-link-btn">
					📊 <?php esc_html_e( 'Analytics Dashboard', 'awe-charityflow' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_campaign' ) ); ?>" class="awe-quick-link-btn">
					👥 <?php esc_html_e( 'All Campaigns', 'awe-charityflow' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_donation' ) ); ?>" class="awe-quick-link-btn">
					🧾 <?php esc_html_e( 'All Transactions', 'awe-charityflow' ); ?>
				</a>
			</div>

			<!-- Lead Platform Architect & Engineering Support -->
			<div class="awe-sidebar-dev-card" style="margin-top:16px; background:linear-gradient(145deg, #0f172a, #1e293b); border-radius:10px; padding:15px 14px; color:#ffffff; box-shadow:0 3px 10px rgba(15,23,42,0.12); border:1px solid #334155;">
				<div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
					<span style="font-size:16px;">🛠️</span>
					<strong style="font-size:11px; text-transform:uppercase; letter-spacing:0.6px; color:#38bdf8;">Platform Architect & Lead Dev</strong>
				</div>
				<p style="margin:0 0 10px; font-size:12px; line-height:1.45; color:#cbd5e1;">
					Custom engineered & built for WordPress non-profits by <strong>Akash</strong> (Lead WordPress & Platform Architect).
				</p>
				<div style="display:flex; flex-direction:column; gap:6px;">
					<a href="mailto:abuabdullahakash@gmail.com" style="display:flex; align-items:center; gap:6px; background:rgba(255,255,255,0.08); color:#f8fafc; padding:7px 10px; border-radius:6px; font-size:11.5px; text-decoration:none; font-weight:600; border:1px solid rgba(255,255,255,0.12); transition:all 0.15s ease;">
						<span>✉️</span>
						<span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">abuabdullahakash@gmail.com</span>
					</a>
					<a href="https://www.linkedin.com/in/akash-wpexpert" target="_blank" rel="noopener noreferrer" style="display:flex; align-items:center; gap:6px; background:rgba(14,165,233,0.15); color:#38bdf8; padding:7px 10px; border-radius:6px; font-size:11.5px; text-decoration:none; font-weight:600; border:1px solid rgba(56,189,248,0.3); transition:all 0.15s ease;">
						<span>🌐</span>
						<span>LinkedIn: akash-wpexpert</span>
					</a>
				</div>
				<span style="display:block; margin-top:9px; font-size:10.5px; color:#94a3b8; line-height:1.35;">
					Direct support for custom features, theme updates & core engine extensions.
				</span>
			</div>
		</aside>

		<!-- RIGHT MAIN CONTENT WORKSPACE -->
		<main class="awe-settings-main-pane">
			
			<!-- TAB 1: GENERAL & TAX SETTINGS -->
			<?php if ( 'general' === $current_tab ) : ?>
				<div style="margin-bottom:20px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">
					<h2 style="margin:0 0 4px 0; font-size:20px; color:#0f172a; display:flex; align-items:center; gap:8px;">
						<span>⚙️</span> <?php esc_html_e( 'General & Non-Profit Organization Settings', 'awe-charityflow' ); ?>
					</h2>
					<p style="margin:0; color:#64748b; font-size:13.5px;">
						<?php esc_html_e( 'Configure your 501(c)(3) tax identification, base donation currency, and admin notification alerts.', 'awe-charityflow' ); ?>
					</p>
				</div>

				<form method="post" action="options.php">
					<?php
					settings_fields( 'awe_cf_settings_general' );
					do_settings_sections( 'awe_cf_settings_general' );
					?>
					<table class="form-table" style="margin-top:0;">
						<tr>
							<th scope="row" style="width:240px;"><?php esc_html_e( 'Federal TAX ID (501(c)(3)):', 'awe-charityflow' ); ?></th>
							<td>
								<input type="text" name="awe_cf_tax_id" value="<?php echo esc_attr( get_option( 'awe_cf_tax_id', '' ) ); ?>" class="regular-text" style="padding:6px 10px;" placeholder="XX-XXXXXXX">
								<p class="description"><?php esc_html_e( 'Printed on all official tax deduction receipts generated for donors.', 'awe-charityflow' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Currency Symbol:', 'awe-charityflow' ); ?></th>
							<td>
								<input type="text" name="awe_cf_currency_symbol" value="<?php echo esc_attr( get_option( 'awe_cf_currency_symbol', '$' ) ); ?>" class="small-text" style="padding:6px 10px; font-weight:700;">
								<p class="description"><?php esc_html_e( 'Currency symbol displayed across checkout, cards, and tax receipts (e.g. $, £, €).', 'awe-charityflow' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Admin Notification Email:', 'awe-charityflow' ); ?></th>
							<td>
								<input type="email" name="awe_cf_notification_email" value="<?php echo esc_attr( get_option( 'awe_cf_notification_email', get_option( 'admin_email' ) ) ); ?>" class="regular-text" style="padding:6px 10px;">
								<p class="description"><?php esc_html_e( 'Where new volunteer campaign alerts and donation notifications are delivered.', 'awe-charityflow' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Dedicated Secure Checkout Page:', 'awe-charityflow' ); ?></th>
							<td>
								<?php wp_dropdown_pages( array( 'name' => 'awe_cf_checkout_page_id', 'selected' => absint( get_option( 'awe_cf_checkout_page_id' ) ), 'show_option_none' => __( '-- Select Checkout Page --', 'awe-charityflow' ) ) ); ?>
								<p class="description">
									<?php esc_html_e( 'Page with the [awe_secure_checkout] shortcode for processing hosted Stripe & PayPal donations.', 'awe-charityflow' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Volunteer Submission Moderation:', 'awe-charityflow' ); ?></th>
							<td>
								<select name="awe_cf_auto_approve_campaigns" style="padding:6px 10px;">
									<option value="pending" <?php selected( get_option( 'awe_cf_auto_approve_campaigns', 'pending' ), 'pending' ); ?>><?php esc_html_e( '⏳ Hold for Admin Approval (Recommended)', 'awe-charityflow' ); ?></option>
									<option value="publish" <?php selected( get_option( 'awe_cf_auto_approve_campaigns', 'pending' ), 'publish' ); ?>><?php esc_html_e( '🚀 Auto-Publish Campaign Instantly', 'awe-charityflow' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( 'Held submissions appear in CharityFlow > All Campaigns with a 1-click Quick Approve action.', 'awe-charityflow' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Cloudflare Turnstile Site Key:', 'awe-charityflow' ); ?></th>
							<td>
								<input type="text" name="awe_cf_turnstile_site_key" value="<?php echo esc_attr( get_option( 'awe_cf_turnstile_site_key', '' ) ); ?>" class="regular-text" style="padding:6px 10px;" placeholder="0x4AAAAAA...">
								<p class="description"><?php esc_html_e( 'Optional. Cloudflare Turnstile public site key to protect volunteer campaign submission forms against automated bots.', 'awe-charityflow' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Cloudflare Turnstile Secret Key:', 'awe-charityflow' ); ?></th>
							<td>
								<?php $has_ts_secret = '' !== AWE_CF_Admin_Settings::get_secret( 'awe_cf_turnstile_secret_key' ); ?>
								<input type="password" name="awe_cf_turnstile_secret_key" value="" class="regular-text" autocomplete="new-password" style="padding:6px 10px;" placeholder="<?php echo esc_attr( $has_ts_secret ? __( 'Saved securely (encrypted) — leave blank to keep current', 'awe-charityflow' ) : '0x4AAAAAA...' ); ?>">
								<p class="description"><?php esc_html_e( 'Optional. Cloudflare Turnstile secret key for server-side verification.', 'awe-charityflow' ); ?></p>
							</td>
						</tr>
					</table>
					
					<div style="margin-top:20px; padding-top:16px; border-top:1px solid #e2e8f0;">
						<?php submit_button( __( '💾 Save General Settings', 'awe-charityflow' ), 'primary button-hero', 'submit', false ); ?>
					</div>
				</form>

			<!-- TAB 2: PAYMENT GATEWAYS -->
			<?php elseif ( 'gateways' === $current_tab ) : ?>
				<?php
				$payment_mode   = get_option( 'awe_cf_payment_mode', 'test' );
				$stripe_pub_key = get_option( 'awe_cf_stripe_publishable_key', '' );
				$paypal_id      = get_option( 'awe_cf_paypal_client_id', '' );
				?>
				
				<div style="margin-bottom:20px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">
					<h2 style="margin:0 0 4px 0; font-size:20px; color:#0f172a; display:flex; align-items:center; gap:8px;">
						<span>💳</span> <?php esc_html_e( 'Stripe & PayPal Payment Gateways', 'awe-charityflow' ); ?>
					</h2>
					<p style="margin:0; color:#64748b; font-size:13.5px;">
						<?php esc_html_e( 'Manage live and sandbox payment processing for Credit Cards, Apple Pay, Google Pay, and PayPal.', 'awe-charityflow' ); ?>
					</p>
				</div>

				<!-- Mode Banner -->
				<?php if ( 'test' === $payment_mode ) : ?>
				<div style="background:#fef9c3; border:1px solid #f59e0b; border-radius:8px; padding:14px 18px; margin-bottom:24px; display:flex; align-items:center; gap:12px;">
					<span style="font-size:1.5rem;">🧪</span>
					<div>
						<strong style="color:#92400e; font-size:14px;"><?php esc_html_e( 'TEST / DEMO MODE ACTIVE — No real financial charges occur', 'awe-charityflow' ); ?></strong>
						<p style="margin:2px 0 0 0; color:#78350f; font-size:13px;"><?php esc_html_e( 'Donations are simulated and recorded safely for demonstration. Switch to Live Mode below when ready to accept real donor gifts.', 'awe-charityflow' ); ?></p>
					</div>
				</div>
				<?php else : ?>
				<div style="background:#ecfdf5; border:1px solid #10b981; border-radius:8px; padding:14px 18px; margin-bottom:24px; display:flex; align-items:center; gap:12px;">
					<span style="font-size:1.5rem;">✅</span>
					<div>
						<strong style="color:#065f46; font-size:14px;"><?php esc_html_e( 'LIVE PRODUCTION MODE ACTIVE — Real payments are being processed', 'awe-charityflow' ); ?></strong>
						<p style="margin:2px 0 0 0; color:#047857; font-size:13px;"><?php esc_html_e( 'Real card & PayPal transactions are authenticated and processed via live endpoints.', 'awe-charityflow' ); ?></p>
					</div>
				</div>
				<?php endif; ?>

				<form method="post" action="options.php">
					<?php
					settings_fields( 'awe_cf_settings_gateways' );
					do_settings_sections( 'awe_cf_settings_gateways' );
					?>

					<!-- Processing Mode -->
					<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px 20px; margin-bottom:24px;">
						<h3 style="margin:0 0 10px 0; font-size:15px; color:#1e293b;">🔀 <?php esc_html_e( 'Active Processing Environment', 'awe-charityflow' ); ?></h3>
						<div style="display:flex; gap:30px; align-items:center;">
							<label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:14px;">
								<input type="radio" name="awe_cf_payment_mode" value="test" <?php checked( $payment_mode, 'test' ); ?>>
								<span>🧪 <strong><?php esc_html_e( 'Test / Demo Simulation Mode', 'awe-charityflow' ); ?></strong></span>
							</label>
							<label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:14px;">
								<input type="radio" name="awe_cf_payment_mode" value="live" <?php checked( $payment_mode, 'live' ); ?>>
								<span>💳 <strong><?php esc_html_e( 'Live Production Gateway Mode', 'awe-charityflow' ); ?></strong></span>
							</label>
						</div>
					</div>

					<!-- Stripe Settings -->
					<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px 20px; margin-bottom:24px;">
						<h3 style="margin:0 0 6px 0; font-size:15px; color:#1e293b; display:flex; justify-content:space-between; align-items:center;">
							<span>💳 <?php esc_html_e( 'Stripe Checkout & Elements Configuration', 'awe-charityflow' ); ?></span>
							<a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener noreferrer" class="button button-small" style="font-size:11px;">
								🔑 <?php esc_html_e( 'Get Stripe API Keys', 'awe-charityflow' ); ?> ↗
							</a>
						</h3>
						<table class="form-table" style="margin-top:0;">
							<tr>
								<th scope="row" style="width:220px;"><?php esc_html_e( 'Stripe Publishable Key:', 'awe-charityflow' ); ?></th>
								<td>
									<input type="text" name="awe_cf_stripe_publishable_key" value="<?php echo esc_attr( $stripe_pub_key ); ?>" class="large-text" placeholder="pk_live_... (or pk_test_...)" style="padding:6px 10px;">
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Stripe Secret Key:', 'awe-charityflow' ); ?></th>
								<td>
									<?php $has_stripe_secret = '' !== AWE_CF_Admin_Settings::get_secret( 'awe_cf_stripe_secret_key' ); ?>
									<input type="password" name="awe_cf_stripe_secret_key" value="" class="large-text" autocomplete="new-password" placeholder="<?php echo esc_attr( $has_stripe_secret ? __( 'Saved securely (encrypted) — leave blank to keep current', 'awe-charityflow' ) : 'sk_live_... (keep private!)' ); ?>" style="padding:6px 10px;">
								</td>
							</tr>
						</table>
					</div>

					<!-- PayPal Settings -->
					<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px 20px; margin-bottom:24px;">
						<h3 style="margin:0 0 6px 0; font-size:15px; color:#1e293b; display:flex; justify-content:space-between; align-items:center;">
							<span>🅿️ <?php esc_html_e( 'PayPal Smart Buttons & Portal Configuration', 'awe-charityflow' ); ?></span>
							<a href="https://developer.paypal.com/dashboard/applications" target="_blank" rel="noopener noreferrer" class="button button-small" style="font-size:11px;">
								🔑 <?php esc_html_e( 'Get PayPal Client ID', 'awe-charityflow' ); ?> ↗
							</a>
						</h3>
						<table class="form-table" style="margin-top:0;">
							<tr>
								<th scope="row" style="width:220px;"><?php esc_html_e( 'PayPal Client ID:', 'awe-charityflow' ); ?></th>
								<td>
									<input type="text" name="awe_cf_paypal_client_id" value="<?php echo esc_attr( get_option( 'awe_cf_paypal_client_id', '' ) ); ?>" class="large-text" placeholder="AXxxxxxx..." style="padding:6px 10px;">
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'PayPal Client Secret:', 'awe-charityflow' ); ?></th>
								<td>
									<?php $has_pp_secret = '' !== AWE_CF_Admin_Settings::get_secret( 'awe_cf_paypal_client_secret' ); ?>
									<input type="password" name="awe_cf_paypal_client_secret" value="" class="large-text" autocomplete="new-password" placeholder="<?php echo esc_attr( $has_pp_secret ? __( 'Saved securely (encrypted) — leave blank to keep current', 'awe-charityflow' ) : __( 'Enter PayPal Client Secret...', 'awe-charityflow' ) ); ?>" style="padding:6px 10px;">
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'PayPal Environment:', 'awe-charityflow' ); ?></th>
								<td>
									<select name="awe_cf_paypal_mode" style="padding:6px 10px;">
										<option value="live" <?php selected( get_option( 'awe_cf_paypal_mode', 'live' ), 'live' ); ?>><?php esc_html_e( 'Live Production Portal', 'awe-charityflow' ); ?></option>
										<option value="sandbox" <?php selected( get_option( 'awe_cf_paypal_mode', 'live' ), 'sandbox' ); ?>><?php esc_html_e( 'Sandbox Testing Portal', 'awe-charityflow' ); ?></option>
									</select>
								</td>
							</tr>
						</table>
					</div>

					<div style="margin-top:20px; padding-top:16px; border-top:1px solid #e2e8f0;">
						<?php submit_button( __( '💾 Save Payment Settings', 'awe-charityflow' ), 'primary button-hero', 'submit', false ); ?>
					</div>
				</form>

			<!-- TAB 3: MICROSOFT 365 / SMTP MAILER -->
			<?php elseif ( 'smtp' === $current_tab ) : ?>
				<?php
				$current_provider = get_option( 'awe_cf_smtp_provider', 'gmail' );
				$current_username = get_option( 'awe_cf_smtp_username', '' );
				$current_host     = get_option( 'awe_cf_smtp_host', ( 'office365' === $current_provider ? 'smtp.office365.com' : 'smtp.gmail.com' ) );
				$current_port     = get_option( 'awe_cf_smtp_port', 587 );
				$current_enc      = get_option( 'awe_cf_smtp_encryption', 'tls' );
				$current_admin    = get_option( 'awe_cf_notification_email', get_option( 'admin_email' ) );
				?>
				<div style="margin-bottom:20px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">
					<h2 style="margin:0 0 4px 0; font-size:20px; color:#0f172a; display:flex; align-items:center; gap:8px;">
						<span>✉️</span> <?php esc_html_e( 'Microsoft 365 & Smart SMTP Mailer Engine', 'awe-charityflow' ); ?>
					</h2>
					<p style="margin:0; color:#64748b; font-size:13.5px;">
						<?php esc_html_e( 'Guarantees 100% inbox delivery for donor tax deduction receipts and volunteer approval notifications.', 'awe-charityflow' ); ?>
					</p>
				</div>

				<form method="post" action="options.php" id="awe-cf-smtp-form">
					<?php
					settings_fields( 'awe_cf_settings_smtp' );
					do_settings_sections( 'awe_cf_settings_smtp' );
					?>
					<table class="form-table" style="margin-top:0;">
						<tr>
							<th scope="row" style="width:240px;"><?php esc_html_e( 'Enable Built-in SMTP:', 'awe-charityflow' ); ?></th>
							<td>
								<label style="font-weight:700; font-size:14px; color:#0f172a;">
									<input type="checkbox" name="awe_cf_enable_smtp" value="yes" <?php checked( get_option( 'awe_cf_enable_smtp', 'no' ), 'yes' ); ?>>
									<?php esc_html_e( 'Route all non-profit emails and donation receipts through authenticated SMTP', 'awe-charityflow' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Mailer Service Provider:', 'awe-charityflow' ); ?></th>
							<td>
								<select name="awe_cf_smtp_provider" id="awe_cf_smtp_provider" style="min-width:320px; font-size:14px; padding:6px 10px;">
									<option value="gmail" <?php selected( $current_provider, 'gmail' ); ?>>Google Workspace / Gmail (Recommended)</option>
									<option value="office365" <?php selected( $current_provider, 'office365' ); ?>>Microsoft 365 / Outlook</option>
									<option value="custom" <?php selected( $current_provider, 'custom' ); ?>>Other / Custom SMTP Server</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Authenticated Username:', 'awe-charityflow' ); ?></th>
							<td>
								<input type="email" name="awe_cf_smtp_username" id="awe_cf_smtp_username" value="<?php echo esc_attr( $current_username ); ?>" class="regular-text" placeholder="e.g. notifications@example.org" style="padding:6px 10px;">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'App Password:', 'awe-charityflow' ); ?></th>
							<td>
								<?php $has_smtp_pass = '' !== AWE_CF_Admin_Settings::get_secret( 'awe_cf_smtp_password' ); ?>
								<div style="display:flex; align-items:center; gap:8px; max-width:460px;">
									<input type="password" name="awe_cf_smtp_password" id="awe_cf_smtp_password" value="" class="regular-text" autocomplete="new-password" style="flex:1; padding:6px 10px;" placeholder="<?php echo esc_attr( $has_smtp_pass ? __( 'Saved securely (encrypted) — leave blank to keep current', 'awe-charityflow' ) : __( '16-character App Password', 'awe-charityflow' ) ); ?>">
									<button type="button" id="awe-toggle-password-btn" class="button button-secondary" title="<?php esc_attr_e( 'Show/Hide Password', 'awe-charityflow' ); ?>">👁️</button>
								</div>
								<div id="awe-app-password-help" style="margin-top:8px;">
									<a id="awe-app-password-link" href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer" class="button button-small" style="display:inline-flex; align-items:center; gap:5px; background:#f0fdf4; border-color:#86efac; color:#166534; font-weight:600;">
										🔑 <span id="awe-app-password-text"><?php esc_html_e( 'Generate Google App Password', 'awe-charityflow' ); ?></span> ↗
									</a>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Admin Alert Email:', 'awe-charityflow' ); ?></th>
							<td>
								<input type="email" name="awe_cf_notification_email" value="<?php echo esc_attr( $current_admin ); ?>" class="regular-text" style="padding:6px 10px;">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'From Name & Email:', 'awe-charityflow' ); ?></th>
							<td>
								<div style="display:flex; gap:12px; max-width:550px;">
									<input type="text" name="awe_cf_smtp_from_name" value="<?php echo esc_attr( get_option( 'awe_cf_smtp_from_name', get_bloginfo( 'name' ) ) ); ?>" placeholder="From Name" style="flex:1; padding:6px 10px;">
									<input type="email" name="awe_cf_smtp_from_email" value="<?php echo esc_attr( get_option( 'awe_cf_smtp_from_email', $current_username ) ); ?>" placeholder="From Email" style="flex:1; padding:6px 10px;">
								</div>
							</td>
						</tr>
					</table>

					<!-- Advanced Server Settings Accordion -->
					<details id="awe-custom-smtp-fields" style="margin-top:20px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px 18px;">
						<summary style="font-weight:700; color:#334155; cursor:pointer; font-size:13.5px;">⚙️ <?php esc_html_e( 'Advanced SMTP Server Host, Port & TLS Settings', 'awe-charityflow' ); ?></summary>
						<div style="margin-top:14px; display:grid; grid-template-columns: 2fr 1fr 1fr; gap:16px;">
							<div>
								<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e( 'SMTP Host:', 'awe-charityflow' ); ?></label>
								<input type="text" name="awe_cf_smtp_host" id="awe_cf_smtp_host" value="<?php echo esc_attr( $current_host ); ?>" style="width:100%; padding:6px 8px;">
							</div>
							<div>
								<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e( 'Port:', 'awe-charityflow' ); ?></label>
								<input type="number" name="awe_cf_smtp_port" id="awe_cf_smtp_port" value="<?php echo esc_attr( $current_port ); ?>" style="width:100%; padding:6px 8px;">
							</div>
							<div>
								<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e( 'Encryption:', 'awe-charityflow' ); ?></label>
								<select name="awe_cf_smtp_encryption" id="awe_cf_smtp_encryption" style="width:100%; padding:6px 8px;">
									<option value="tls" <?php selected( $current_enc, 'tls' ); ?>>TLS (587)</option>
									<option value="ssl" <?php selected( $current_enc, 'ssl' ); ?>>SSL (465)</option>
									<option value="none" <?php selected( $current_enc, 'none' ); ?>>None (25)</option>
								</select>
							</div>
						</div>
					</details>

					<div style="margin-top:20px; padding-top:16px; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
						<?php submit_button( __( '💾 Save SMTP Settings', 'awe-charityflow' ), 'primary button-hero', 'submit', false ); ?>
						
						<!-- Live Diagnostic Tool -->
						<div style="display:flex; align-items:center; gap:8px;">
							<input type="email" id="awe-test-email-recipient" value="<?php echo esc_attr( $current_admin ); ?>" placeholder="recipient@example.com" style="padding:6px 10px; width:220px;">
							<button type="button" id="awe-send-test-email-btn" class="button button-secondary" style="font-weight:600;">
								✉️ <?php esc_html_e( 'Send Test Email', 'awe-charityflow' ); ?>
							</button>
						</div>
					</div>
					<div id="awe-test-email-feedback" style="margin-top:12px; display:none;"></div>
				</form>

			<!-- TAB 4: VOLUNTEER FORM & TRIPS (2-COLUMN RESPONSIVE WORKSPACE) -->
			<?php elseif ( 'form_builder' === $current_tab ) : ?>
				<?php
				$trips             = AWE_CF_Admin_Settings::get_trip_destinations();
				$btn_text          = get_option( 'awe_cf_vol_button_text', __( '🚀 Publish My Fundraising Page', 'awe-charityflow' ) );
				$auto_approve      = get_option( 'awe_cf_auto_approve_campaigns', 'pending' );
				$label_color       = get_option( 'awe_cf_vol_label_color', '#1e293b' );
				$placeholder_color = get_option( 'awe_cf_vol_placeholder_color', '#94a3b8' );
				$border_radius     = get_option( 'awe_cf_vol_border_radius', '6' );
				$btn_bg            = get_option( 'awe_cf_vol_btn_bg', '#cb4154' );
				$btn_hover_bg      = get_option( 'awe_cf_vol_btn_hover_bg', '#b91c1c' );
				$btn_text_color    = get_option( 'awe_cf_vol_btn_text_color', '#ffffff' );
				?>

				<!-- Form Header Bar -->
				<div style="margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
					<div>
						<h2 style="margin:0 0 4px 0; font-size:20px; color:#0f172a; display:flex; align-items:center; gap:8px;">
							<span>📝</span> <?php esc_html_e( 'Volunteer Form & Trip Settings Hub', 'awe-charityflow' ); ?>
						</h2>
						<p style="margin:0; color:#64748b; font-size:13.5px;">
							<?php esc_html_e( 'Manage trip destinations, customize form design & colors, and preview in real-time.', 'awe-charityflow' ); ?>
						</p>
					</div>
					<div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:6px 14px; display:flex; align-items:center; gap:10px;">
						<span style="font-size:12.5px; color:#1e40af; font-weight:600;">Shortcode:</span>
						<code style="background:#fff; padding:2px 8px; border-radius:4px; font-weight:700; color:#2563eb; font-size:13px;">[awe_volunteer_form]</code>
						<button type="button" class="button button-small awe-copy-btn" data-text="[awe_volunteer_form]" style="font-size:11px;">📋 <?php esc_html_e( 'Copy', 'awe-charityflow' ); ?></button>
					</div>
				</div>

				<!-- 2-COLUMN SPLIT WORKSPACE: LEFT SETTINGS (58%) & RIGHT STICKY LIVE PREVIEW (42%) -->
				<div class="awe-builder-split-grid" style="display:grid; grid-template-columns: 1.15fr 0.85fr; gap:28px; align-items:start;">
					
					<!-- LEFT COLUMN: Form & Trip Destination Settings -->
					<div class="awe-builder-left-col">
						<form method="post" action="options.php" id="aweFormBuilderForm">
							<?php
							settings_fields( 'awe_cf_settings_form' );
							do_settings_sections( 'awe_cf_settings_form' );
							?>

							<!-- Form Configuration & Visual Styling Card -->
							<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:22px 24px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
								<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">
									<h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
										<span>⚙️</span> <?php esc_html_e( 'Frontend Form Configuration & Appearance', 'awe-charityflow' ); ?>
									</h3>
									<span style="background:#f1f5f9; color:#475569; font-size:11.5px; padding:3px 10px; border-radius:20px; font-weight:600; border:1px solid #e2e8f0;">
										[awe_volunteer_form]
									</span>
								</div>

								<!-- Moderation & Submit Button Row -->
								<div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:18px;">
									<div>
										<label style="display:flex; align-items:center; font-weight:600; font-size:12.5px; margin-bottom:6px; color:#334155;">
											<span><?php esc_html_e( 'Submission Moderation Flow:', 'awe-charityflow' ); ?></span>
											<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Choose whether new campaigns require admin approval before becoming public, or are published instantly.', 'awe-charityflow' ); ?></span></span>
										</label>
										<select name="awe_cf_auto_approve_campaigns" id="awe_builder_moderation" style="width:100%; height:38px; padding:6px 10px; font-size:13px; border-radius:6px; border:1px solid #cbd5e1; background:#ffffff;">
											<option value="pending" <?php selected( $auto_approve, 'pending' ); ?>><?php esc_html_e( '⏳ Hold for Admin Approval', 'awe-charityflow' ); ?></option>
											<option value="publish" <?php selected( $auto_approve, 'publish' ); ?>><?php esc_html_e( '🚀 Auto-Publish Instantly', 'awe-charityflow' ); ?></option>
										</select>
									</div>
									<div>
										<label style="display:flex; align-items:center; font-weight:600; font-size:12.5px; margin-bottom:6px; color:#334155;">
											<span><?php esc_html_e( 'Submit Button Text:', 'awe-charityflow' ); ?></span>
											<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'The call-to-action text displayed on the main form submission button.', 'awe-charityflow' ); ?></span></span>
										</label>
										<input type="text" id="awe_builder_btn_text" name="awe_cf_vol_button_text" value="<?php echo esc_attr( $btn_text ); ?>" placeholder="e.g. 🚀 Publish My Fundraising Page" style="width:100%; height:38px; padding:6px 12px; font-size:13px; border-radius:6px; border:1px solid #cbd5e1;">
									</div>
								</div>

								<!-- Project Field Selection Mode -->
								<?php $current_trip_mode = get_option( 'awe_cf_enable_trip_dropdown', 'no' ); ?>
								<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px 18px; margin-bottom:20px;">
									<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
										<label style="font-weight:700; font-size:13px; color:#1e293b; margin:0; display:flex; align-items:center; gap:6px;">
											<span>📌</span> <?php esc_html_e( 'Project Field Mode:', 'awe-charityflow' ); ?>
											<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Choose whether volunteers type in what project they are raising funds for (text input), or select from predefined trip dropdown.', 'awe-charityflow' ); ?></span></span>
										</label>
										<span id="awe_trip_mode_badge" style="font-size:11px; <?php echo ( 'yes' === $current_trip_mode ) ? 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;' : 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;'; ?> padding:3px 10px; border-radius:12px; font-weight:700;">
											<?php echo ( 'yes' === $current_trip_mode ) ? '📋 Dropdown Active' : '✍️ Open Text Active'; ?>
										</span>
									</div>
									<select name="awe_cf_enable_trip_dropdown" id="awe_builder_trip_mode" style="width:100%; height:38px; padding:6px 10px; font-size:13px; border:1px solid #cbd5e1; border-radius:6px; background:#ffffff;">
										<option value="no" <?php selected( $current_trip_mode, 'no' ); ?>><?php esc_html_e( '✍️ Open Text Input — "Project *" (Volunteers freely name their project)', 'awe-charityflow' ); ?></option>
										<option value="yes" <?php selected( $current_trip_mode, 'yes' ); ?>><?php esc_html_e( '📋 Multiple Choice Dropdown (Volunteers select from predefined trips below)', 'awe-charityflow' ); ?></option>
									</select>
									<p class="description" style="margin:6px 0 0 0; font-size:12px; color:#64748b; line-height:1.4;">
										<?php esc_html_e( 'In Open Text Input mode, volunteers freely enter what project they are raising funds for. Switch to Dropdown anytime to restrict to predefined trips.', 'awe-charityflow' ); ?>
									</p>
								</div>

								<!-- Visual Styling Controls Box -->
								<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px; margin-bottom:4px;">
									<h4 style="margin:0 0 12px 0; font-size:12.5px; color:#475569; font-weight:700; text-transform:uppercase; letter-spacing:0.4px; display:flex; align-items:center; gap:6px;">
										<span>🎨</span> <?php esc_html_e( 'Form Color Scheme & Field Styles', 'awe-charityflow' ); ?>
									</h4>

									<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:14px; margin-bottom:14px;">
										<!-- Label Color -->
										<div>
											<label style="display:flex; align-items:center; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
												<span><?php esc_html_e( 'Label Text Color:', 'awe-charityflow' ); ?></span>
												<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Controls font color for all field titles and labels.', 'awe-charityflow' ); ?></span></span>
											</label>
											<div style="display:flex; align-items:center; gap:6px;">
												<input type="color" id="awe_color_label" class="awe-color-picker-sync" data-target="#awe_input_label_color" value="<?php echo esc_attr( $label_color ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
												<input type="text" id="awe_input_label_color" class="awe-style-live-input" name="awe_cf_vol_label_color" value="<?php echo esc_attr( $label_color ); ?>" style="flex:1; padding:5px 8px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
											</div>
										</div>

										<!-- Placeholder Color -->
										<div>
											<label style="display:flex; align-items:center; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
												<span><?php esc_html_e( 'Placeholder Color:', 'awe-charityflow' ); ?></span>
												<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Text color for placeholder hints inside empty inputs.', 'awe-charityflow' ); ?></span></span>
											</label>
											<div style="display:flex; align-items:center; gap:6px;">
												<input type="color" id="awe_color_placeholder" class="awe-color-picker-sync" data-target="#awe_input_placeholder_color" value="<?php echo esc_attr( $placeholder_color ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
												<input type="text" id="awe_input_placeholder_color" class="awe-style-live-input" name="awe_cf_vol_placeholder_color" value="<?php echo esc_attr( $placeholder_color ); ?>" style="flex:1; padding:5px 8px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
											</div>
										</div>

										<!-- Border Radius -->
										<div>
											<label style="display:flex; align-items:center; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
												<span><?php esc_html_e( 'Border Radius (px):', 'awe-charityflow' ); ?></span>
												<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Sets the corner roundness for all input boxes, selects, and buttons.', 'awe-charityflow' ); ?></span></span>
											</label>
											<div style="display:flex; align-items:center; gap:6px;">
												<input type="number" id="awe_builder_border_radius" class="awe-style-live-input" name="awe_cf_vol_border_radius" value="<?php echo esc_attr( $border_radius ); ?>" min="0" max="40" style="width:100%; padding:5px 8px; font-size:12px; border-radius:4px; border:1px solid #cbd5e1;">
												<span style="font-size:12px; color:#64748b; font-weight:600;">px</span>
											</div>
										</div>
									</div>

									<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:14px;">
										<!-- Button Background Color -->
										<div>
											<label style="display:flex; align-items:center; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
												<span><?php esc_html_e( 'Button Background:', 'awe-charityflow' ); ?></span>
												<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Primary background color for the publish submission button.', 'awe-charityflow' ); ?></span></span>
											</label>
											<div style="display:flex; align-items:center; gap:6px;">
												<input type="color" id="awe_color_btn_bg" class="awe-color-picker-sync" data-target="#awe_input_btn_bg" value="<?php echo esc_attr( $btn_bg ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
												<input type="text" id="awe_input_btn_bg" class="awe-style-live-input" name="awe_cf_vol_btn_bg" value="<?php echo esc_attr( $btn_bg ); ?>" style="flex:1; padding:5px 8px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
											</div>
										</div>

										<!-- Button Hover Color -->
										<div>
											<label style="display:flex; align-items:center; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
												<span><?php esc_html_e( 'Button Hover Color:', 'awe-charityflow' ); ?></span>
												<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Background color transition when hovering over the button.', 'awe-charityflow' ); ?></span></span>
											</label>
											<div style="display:flex; align-items:center; gap:6px;">
												<input type="color" id="awe_color_btn_hover" class="awe-color-picker-sync" data-target="#awe_input_btn_hover" value="<?php echo esc_attr( $btn_hover_bg ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
												<input type="text" id="awe_input_btn_hover" class="awe-style-live-input" name="awe_cf_vol_btn_hover_bg" value="<?php echo esc_attr( $btn_hover_bg ); ?>" style="flex:1; padding:5px 8px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
											</div>
										</div>

										<!-- Button Text Color -->
										<div>
											<label style="display:flex; align-items:center; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
												<span><?php esc_html_e( 'Button Text Color:', 'awe-charityflow' ); ?></span>
												<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Font color inside the submit button.', 'awe-charityflow' ); ?></span></span>
											</label>
											<div style="display:flex; align-items:center; gap:6px;">
												<input type="color" id="awe_color_btn_text" class="awe-color-picker-sync" data-target="#awe_input_btn_text" value="<?php echo esc_attr( $btn_text_color ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
												<input type="text" id="awe_input_btn_text" class="awe-style-live-input" name="awe_cf_vol_btn_text_color" value="<?php echo esc_attr( $btn_text_color ); ?>" style="flex:1; padding:5px 8px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Dynamic Trip Destinations Accordion Repeater -->
							<div style="margin-bottom:24px;">
								<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
									<div>
										<h3 style="margin:0 0 3px 0; font-size:16px; color:#0f172a; display:flex; align-items:center; gap:6px;">
											<span>✈️</span> <?php esc_html_e( 'Trip Destinations & Default Mission Overviews', 'awe-charityflow' ); ?>
										</h3>
										<p style="margin:0; font-size:12.5px; color:#64748b;">
											<?php esc_html_e( 'Configure trip destination templates, preset target goals, and their default "About the Trip" descriptions.', 'awe-charityflow' ); ?>
										</p>
									</div>
									<div style="display:flex; align-items:center; gap:8px;">
										<button type="button" class="button button-secondary awe-expand-all-trips-btn" style="font-size:12px; font-weight:600;">
											📂 <?php esc_html_e( 'Expand All', 'awe-charityflow' ); ?>
										</button>
										<button type="button" class="button button-secondary awe-collapse-all-trips-btn" style="font-size:12px; font-weight:600;">
											📁 <?php esc_html_e( 'Collapse All', 'awe-charityflow' ); ?>
										</button>
										<button type="button" class="button button-primary" id="awe-add-trip-btn" style="background:#2563eb; border-color:#1d4ed8; font-weight:600;">
											➕ <?php esc_html_e( 'Add Trip', 'awe-charityflow' ); ?>
										</button>
									</div>
								</div>

								<div id="awe-trips-repeater-container" style="display:flex; flex-direction:column; gap:12px;">
									<?php foreach ( $trips as $index => $trip ) : 
										$is_first = ( 0 === $index );
										$trip_title = ! empty( $trip['title'] ) ? $trip['title'] : 'Trip Destination #' . ( $index + 1 );
										$trip_dates = ! empty( $trip['dates'] ) ? $trip['dates'] : '';
										$trip_badge = ! empty( $trip['badge'] ) ? $trip['badge'] : '';
									?>
										<div class="awe-trip-card awe-trip-accordion-item <?php echo $is_first ? 'is-open' : ''; ?>" data-index="<?php echo esc_attr( $index ); ?>">
											<!-- Accordion Header Bar -->
											<div class="awe-trip-accordion-header">
												<div class="awe-trip-accordion-header-left">
													<span class="dashicons dashicons-arrow-down-alt2 awe-trip-accordion-arrow"></span>
													<span class="dashicons dashicons-location awe-trip-icon"></span>
													<div class="awe-trip-header-info">
														<strong class="awe-trip-card-title"><?php echo esc_html( $trip_title ); ?></strong>
														<span class="awe-trip-card-dates-preview" style="<?php echo empty( $trip_dates ) ? 'display:none;' : ''; ?>">
															<?php echo esc_html( $trip_dates ? '(' . $trip_dates . ')' : '' ); ?>
														</span>
														<span class="awe-trip-card-badge-preview" style="<?php echo empty( $trip_badge ) ? 'display:none;' : ''; ?>">
															<?php echo esc_html( $trip_badge ); ?>
														</span>
													</div>
												</div>
												<div class="awe-trip-accordion-header-right">
													<span class="awe-trip-accordion-toggle-text">
														<?php echo $is_first ? esc_html__( 'Collapse', 'awe-charityflow' ) : esc_html__( 'Expand', 'awe-charityflow' ); ?>
													</span>
													<button type="button" class="button button-link-delete awe-remove-trip-btn" title="<?php esc_attr_e( 'Remove this Trip', 'awe-charityflow' ); ?>">
														✕ <?php esc_html_e( 'Remove', 'awe-charityflow' ); ?>
													</button>
												</div>
											</div>

											<!-- Accordion Collapsible Body -->
											<div class="awe-trip-accordion-body" style="<?php echo $is_first ? 'display:block;' : 'display:none;'; ?>">
												<input type="hidden" name="awe_cf_volunteer_trips[<?php echo esc_attr( $index ); ?>][id]" value="<?php echo esc_attr( $trip['id'] ?? 'trip_' . $index ); ?>">

												<div style="display:grid; grid-template-columns: 1.2fr 1fr; gap:12px; margin-bottom:12px;">
													<div>
														<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">
															<?php esc_html_e( 'Trip Destination Title *', 'awe-charityflow' ); ?>
														</label>
														<input type="text" class="awe-trip-input-title" name="awe_cf_volunteer_trips[<?php echo esc_attr( $index ); ?>][title]" value="<?php echo esc_attr( $trip['title'] ?? '' ); ?>" placeholder="e.g. Chiapas, México Impact Build" style="width:100%; padding:6px 9px;" required>
													</div>
													<div>
														<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">
															<?php esc_html_e( 'Trip Dates (Optional)', 'awe-charityflow' ); ?>
														</label>
														<input type="text" class="awe-trip-input-dates" name="awe_cf_volunteer_trips[<?php echo esc_attr( $index ); ?>][dates]" value="<?php echo esc_attr( $trip['dates'] ?? '' ); ?>" placeholder="e.g. Dec 6 - 14, 2025" style="width:100%; padding:6px 9px;">
													</div>
												</div>

												<div style="margin-bottom:12px;">
													<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">
														<?php esc_html_e( 'Location / Country Badge Text *', 'awe-charityflow' ); ?>
													</label>
													<input type="text" class="awe-trip-input-badge" name="awe_cf_volunteer_trips[<?php echo esc_attr( $index ); ?>][badge]" value="<?php echo esc_attr( $trip['badge'] ?? '' ); ?>" placeholder="e.g. San Cristóbal, México" style="width:100%; padding:6px 9px;" required>
													<small style="color:#64748b; font-size:11px;"><?php esc_html_e( 'Appears as the badge on cards & single campaign pages.', 'awe-charityflow' ); ?></small>
												</div>

												<div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:14px;">
													<div>
														<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">
															<?php esc_html_e( 'Suggested Target Goal ($ USD) *', 'awe-charityflow' ); ?>
														</label>
														<input type="number" class="awe-trip-input-goal" name="awe_cf_volunteer_trips[<?php echo esc_attr( $index ); ?>][default_goal]" value="<?php echo esc_attr( $trip['default_goal'] ?? 2000 ); ?>" style="width:100%; padding:6px 9px;" placeholder="2000">
														<small style="color:#64748b; font-size:11px;"><?php esc_html_e( 'Auto-fills in form when this trip is selected.', 'awe-charityflow' ); ?></small>
													</div>
													<div>
														<label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">
															<?php esc_html_e( 'Default Cover Banner Image URL', 'awe-charityflow' ); ?>
														</label>
														<div style="display:flex; gap:6px;">
															<input type="url" id="awe_trip_banner_<?php echo esc_attr( $index ); ?>" class="awe-trip-input-banner" name="awe_cf_volunteer_trips[<?php echo esc_attr( $index ); ?>][default_banner]" value="<?php echo esc_attr( $trip['default_banner'] ?? '' ); ?>" placeholder="https://.../banner.jpg" style="flex:1; padding:6px 9px;">
															<button type="button" class="button button-secondary awe-media-upload-btn" data-target="#awe_trip_banner_<?php echo esc_attr( $index ); ?>" title="<?php esc_attr_e( 'Choose from Media Library', 'awe-charityflow' ); ?>">
																📷
															</button>
														</div>
														<small style="color:#64748b; font-size:11px;"><?php esc_html_e( 'Fallback if volunteer does not upload a banner.', 'awe-charityflow' ); ?></small>
													</div>
												</div>

												<div style="margin-top:10px;">
													<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
														<label style="font-weight:600; font-size:12px; color:#1e293b; margin:0;">
															🏠 <?php esc_html_e( 'Default "About the Build Trip / Charity Mission Overview" (Project Description) *', 'awe-charityflow' ); ?>
														</label>
														<span style="font-size:11px; color:#2563eb; font-weight:600;">
															✍️ <?php esc_html_e( 'Visual / WYSIWYG Editor', 'awe-charityflow' ); ?>
														</span>
													</div>
													<div class="awe-trip-editor-wrapper">
														<?php
														$editor_id = 'awe_trip_about_' . $index;
														$editor_settings = array(
															'textarea_name' => "awe_cf_volunteer_trips[{$index}][default_about]",
															'textarea_rows' => 6,
															'media_buttons' => true,
															'teeny'         => false,
															'quicktags'     => true,
															'tinymce'       => array(
																'toolbar1' => 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo',
																'toolbar2' => '',
															),
															'editor_class'  => 'awe-trip-input-about',
														);
														wp_editor( $trip['default_about'] ?? '', $editor_id, $editor_settings );
														?>
													</div>
													<small style="color:#64748b; font-size:11.5px; display:block; margin-top:5px;">
														💡 <?php esc_html_e( 'This official rich text will automatically be inserted as the campaign\'s main content description when a volunteer submits this trip.', 'awe-charityflow' ); ?>
													</small>
												</div>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>

							<div style="border-top:1px solid #e2e8f0; padding-top:20px;">
								<button type="submit" name="submit" id="submit" class="button button-primary button-hero" style="font-weight:700; font-size:14px; padding:10px 24px; border-radius:6px; background:#2563eb; border-color:#1d4ed8; box-shadow:0 2px 4px rgba(37,99,235,0.2);">
									💾 <?php esc_html_e( 'Save Form & Trip Settings', 'awe-charityflow' ); ?>
								</button>
							</div>
						</form>
					</div>

					<!-- RIGHT COLUMN: STICKY LIVE DYNAMIC PREVIEW -->
					<div class="awe-builder-right-col" style="position:sticky; top:35px;">
						<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,0.06); overflow:hidden;">
							
							<!-- Preview Title Bar -->
							<div style="background:linear-gradient(135deg, #0f172a, #1e293b); color:#fff; padding:14px 18px; display:flex; justify-content:space-between; align-items:center;">
								<div style="display:flex; align-items:center; gap:8px;">
									<span style="display:inline-block; width:8px; height:8px; background:#10b981; border-radius:50%;"></span>
									<strong style="font-size:14px; letter-spacing:0.3px;"><?php esc_html_e( 'Live Form Preview', 'awe-charityflow' ); ?></strong>
								</div>
								<span style="background:rgba(255,255,255,0.15); font-size:11px; padding:3px 8px; border-radius:12px; font-weight:600;">
									[awe_volunteer_form]
								</span>
							</div>

							<!-- Preview Content Container -->
							<div style="padding:20px; background:#f8fafc; max-height:calc(100vh - 120px); overflow-y:auto;">
								
								<div id="awe-form-live-preview-card" class="awe-card-form" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:<?php echo esc_attr( $border_radius ); ?>px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
									
									<div class="awe-form-group" style="margin-bottom:14px;">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Your Full Name *', 'awe-charityflow' ); ?>
										</label>
										<input type="text" class="awe-control awe-preview-control" disabled value="Jake Richardson" style="width:100%; padding:7px 10px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $border_radius ); ?>px; color:#64748b; font-size:13px;">
									</div>

									<div class="awe-form-group" style="margin-bottom:14px;">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Your Email Address *', 'awe-charityflow' ); ?>
										</label>
										<input type="email" class="awe-control awe-preview-control" disabled value="jake.richardson@example.com" style="width:100%; padding:7px 10px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $border_radius ); ?>px; color:#64748b; font-size:13px;">
									</div>

									<!-- Live Dynamic Project / Destination Field (Syncs with Left Mode Selector) -->
									<?php $enable_dropdown_preview = ( 'yes' === $current_trip_mode ); ?>
									
									<!-- Text Mode Preview (Default) -->
									<div id="awe-preview-project-text-wrap" class="awe-form-group" style="margin-bottom:14px; <?php echo $enable_dropdown_preview ? 'display:none;' : ''; ?>">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Project *', 'awe-charityflow' ); ?>
										</label>
										<input type="text" class="awe-control awe-preview-control" disabled value="Clean Water & Community Housing" style="width:100%; padding:7px 10px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $border_radius ); ?>px; color:#1e293b; font-size:13px;">
									</div>

									<!-- Dropdown Mode Preview -->
									<div id="awe-preview-project-select-wrap" class="awe-form-group" style="margin-bottom:14px; <?php echo $enable_dropdown_preview ? '' : 'display:none;' ; ?>">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Trip Destination / Project *', 'awe-charityflow' ); ?>
										</label>
										<select id="awe-preview-trip-select" class="awe-preview-control" style="width:100%; padding:7px 10px; background:#fff; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $border_radius ); ?>px; font-size:13px; color:#1e293b;">
											<?php foreach ( $trips as $trip ) : 
												$label = $trip['title'];
												if ( ! empty( $trip['dates'] ) ) {
													$label .= ' (' . $trip['dates'] . ')';
												}
											?>
												<option value="<?php echo esc_attr( $trip['title'] ); ?>" data-goal="<?php echo esc_attr( $trip['default_goal'] ?? 2000 ); ?>">
													<?php echo esc_html( $label ); ?>
												</option>
											<?php endforeach; ?>
										</select>
									</div>

									<div class="awe-form-group" style="margin-bottom:14px;">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Fundraising Target Goal ($ USD) *', 'awe-charityflow' ); ?>
										</label>
										<div style="display:flex; align-items:center;">
											<span style="background:#e2e8f0; border:1px solid #cbd5e1; border-right:none; padding:7px 10px; border-radius:<?php echo esc_attr( $border_radius ); ?>px 0 0 <?php echo esc_attr( $border_radius ); ?>px; font-weight:700; color:#475569; font-size:13px;">$</span>
											<input type="number" id="awe-preview-goal-input" class="awe-preview-control" disabled value="<?php echo esc_attr( $trips[0]['default_goal'] ?? 2000 ); ?>" style="flex:1; padding:7px 10px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:0 <?php echo esc_attr( $border_radius ); ?>px <?php echo esc_attr( $border_radius ); ?>px 0; color:#1e293b; font-size:13px;">
										</div>
									</div>

									<div class="awe-form-group" style="margin-bottom:14px;">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Profile Photo', 'awe-charityflow' ); ?> <small style="font-weight:normal; color:#64748b;">(<?php esc_html_e( 'Optional', 'awe-charityflow' ); ?>)</small>
										</label>
										<div style="padding:8px 12px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:<?php echo esc_attr( $border_radius ); ?>px; font-size:12px; color:#64748b; display:flex; align-items:center; gap:8px;">
											<span>📷</span> <span><?php esc_html_e( 'Choose Profile Photo (JPG, PNG, WebP)', 'awe-charityflow' ); ?></span>
										</div>
									</div>

									<div class="awe-form-group" style="margin-bottom:14px;">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Trip Banner Cover Image', 'awe-charityflow' ); ?> <small style="font-weight:normal; color:#64748b;">(<?php esc_html_e( 'Optional', 'awe-charityflow' ); ?>)</small>
										</label>
										<div style="padding:8px 12px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:<?php echo esc_attr( $border_radius ); ?>px; font-size:12px; color:#64748b; display:flex; align-items:center; gap:8px;">
											<span>🖼️</span> <span><?php esc_html_e( 'Choose Banner Cover Image (Optional header)', 'awe-charityflow' ); ?></span>
										</div>
									</div>

									<div class="awe-form-group" style="margin-bottom:16px;">
										<label class="awe-preview-label" style="display:block; font-weight:600; font-size:12.5px; margin-bottom:4px; color:<?php echo esc_attr( $label_color ); ?>;">
											<?php esc_html_e( 'Your Personal Story & Motivation *', 'awe-charityflow' ); ?>
										</label>
										<textarea rows="3" class="awe-preview-control" disabled style="width:100%; padding:8px 10px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $border_radius ); ?>px; font-size:12px; color:#64748b; line-height:1.4;">I am passionate about helping families get safe housing and clean water...</textarea>
									</div>

									<button type="button" id="awe-preview-submit-btn" class="button" style="width:100%; background:<?php echo esc_attr( $btn_bg ); ?>; border-color:<?php echo esc_attr( $btn_hover_bg ); ?>; color:<?php echo esc_attr( $btn_text_color ); ?>; font-weight:700; padding:10px 14px; height:auto; font-size:14px; border-radius:<?php echo esc_attr( $border_radius ); ?>px; cursor:default; transition:all 0.2s ease;">
										<?php echo esc_html( $btn_text ); ?>
									</button>

								</div>

								<!-- Informative Callout -->
								<div style="margin-top:14px; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:12px 14px; font-size:12px; color:#065f46; line-height:1.5; display:flex; align-items:flex-start; gap:8px;">
									<span style="font-size:14px;">✅</span>
									<div>
										<strong><?php esc_html_e( 'Automated Mission Overview:', 'awe-charityflow' ); ?></strong>
										<span><?php esc_html_e( 'When the volunteer submits, your configured Mission Overview is attached automatically and goes straight to All Campaigns for your review & 1-click approval.', 'awe-charityflow' ); ?></span>
									</div>
								</div>

							</div>

						</div>
					</div>

				</div>

				<!-- Live Preview Interactive Sync Script (Scoped to this Form Builder tab) -->
				<script>
				(function($) {
					$(document).ready(function() {
						$('#awe_builder_trip_mode').on('change', function() {
							var mode = $(this).val();
							var $badge = $('#awe_trip_mode_badge');
							if (mode === 'yes') {
								$('#awe-preview-project-text-wrap').slideUp(150);
								$('#awe-preview-project-select-wrap').slideDown(150);
								$badge.text('📋 Dropdown Active')
									.css({'background': '#eff6ff', 'color': '#1d4ed8', 'border-color': '#bfdbfe'});
							} else {
								$('#awe-preview-project-select-wrap').slideUp(150);
								$('#awe-preview-project-text-wrap').slideDown(150);
								$badge.text('✍️ Open Text Active')
									.css({'background': '#ecfdf5', 'color': '#047857', 'border-color': '#a7f3d0'});
							}
						});
					});
				})(jQuery);
				</script>

			<!-- TAB 5: ELEMENTOR LOOP & DYNAMIC TAGS REFERENCE -->
			<?php elseif ( 'shortcodes' === $current_tab ) : ?>
				<div style="margin-bottom:20px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">
					<h2 style="margin:0 0 4px 0; font-size:20px; color:#0f172a; display:flex; align-items:center; gap:8px;">
						<span>🎯</span> <?php esc_html_e( 'Elementor Loop Builder & Dynamic Tags Master Guide', 'awe-charityflow' ); ?>
					</h2>
					<p style="margin:0; color:#64748b; font-size:13.5px;">
						<?php esc_html_e( 'AWE CharityFlow uses native Elementor Pro Loop Templates and Dynamic Tags for 100% visual freedom without touching code.', 'awe-charityflow' ); ?>
					</p>
				</div>

				<h3>⚡ <?php esc_html_e( 'Custom Post Types (CPTs)', 'awe-charityflow' ); ?></h3>
				<table class="widefat fixed striped" style="margin-bottom:25px; border-radius:8px; overflow:hidden;">
					<thead>
						<tr>
							<th style="width:180px;"><strong><?php esc_html_e( 'Post Type Slug', 'awe-charityflow' ); ?></strong></th>
							<th style="width:180px;"><strong><?php esc_html_e( 'Singular / Plural Name', 'awe-charityflow' ); ?></strong></th>
							<th><strong><?php esc_html_e( 'Elementor Pro Usage & Loop Builder Application', 'awe-charityflow' ); ?></strong></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><code style="font-weight:bold; font-size:13px; color:#2563eb;">awe_campaign</code></td>
							<td><strong>Campaign / Campaigns</strong></td>
							<td>Volunteer fundraising campaigns. Target goals, total raised, stories, badges, and avatars.</td>
						</tr>
						<tr>
							<td><code style="font-weight:bold; font-size:13px; color:#059669;">awe_donation</code></td>
							<td><strong>Donation / Donations</strong></td>
							<td>Financial contributions, donor records, donor tiers (Gold/Silver/Bronze), and notes.</td>
						</tr>
						<tr>
							<td><code style="font-weight:bold; font-size:13px; color:#d97706;">awe_document</code></td>
							<td><strong>Document / Documents</strong></td>
							<td>PDF downloads, 501(c)(3) tax receipts, financial reports, and mission brochures.</td>
						</tr>
					</tbody>
				</table>

				<h3>🗲 <?php esc_html_e( 'Elementor Pro Loop Query IDs', 'awe-charityflow' ); ?></h3>
				<table class="widefat fixed striped" style="margin-bottom:25px; border-radius:8px; overflow:hidden;">
					<thead>
						<tr>
							<th style="width:220px;"><strong><?php esc_html_e( 'Query ID', 'awe-charityflow' ); ?></strong></th>
							<th style="width:140px;"><strong><?php esc_html_e( 'Source CPT', 'awe-charityflow' ); ?></strong></th>
							<th><strong><?php esc_html_e( 'Description & Placement', 'awe-charityflow' ); ?></strong></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><code style="font-weight:bold;">campaign_recent_donors</code></td>
							<td><code style="background:#e0f2fe; color:#0369a1;">Donation</code></td>
							<td><strong>Single Campaign Page:</strong> Displays recent supporters for that specific campaign in reverse chronological order.</td>
						</tr>
						<tr>
							<td><code style="font-weight:bold;">campaign_gold_donors</code></td>
							<td><code style="background:#e0f2fe; color:#0369a1;">Donation</code></td>
							<td><strong>Single Campaign Page:</strong> Lists top/generous contributors ($250+) for that specific campaign.</td>
						</tr>
						<tr>
							<td><code style="font-weight:bold;">gold_donors</code></td>
							<td><code style="background:#e0f2fe; color:#0369a1;">Donation</code></td>
							<td><strong>Donors Page (Gold Section):</strong> Filters to only display high-tier donors ($1,000+).</td>
						</tr>
						<tr>
							<td><code style="font-weight:bold;">silver_donors</code></td>
							<td><code style="background:#e0f2fe; color:#0369a1;">Donation</code></td>
							<td><strong>Donors Page (Silver Section):</strong> Filters to only display mid-tier donors ($250 - $999.99).</td>
						</tr>
						<tr>
							<td><code style="font-weight:bold;">bronze_donors</code></td>
							<td><code style="background:#e0f2fe; color:#0369a1;">Donation</code></td>
							<td><strong>Donors Page (Bronze Section):</strong> Filters to only display supporting donors ($25 - $249.99).</td>
						</tr>
						<tr>
							<td><code style="font-weight:bold;">all_donors</code></td>
							<td><code style="background:#e0f2fe; color:#0369a1;">Donation</code></td>
							<td><strong>Donors Page (All Donors):</strong> Displays all donations and contributors across the entire site.</td>
						</tr>
					</tbody>
				</table>

				<h3>🗲 <?php esc_html_e( 'Elementor Dynamic Tags Reference', 'awe-charityflow' ); ?></h3>
				<div style="display:flex; gap:20px; flex-wrap:wrap; margin-top:15px;">
					<div style="flex:1; min-width:280px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px;">
						<h4 style="margin:0 0 10px; color:#cb4154; font-size:15px;">🏆 <?php esc_html_e( 'Donors & Supporters Dynamic Tags', 'awe-charityflow' ); ?></h4>
						<ul style="list-style:disc; margin-left:18px; line-height:1.7; font-size:13px; color:#334155;">
							<li><strong>Donor Name:</strong> Supporter or contributor's full name.</li>
							<li><strong>Donation / Contribution Amount:</strong> Formatted donation amount (e.g. <code>+$300</code> or <code>+$1,000</code>).</li>
							<li><strong>Donor Message / Note:</strong> Supporter’s encouraging message or note.</li>
							<li><strong>Donation Date / Time Ago:</strong> Relative time (e.g. <em>Yesterday</em>, <em>4 days ago</em>).</li>
							<li><strong>Donor Avatar Initial (Letter):</strong> First letter of name (e.g. "E", "S") for circular avatar icons.</li>
						</ul>
					</div>
					<div style="flex:1; min-width:280px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px;">
						<h4 style="margin:0 0 10px; color:#2563eb; font-size:15px;">❤️ <?php esc_html_e( 'Volunteer Campaign Dynamic Tags', 'awe-charityflow' ); ?></h4>
						<ul style="list-style:disc; margin-left:18px; line-height:1.7; font-size:13px; color:#334155;">
							<li><strong>Volunteer Name:</strong> Maps to the volunteer’s full name.</li>
							<li><strong>Target Goal Amount ($):</strong> Numerical fundraising target ($1,500).</li>
							<li><strong>Raised Amount ($):</strong> Live total raised funds ($1,125).</li>
							<li><strong>Percentage Funded (%):</strong> Live calculation for Progress Bars.</li>
							<li><strong>Supporters Count:</strong> Total number of contributors.</li>
							<li><strong>Volunteer Avatar Photo:</strong> Profile picture connection for Image widgets.</li>
							<li><strong>PDF Download Link:</strong> Connects to button links in Loop Builder.</li>
						</ul>
					</div>
			<!-- TAB 6: GLOBAL DONATE FORM & STRIPE CHECKOUT -->
			<?php elseif ( 'donate_form' === $current_tab ) : ?>
				<?php
				$donate_title         = get_option( 'awe_cf_donate_title', 'Make an Impact' );
				$donate_preset_str    = get_option( 'awe_cf_donate_preset_amounts', '25, 50, 100, 250' );
				$donate_default_amt   = absint( get_option( 'awe_cf_donate_default_amount', 100 ) );
				$donate_btn_text      = get_option( 'awe_cf_donate_button_text', 'Continue to Secure Donation' );
				$donate_btn_bg        = get_option( 'awe_cf_donate_btn_bg', '#cb4154' );
				$donate_btn_hover_bg  = get_option( 'awe_cf_donate_btn_hover_bg', '#b91c1c' );
				$donate_btn_text_col  = get_option( 'awe_cf_donate_btn_text_color', '#ffffff' );
				$donate_radius        = get_option( 'awe_cf_donate_border_radius', '6' );
				$enable_destination   = get_option( 'awe_cf_donate_enable_destination', 'no' );
				$currency_symbol      = get_option( 'awe_cf_currency_symbol', '$' );

				$stripe_pk            = get_option( 'awe_cf_stripe_publishable_key', '' );
				$stripe_sk            = get_option( 'awe_cf_stripe_secret_key', '' );
				$payment_mode         = get_option( 'awe_cf_payment_mode', 'live' );
				$stripe_configured    = ! empty( $stripe_pk ) && ! empty( $stripe_sk );

				$preset_array = array_filter( array_map( 'absint', explode( ',', $donate_preset_str ) ) );
				if ( empty( $preset_array ) ) {
					$preset_array = array( 25, 50, 100, 250 );
				}
				?>

				<!-- Form Header Bar -->
				<div style="margin-bottom:20px; padding-bottom:14px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
					<div>
						<h2 style="margin:0 0 4px 0; font-size:20px; color:#0f172a; display:flex; align-items:center; gap:8px;">
							<span>💖</span> <?php esc_html_e( 'Donate Form & Stripe Hosted Checkout Hub', 'awe-charityflow' ); ?>
						</h2>
						<p style="margin:0; color:#64748b; font-size:13.5px;">
							<?php esc_html_e( 'Manage global donation presets, button appearance, and live preview. Button redirects directly to Stripe Official Checkout.', 'awe-charityflow' ); ?>
						</p>
					</div>
					<div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:6px 14px; display:flex; align-items:center; gap:10px;">
						<span style="font-size:12.5px; color:#1e40af; font-weight:600;">Shortcode:</span>
						<code style="background:#fff; padding:2px 8px; border-radius:4px; font-weight:700; color:#2563eb; font-size:13px;">[awe_global_donate]</code>
						<button type="button" class="button button-small awe-copy-btn" data-text="[awe_global_donate]" style="font-size:11px;">📋 <?php esc_html_e( 'Copy', 'awe-charityflow' ); ?></button>
					</div>
				</div>

				<!-- 2-COLUMN SPLIT WORKSPACE: LEFT SETTINGS (58%) & RIGHT STICKY LIVE PREVIEW (42%) -->
				<div class="awe-builder-split-grid" style="display:grid; grid-template-columns: 1.15fr 0.85fr; gap:28px; align-items:start;">
					
					<!-- LEFT COLUMN: Donate Form Settings -->
					<div class="awe-builder-left-col">
						<form method="post" action="options.php" id="aweDonateFormSettings">
							<?php
							settings_fields( 'awe_cf_settings_donate_form' );
							do_settings_sections( 'awe_cf_settings_donate_form' );
							?>

							<!-- Form Content & Preset Amounts Card -->
							<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:22px 24px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
								<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">
									<h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
										<span>⚙️</span> <?php esc_html_e( 'Form Content & Preset Amounts', 'awe-charityflow' ); ?>
									</h3>
									<span style="background:#f1f5f9; color:#475569; font-size:11.5px; padding:3px 10px; border-radius:20px; font-weight:600; border:1px solid #e2e8f0;">
										[awe_global_donate]
									</span>
								</div>

								<div style="display:grid; grid-template-columns: 1fr; gap:16px; margin-bottom:18px;">
									<div>
										<label style="display:flex; align-items:center; font-weight:600; font-size:12.5px; margin-bottom:6px; color:#334155;">
											<span><?php esc_html_e( 'Form Header Title:', 'awe-charityflow' ); ?></span>
											<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Heading displayed above the donation amount options.', 'awe-charityflow' ); ?></span></span>
										</label>
										<input type="text" id="awe_donate_title_input" name="awe_cf_donate_title" value="<?php echo esc_attr( $donate_title ); ?>" class="regular-text" style="width:100%; padding:7px 10px; font-size:13.5px;">
									</div>
								</div>

								<div style="display:grid; grid-template-columns: 1.2fr 0.8fr; gap:16px; margin-bottom:18px;">
									<div>
										<label style="display:flex; align-items:center; font-weight:600; font-size:12.5px; margin-bottom:6px; color:#334155;">
											<span><?php esc_html_e( 'Preset Donation Amounts (comma-separated):', 'awe-charityflow' ); ?></span>
											<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Amounts for the selection pill buttons, separated by commas.', 'awe-charityflow' ); ?></span></span>
										</label>
										<input type="text" id="awe_donate_presets_input" name="awe_cf_donate_preset_amounts" value="<?php echo esc_attr( $donate_preset_str ); ?>" class="regular-text" style="width:100%; padding:7px 10px; font-size:13.5px;" placeholder="25, 50, 100, 250">
									</div>
									<div>
										<label style="display:flex; align-items:center; font-weight:600; font-size:12.5px; margin-bottom:6px; color:#334155;">
											<span><?php esc_html_e( 'Default Selected Amount ($):', 'awe-charityflow' ); ?></span>
											<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'The amount pre-selected when a donor opens the page.', 'awe-charityflow' ); ?></span></span>
										</label>
										<input type="number" id="awe_donate_default_amt_input" name="awe_cf_donate_default_amount" value="<?php echo esc_attr( $donate_default_amt ); ?>" min="1" step="1" style="width:100%; padding:7px 10px; font-size:13.5px;">
									</div>
								</div>

								<div style="margin-bottom:18px;">
									<label style="display:flex; align-items:center; font-weight:600; font-size:12.5px; margin-bottom:6px; color:#334155;">
										<span><?php esc_html_e( 'Submit Button Text:', 'awe-charityflow' ); ?></span>
										<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Text displayed inside the primary checkout button.', 'awe-charityflow' ); ?></span></span>
									</label>
									<input type="text" id="awe_donate_btn_text_input" name="awe_cf_donate_button_text" value="<?php echo esc_attr( $donate_btn_text ); ?>" class="regular-text" style="width:100%; padding:7px 10px; font-size:13.5px;">
								</div>

								<!-- Destination / Volunteer Dropdown Option -->
								<div style="border-top:1px solid #f1f5f9; padding-top:16px;">
									<label style="display:flex; align-items:center; font-weight:600; font-size:12.5px; margin-bottom:6px; color:#334155;">
										<span><?php esc_html_e( 'Volunteer / Campaign Destination Dropdown:', 'awe-charityflow' ); ?></span>
										<span class="awe-help-tooltip">?<span class="awe-tooltip-bubble"><?php esc_html_e( 'Optionally display a "Designate My Donation To" dropdown listing active volunteer campaigns alongside the General Fund.', 'awe-charityflow' ); ?></span></span>
									</label>
									<select name="awe_cf_donate_enable_destination" id="awe_donate_destination_mode" style="width:100%; padding:7px 10px; font-size:13px;">
										<option value="no" <?php selected( $enable_destination, 'no' ); ?>><?php esc_html_e( '❌ Disabled (Clean Global Donate - Default)', 'awe-charityflow' ); ?></option>
										<option value="yes" <?php selected( $enable_destination, 'yes' ); ?>><?php esc_html_e( '✅ Enabled (Show "Designate My Donation To" Dropdown)', 'awe-charityflow' ); ?></option>
									</select>
									<p class="description" style="font-size:12px; color:#64748b; margin-top:5px;">
										<?php esc_html_e( 'Default is Disabled to keep the form 100% clean and minimal. Enable anytime if you want donors to pick a specific volunteer.', 'awe-charityflow' ); ?>
									</p>
								</div>
							</div>

							<!-- Form Color Scheme & Button Styles Card -->
							<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:22px 24px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
								<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">
									<h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
										<span>🎨</span> <?php esc_html_e( 'Form Color Scheme & Button Styles', 'awe-charityflow' ); ?>
									</h3>
									<span style="font-size:11.5px; color:#64748b;"><?php esc_html_e( 'Real-time sync with live preview', 'awe-charityflow' ); ?></span>
								</div>

								<div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:14px;">
									<!-- Button Background -->
									<div>
										<label style="display:block; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
											<?php esc_html_e( 'Button Background:', 'awe-charityflow' ); ?>
										</label>
										<div style="display:flex; align-items:center; gap:6px;">
											<input type="color" id="awe_donate_color_btn_bg" class="awe-donate-color-sync" data-target="#awe_donate_input_btn_bg" value="<?php echo esc_attr( $donate_btn_bg ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
											<input type="text" id="awe_donate_input_btn_bg" name="awe_cf_donate_btn_bg" value="<?php echo esc_attr( $donate_btn_bg ); ?>" style="flex:1; padding:5px 6px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
										</div>
									</div>

									<!-- Button Hover -->
									<div>
										<label style="display:block; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
											<?php esc_html_e( 'Button Hover Color:', 'awe-charityflow' ); ?>
										</label>
										<div style="display:flex; align-items:center; gap:6px;">
											<input type="color" id="awe_donate_color_btn_hover" class="awe-donate-color-sync" data-target="#awe_donate_input_btn_hover" value="<?php echo esc_attr( $donate_btn_hover_bg ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
											<input type="text" id="awe_donate_input_btn_hover" name="awe_cf_donate_btn_hover_bg" value="<?php echo esc_attr( $donate_btn_hover_bg ); ?>" style="flex:1; padding:5px 6px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
										</div>
									</div>

									<!-- Button Text Color -->
									<div>
										<label style="display:block; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
											<?php esc_html_e( 'Button Text Color:', 'awe-charityflow' ); ?>
										</label>
										<div style="display:flex; align-items:center; gap:6px;">
											<input type="color" id="awe_donate_color_btn_text" class="awe-donate-color-sync" data-target="#awe_donate_input_btn_text" value="<?php echo esc_attr( $donate_btn_text_col ); ?>" style="width:34px; height:32px; padding:1px; border:1px solid #cbd5e1; border-radius:4px; cursor:pointer;">
											<input type="text" id="awe_donate_input_btn_text" name="awe_cf_donate_btn_text_color" value="<?php echo esc_attr( $donate_btn_text_col ); ?>" style="flex:1; padding:5px 6px; font-size:12px; font-family:monospace; border-radius:4px; border:1px solid #cbd5e1;">
										</div>
									</div>

									<!-- Border Radius -->
									<div>
										<label style="display:block; font-weight:600; font-size:12px; margin-bottom:5px; color:#334155;">
											<?php esc_html_e( 'Border Radius (px):', 'awe-charityflow' ); ?>
										</label>
										<div style="display:flex; align-items:center; gap:6px;">
											<input type="number" id="awe_donate_input_radius" name="awe_cf_donate_border_radius" value="<?php echo esc_attr( $donate_radius ); ?>" min="0" max="40" style="width:100%; padding:5px 8px; font-size:12px; border-radius:4px; border:1px solid #cbd5e1;">
											<span style="font-size:12px; color:#64748b; font-weight:600;">px</span>
										</div>
									</div>
								</div>
							</div>

							<!-- Direct Stripe Hosted Checkout & Security Architecture Card -->
							<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:22px 24px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
								<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">
									<h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
										<span>🔒</span> <?php esc_html_e( 'Direct Stripe Checkout & Bot Defense', 'awe-charityflow' ); ?>
									</h3>
									<?php if ( $stripe_configured ) : ?>
										<span style="background:#ecfdf5; color:#047857; font-weight:700; padding:4px 12px; border-radius:20px; font-size:12px; border:1px solid #a7f3d0; display:inline-flex; align-items:center; gap:6px;">
											<span style="width:8px; height:8px; background:#10b981; border-radius:50%; display:inline-block;"></span>
											Stripe Active (<?php echo esc_html( ucfirst( $payment_mode ) ); ?>)
										</span>
									<?php else : ?>
										<span style="background:#fffbeb; color:#b45309; font-weight:700; padding:4px 12px; border-radius:20px; font-size:12px; border:1px solid #fde68a;">
											⚠️ Stripe Keys Missing
										</span>
									<?php endif; ?>
								</div>

								<div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px;">
									<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;">
										<strong style="color:#0f172a; font-size:13px; display:block; margin-bottom:4px;">🛡️ 100% Bot & Crash Proof</strong>
										<span style="font-size:12px; color:#64748b; line-height:1.5; display:block;">
											No card fields are exposed on WordPress. Clicking donate instantly redirects to official Stripe checkout, keeping your server fast and immune to carding bot floods.
										</span>
									</div>

									<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;">
										<strong style="color:#0f172a; font-size:13px; display:block; margin-bottom:4px;">📱 Apple Pay & Google Pay</strong>
										<span style="font-size:12px; color:#64748b; line-height:1.5; display:block;">
											Stripe Hosted Checkout automatically enables Apple Pay, Google Pay, Link, and all international credit cards without extra configuration.
										</span>
									</div>

									<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;">
										<strong style="color:#0f172a; font-size:13px; display:block; margin-bottom:4px;">🧾 501(c)(3) Official Receipts</strong>
										<span style="font-size:12px; color:#64748b; line-height:1.5; display:block;">
											Upon successful donation, Stripe returns the donor to your site with a celebratory modal, downloadable tax-compliant PDF receipt, and instant email delivery.
										</span>
									</div>

									<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;">
										<strong style="color:#0f172a; font-size:13px; display:block; margin-bottom:4px;">🏆 Live Donors Page Sync</strong>
										<span style="font-size:12px; color:#64748b; line-height:1.5; display:block;">
											Every global donation creates an official transaction record and automatically appears in your Elementor Donors Page loop grids (Gold, Silver, Bronze tiers).
										</span>
									</div>
								</div>
							</div>

							<div style="border-top:1px solid #e2e8f0; padding-top:20px;">
								<button type="submit" name="submit" id="submit_donate" class="button button-primary button-hero" style="font-weight:700; font-size:14px; padding:10px 24px; border-radius:6px; background:#2563eb; border-color:#1d4ed8; box-shadow:0 2px 4px rgba(37,99,235,0.2);">
									💾 <?php esc_html_e( 'Save Donate Form Settings', 'awe-charityflow' ); ?>
								</button>
							</div>
						</form>
					</div>

					<!-- RIGHT COLUMN: STICKY LIVE DYNAMIC PREVIEW -->
					<div class="awe-builder-right-col" style="position:sticky; top:35px;">
						<div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,0.06); overflow:hidden;">
							
							<!-- Preview Title Bar -->
							<div style="background:linear-gradient(135deg, #0f172a, #1e293b); color:#fff; padding:14px 18px; display:flex; justify-content:space-between; align-items:center;">
								<div style="display:flex; align-items:center; gap:8px;">
									<span style="display:inline-block; width:8px; height:8px; background:#10b981; border-radius:50%;"></span>
									<strong style="font-size:14px; letter-spacing:0.3px;"><?php esc_html_e( 'Live Donate Form Preview', 'awe-charityflow' ); ?></strong>
								</div>
								<span style="background:rgba(255,255,255,0.15); font-size:11px; padding:3px 8px; border-radius:12px; font-weight:600;">
									[awe_global_donate]
								</span>
							</div>

							<!-- Preview Content Container -->
							<div style="padding:22px; background:#f8fafc; max-height:calc(100vh - 120px); overflow-y:auto;">
								
								<div id="awe-donate-live-card" style="background:transparent; border:none; border-radius:0; padding:0; box-shadow:none;">
									
									<!-- Form Title -->
									<h3 id="awe-donate-preview-title" style="margin:0 0 16px 0; font-size:18px; font-weight:700; color:#0f172a; text-align:left;">
										<?php echo esc_html( $donate_title ); ?>
									</h3>

									<!-- Amount Selector Pills -->
									<div class="awe-preview-pills" style="display:grid; grid-template-columns: repeat(4, 1fr); gap:8px; margin-bottom:20px;">
										<?php foreach ( $preset_array as $amt ) : 
											$is_selected = ( $amt === $donate_default_amt );
										?>
											<button type="button" class="awe-donate-preview-pill <?php echo $is_selected ? 'active' : ''; ?>" data-amt="<?php echo esc_attr( $amt ); ?>" style="padding:8px 0; text-align:center; font-weight:700; font-size:13.5px; border-radius:<?php echo esc_attr( $donate_radius ); ?>px; border:1.5px solid <?php echo $is_selected ? esc_attr( $donate_btn_bg ) : '#cbd5e1'; ?>; background:<?php echo $is_selected ? '#fef2f2' : '#ffffff'; ?>; color:<?php echo $is_selected ? esc_attr( $donate_btn_bg ) : '#334155'; ?>; cursor:pointer; transition:all 0.15s ease;">
												<?php echo esc_html( $currency_symbol . $amt ); ?>
											</button>
										<?php endforeach; ?>
									</div>

									<!-- Optional Dynamic Campaign / Volunteer Destination Dropdown Preview -->
									<div id="awe-preview-donate-destination-wrap" style="margin-bottom:18px; <?php echo ( 'yes' === $enable_destination ) ? '' : 'display:none;'; ?>">
										<label style="display:block; font-weight:600; font-size:13px; margin-bottom:9px; color:#1e293b;">
											<?php esc_html_e( 'Designate My Donation To', 'awe-charityflow' ); ?>
										</label>
										<select disabled style="width:100%; padding:9px 12px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $donate_radius ); ?>px; color:#1e293b; font-size:13px;">
											<option><?php esc_html_e( 'General Building Fund (Where Most Needed)', 'awe-charityflow' ); ?></option>
											<option><?php esc_html_e( 'Volunteer: Jake Richardson (Romania Global Village)', 'awe-charityflow' ); ?></option>
											<option><?php esc_html_e( 'Volunteer: Sarah Jenkins (Amazon Perú Build)', 'awe-charityflow' ); ?></option>
										</select>
									</div>

									<!-- Full Name Input -->
									<div style="margin-bottom:18px;">
										<label style="display:block; font-weight:600; font-size:13px; margin-bottom:9px; color:#1e293b;">
											<?php esc_html_e( 'Full Name *', 'awe-charityflow' ); ?>
										</label>
										<input type="text" disabled value="Sarah Jenkins" style="width:100%; padding:9px 12px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $donate_radius ); ?>px; color:#64748b; font-size:13px;">
									</div>

									<!-- Email Input -->
									<div style="margin-bottom:18px;">
										<label style="display:block; font-weight:600; font-size:13px; margin-bottom:9px; color:#1e293b;">
											<?php esc_html_e( 'Email Address *', 'awe-charityflow' ); ?>
										</label>
										<input type="email" disabled value="sarah.jenkins@example.com" style="width:100%; padding:9px 12px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $donate_radius ); ?>px; color:#64748b; font-size:13px;">
									</div>

									<!-- Message or Dedication Input -->
									<div style="margin-bottom:22px;">
										<label style="display:block; font-weight:600; font-size:13px; margin-bottom:9px; color:#1e293b;">
											<?php esc_html_e( 'Message or Dedication (Optional)', 'awe-charityflow' ); ?>
										</label>
										<input type="text" disabled value="In honor of global community health" style="width:100%; padding:9px 12px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:<?php echo esc_attr( $donate_radius ); ?>px; color:#64748b; font-size:13px;">
									</div>

									<!-- Submit Button -->
									<button type="button" id="awe-donate-preview-btn" style="width:100%; background:<?php echo esc_attr( $donate_btn_bg ); ?>; border:1px solid <?php echo esc_attr( $donate_btn_hover_bg ); ?>; color:<?php echo esc_attr( $donate_btn_text_col ); ?>; font-weight:700; padding:11px 14px; font-size:14px; border-radius:<?php echo esc_attr( $donate_radius ); ?>px; cursor:default; transition:all 0.2s ease;">
										<?php echo esc_html( $donate_btn_text ); ?>
									</button>

									<!-- Trust note -->
									<div style="margin-top:10px; text-align:center; font-size:11px; color:#64748b; display:flex; align-items:center; justify-content:center; gap:5px;">
										<span>🔒</span>
										<span><?php esc_html_e( 'Direct redirect to Official Stripe Hosted Checkout', 'awe-charityflow' ); ?></span>
									</div>

								</div>

								<!-- Informative Callout -->
								<div style="margin-top:14px; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:12px 14px; font-size:12px; color:#065f46; line-height:1.5; display:flex; align-items:flex-start; gap:8px;">
									<span style="font-size:14px;">✅</span>
									<div>
										<strong><?php esc_html_e( 'Zero Bot Risk Guarantee:', 'awe-charityflow' ); ?></strong>
										<span><?php esc_html_e( 'Donors are redirected directly to checkout.stripe.com. Your WordPress server never processes or touches raw card numbers, completely protecting you from bot attacks.', 'awe-charityflow' ); ?></span>
									</div>
								</div>

							</div>

						</div>
					</div>

				</div>

				<!-- Live Preview Interactive Sync Script (Scoped to Donate Form tab) -->
				<script>
				(function($) {
					$(document).ready(function() {
						// Sync Title
						$('#awe_donate_title_input').on('input', function() {
							$('#awe-donate-preview-title').text($(this).val() || 'Make an Impact');
						});

						// Sync Button Text
						$('#awe_donate_btn_text_input').on('input', function() {
							$('#awe-donate-preview-btn').text($(this).val() || 'Continue to Secure Donation');
						});

						// Sync Color Picker to Text Input & Live Preview
						$('.awe-donate-color-sync').on('input change', function() {
							var targetSelector = $(this).data('target');
							var colorVal = $(this).val();
							if (targetSelector) {
								$(targetSelector).val(colorVal);
							}
							updateDonatePreview();
						});

						// Sync Text Hex Inputs to Pickers & Live Preview
						$('#awe_donate_input_btn_bg, #awe_donate_input_btn_hover, #awe_donate_input_btn_text, #awe_donate_input_radius').on('input change', function() {
							var id = $(this).attr('id');
							var val = $(this).val();
							var $picker = $('[data-target="#' + id + '"]');
							if ($picker.length && /^#[0-9A-F]{6}$/i.test(val)) {
								$picker.val(val);
							}
							updateDonatePreview();
						});

						function updateDonatePreview() {
							var bg = $('#awe_donate_input_btn_bg').val() || '#cb4154';
							var hover = $('#awe_donate_input_btn_hover').val() || '#b91c1c';
							var text = $('#awe_donate_input_btn_text').val() || '#ffffff';
							var radius = parseInt($('#awe_donate_input_radius').val(), 10) || 6;

							$('#awe-donate-preview-btn').css({
								'background-color': bg,
								'border-color': hover,
								'color': text,
								'border-radius': radius + 'px'
							});

							$('#awe-donate-live-card input, #awe-donate-live-card select').css('border-radius', radius + 'px');
							$('.awe-donate-preview-pill').css('border-radius', radius + 'px');
							$('.awe-donate-preview-pill.active').css({
								'border-color': bg,
								'color': bg
							});
						}

						// Sync Destination Dropdown Mode to Live Preview
						$('#awe_donate_destination_mode').on('change', function() {
							if ($(this).val() === 'yes') {
								$('#awe-preview-donate-destination-wrap').slideDown(150);
							} else {
								$('#awe-preview-donate-destination-wrap').slideUp(150);
							}
						});

						// Interactive pill toggle in preview
						$(document).on('click', '.awe-donate-preview-pill', function() {
							$('.awe-donate-preview-pill').removeClass('active').css({
								'border-color': '#cbd5e1',
								'background': '#ffffff',
								'color': '#334155'
							});
							var bg = $('#awe_donate_input_btn_bg').val() || '#cb4154';
							$(this).addClass('active').css({
								'border-color': bg,
								'background': '#fef2f2',
								'color': bg
							});
						});
					});
				})(jQuery);
				</script>
			<?php endif; ?>

		</main>

	</div>

	<!-- Enterprise Lead Engineering Signature Footer -->
	<div class="awe-settings-admin-footer" style="margin-top:24px; padding:14px 20px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; font-size:12.5px; color:#64748b;">
		<div style="display:flex; align-items:center; gap:8px;">
			<span style="font-size:16px;">🚀</span>
			<span><strong>AWE CharityFlow Master Enterprise Engine</strong> • Engineered by <strong>Abu Abdullah Akash (Lead WordPress Engineer & Site Architect)</strong>.</span>
		</div>
		<div style="display:flex; align-items:center; gap:14px;">
			<a href="mailto:abuabdullahakash@gmail.com" style="color:#2563eb; text-decoration:none; font-weight:600; display:flex; align-items:center; gap:4px;">
				✉️ abuabdullahakash@gmail.com
			</a>
			<span style="color:#cbd5e1;">|</span>
			<a href="https://www.linkedin.com/in/akash-wpexpert" target="_blank" rel="noopener noreferrer" style="color:#0284c7; text-decoration:none; font-weight:600; display:flex; align-items:center; gap:4px;">
				🌐 LinkedIn: akash-wpexpert
			</a>
		</div>
	</div>
</div>
