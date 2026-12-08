<?php
/**
 * Admin Executive Analytics & Donors Dashboard View with Live Filtering
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ── 1. FETCH CAMPAIGNS DATA ──────────────────────────────────────────
$campaign_counts       = wp_count_posts( 'awe_campaign' );
$total_campaigns_count = (int) ( $campaign_counts->publish ?? 0 ) + (int) ( $campaign_counts->pending ?? 0 ) + (int) ( $campaign_counts->draft ?? 0 );

$campaigns_query = new WP_Query( array(
	'post_type'      => 'awe_campaign',
	'post_status'    => array( 'publish', 'pending', 'draft' ),
	'posts_per_page' => 100,
	'no_found_rows'  => true,
) );
$total_raised_all      = 0;
$total_goal_all        = 0;
$all_donors_raw        = array();
$campaign_list         = array();
$volunteers_list       = array();

if ( $campaigns_query->have_posts() ) {
	while ( $campaigns_query->have_posts() ) {
		$campaigns_query->the_post();
		$c_id     = get_the_ID();
		$vol_name = get_post_meta( $c_id, '_awe_volunteer_name', true );
		if ( empty( $vol_name ) ) {
			$vol_name = get_the_title();
		}
		$trip     = get_post_meta( $c_id, '_awe_trip_title', true );
		$badge    = get_post_meta( $c_id, '_awe_country_badge', true );
		$goal     = floatval( get_post_meta( $c_id, '_awe_target_goal', true ) );
		$raised   = floatval( get_post_meta( $c_id, '_awe_raised_amount', true ) );
		$donors   = get_post_meta( $c_id, '_awe_donors_data', true );
		if ( ! is_array( $donors ) ) {
			$donors = array();
		}

		$total_raised_all += $raised;
		$total_goal_all   += $goal;

		$percent = ( $goal > 0 ) ? min( 100, round( ( $raised / $goal ) * 100 ) ) : 0;

		$campaign_item = array(
			'id'          => $c_id,
			'title'       => get_the_title(),
			'volunteer'   => $vol_name,
			'trip'        => ! empty( $trip ) ? $trip : __( 'General Volunteer Build', 'awe-charityflow' ),
			'badge'       => ! empty( $badge ) ? $badge : 'Global Impact',
			'goal'        => $goal,
			'raised'      => $raised,
			'percent'     => $percent,
			'supporters'  => count( $donors ),
			'donors'      => $donors,
			'status'      => get_post_status( $c_id ),
			'edit_link'   => get_edit_post_link( $c_id ),
			'view_link'   => get_permalink( $c_id ),
		);

		$campaign_list[] = $campaign_item;

		if ( ! in_array( $vol_name, $volunteers_list, true ) ) {
			$volunteers_list[] = $vol_name;
		}

		foreach ( $donors as $d ) {
			$d_name   = ! empty( $d['name'] ) ? trim( $d['name'] ) : __( 'Anonymous Supporter', 'awe-charityflow' );
			$d_amt    = isset( $d['amount'] ) ? floatval( $d['amount'] ) : 0;
			$d_date   = isset( $d['date'] ) ? $d['date'] : '';
			$d_msg    = isset( $d['message'] ) ? $d['message'] : '';

			$all_donors_raw[] = array(
				'name'        => $d_name,
				'amount'      => $d_amt,
				'volunteer'   => $vol_name,
				'campaign'    => get_the_title(),
				'campaign_id' => $c_id,
				'date'        => $d_date,
				'message'     => $d_msg,
			);
		}
	}
	wp_reset_postdata();
}

// ── 2. FETCH ALL TRANSACTIONS LOG ─────────────────────────────────────
$transactions_query = new WP_Query( array(
	'post_type'      => 'awe_donation',
	'post_status'    => 'publish',
	'posts_per_page' => 200,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );

$all_transactions = array();
if ( $transactions_query->have_posts() ) {
	while ( $transactions_query->have_posts() ) {
		$transactions_query->the_post();
		$t_id   = get_the_ID();
		$c_id   = get_post_meta( $t_id, '_awe_campaign_id', true );
		$c_post = $c_id ? get_post( $c_id ) : null;
		$c_name = $c_post ? get_post_meta( $c_id, '_awe_volunteer_name', true ) : '';
		if ( empty( $c_name ) && $c_post ) {
			$c_name = $c_post->post_title;
		}

		$all_transactions[] = array(
			'id'          => $t_id,
			'title'       => get_the_title(),
			'campaign_id' => (int) $c_id,
			'volunteer'   => ! empty( $c_name ) ? $c_name : __( 'General Fund', 'awe-charityflow' ),
			'amount'      => floatval( get_post_meta( $t_id, '_awe_donation_amount', true ) ),
			'donor_name'  => get_post_meta( $t_id, '_awe_donor_name', true ),
			'donor_email' => get_post_meta( $t_id, '_awe_donor_email', true ),
			'gateway'     => get_post_meta( $t_id, '_awe_gateway', true ),
			'receipt_no'  => get_post_meta( $t_id, '_awe_receipt_no', true ),
			'mode'        => get_post_meta( $t_id, '_awe_payment_mode', true ),
			'date'        => get_the_date( 'M j, Y g:i A' ),
		);
	}
	wp_reset_postdata();
}

$currency = get_option( 'awe_cf_currency_symbol', '$' );
$pay_mode = get_option( 'awe_cf_payment_mode', 'test' );

// Check for initial URL filter
$initial_camp_filter = isset( $_GET['campaign_id'] ) ? absint( $_GET['campaign_id'] ) : 0;
$initial_vol_filter  = isset( $_GET['volunteer'] ) ? sanitize_text_field( wp_unslash( $_GET['volunteer'] ) ) : '';
?>

<style type="text/css">
/* Self-contained CharityFlow Dashboard Styles (Immune to theme/caching conflicts) */
.awe-admin-wrap {
	margin: 20px 24px 30px 10px !important;
	max-width: 100% !important;
	width: auto !important;
	box-sizing: border-box !important;
	font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
}
.awe-admin-wrap * {
	box-sizing: border-box;
}
.awe-admin-header-flex {
	display: flex !important;
	justify-content: space-between !important;
	align-items: center !important;
	flex-wrap: wrap !important;
	gap: 1rem !important;
	margin-bottom: 1.5rem !important;
}
.awe-admin-header-flex h1 {
	font-size: 1.85rem !important;
	font-weight: 800 !important;
	color: #0f172a !important;
	margin: 0 !important;
	display: flex !important;
	align-items: center !important;
	gap: 0.5rem !important;
}
.awe-version-tag {
	background: #cb4154 !important;
	color: #ffffff !important;
	font-size: 0.72rem !important;
	padding: 0.2rem 0.6rem !important;
	border-radius: 9999px !important;
	font-weight: 700 !important;
	letter-spacing: 0.5px !important;
}
.awe-subtitle {
	color: #64748b !important;
	font-size: 0.95rem !important;
	margin: 0.35rem 0 0 0 !important;
}
.awe-header-actions {
	display: flex !important;
	gap: 0.5rem !important;
}
.awe-banner {
	display: flex !important;
	align-items: center !important;
	gap: 12px !important;
	padding: 14px 18px !important;
	border-radius: 8px !important;
	margin-bottom: 20px !important;
	border: 1px solid transparent !important;
}
.awe-banner-warning {
	background: #fef9c3 !important;
	border-color: #f59e0b !important;
	color: #78350f !important;
}
.awe-banner-warning strong { color: #92400e !important; }
.awe-banner-warning p { margin: 2px 0 0 0 !important; font-size: 0.88rem !important; }
.awe-banner-success {
	background: #ecfdf5 !important;
	border-color: #10b981 !important;
	color: #065f46 !important;
}
.awe-banner-success strong { color: #047857 !important; }
.awe-banner-success p { margin: 2px 0 0 0 !important; font-size: 0.88rem !important; }
.awe-banner-icon { font-size: 1.6rem !important; }

/* Filter Toolbar */
.awe-filter-toolbar {
	background: #ffffff !important;
	border: 1px solid #cbd5e1 !important;
	border-radius: 12px !important;
	padding: 18px 22px !important;
	margin-bottom: 24px !important;
	box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04) !important;
}
.awe-filter-toolbar-header {
	display: flex !important;
	justify-content: space-between !important;
	align-items: center !important;
	flex-wrap: wrap !important;
	gap: 8px !important;
	margin-bottom: 14px !important;
	padding-bottom: 10px !important;
	border-bottom: 1px solid #f1f5f9 !important;
}
.awe-filter-title {
	font-size: 0.95rem !important;
	font-weight: 800 !important;
	color: #0f172a !important;
}
.awe-active-filter-pill {
	background: #eff6ff !important;
	color: #1d4ed8 !important;
	border: 1px solid #bfdbfe !important;
	font-size: 0.82rem !important;
	font-weight: 700 !important;
	padding: 0.25rem 0.75rem !important;
	border-radius: 9999px !important;
}
.awe-filter-controls-grid {
	display: grid !important;
	grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)) !important;
	gap: 14px !important;
}
.awe-filter-field label {
	display: block !important;
	font-size: 0.8rem !important;
	font-weight: 700 !important;
	color: #475569 !important;
	margin-bottom: 5px !important;
	text-transform: uppercase !important;
	letter-spacing: 0.4px !important;
}
.awe-admin-select, .awe-admin-input {
	width: 100% !important;
	padding: 8px 12px !important;
	border: 1px solid #cbd5e1 !important;
	border-radius: 6px !important;
	background: #ffffff !important;
	font-size: 0.9rem !important;
	color: #1e293b !important;
	min-height: 38px !important;
}
.awe-admin-select:focus, .awe-admin-input:focus {
	border-color: #cb4154 !important;
	outline: none !important;
	box-shadow: 0 0 0 2px rgba(203, 65, 84, 0.15) !important;
}

/* KPI Cards Grid */
.awe-kpi-grid {
	display: grid !important;
	grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)) !important;
	gap: 16px !important;
	margin-bottom: 24px !important;
}
.awe-kpi-card {
	background: #ffffff !important;
	border: 1px solid #e2e8f0 !important;
	border-radius: 12px !important;
	padding: 20px 22px !important;
	display: flex !important;
	align-items: center !important;
	gap: 16px !important;
	box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04) !important;
}
.awe-kpi-icon {
	width: 54px !important;
	height: 54px !important;
	border-radius: 12px !important;
	display: flex !important;
	align-items: center !important;
	justify-content: center !important;
	font-size: 1.7rem !important;
	flex-shrink: 0 !important;
}
.awe-kpi-info { flex: 1 !important; }
.awe-kpi-label {
	display: block !important;
	font-size: 0.8rem !important;
	font-weight: 700 !important;
	color: #64748b !important;
	text-transform: uppercase !important;
	letter-spacing: 0.5px !important;
	margin-bottom: 2px !important;
}
.awe-kpi-value {
	margin: 0 !important;
	font-size: 1.85rem !important;
	font-weight: 800 !important;
	line-height: 1.15 !important;
}
.awe-kpi-sub {
	display: block !important;
	font-size: 0.8rem !important;
	color: #94a3b8 !important;
	margin-top: 4px !important;
}

/* Columns & Boxes */
.awe-dashboard-columns {
	display: grid !important;
	grid-template-columns: 1fr 1fr !important;
	gap: 24px !important;
}
@media (max-width: 1024px) {
	.awe-dashboard-columns {
		grid-template-columns: 1fr !important;
	}
}
.awe-dashboard-box {
	background: #ffffff !important;
	border: 1px solid #e2e8f0 !important;
	border-radius: 12px !important;
	padding: 22px !important;
	box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04) !important;
}
.awe-box-header {
	display: flex !important;
	justify-content: space-between !important;
	align-items: center !important;
	margin-bottom: 16px !important;
	border-bottom: 2px solid #f1f5f9 !important;
	padding-bottom: 12px !important;
}
.awe-box-header h3 {
	margin: 0 !important;
	font-size: 1.2rem !important;
	font-weight: 800 !important;
	color: #0f172a !important;
}
.awe-badge-pill {
	background: #f1f5f9 !important;
	color: #475569 !important;
	font-size: 0.78rem !important;
	font-weight: 700 !important;
	padding: 0.2rem 0.65rem !important;
	border-radius: 9999px !important;
}

/* Tiers Bar */
.awe-tiers-bar {
	display: flex !important;
	gap: 8px !important;
	margin-bottom: 16px !important;
	flex-wrap: wrap !important;
}
.awe-tier-badge {
	flex: 1 !important;
	min-width: 130px !important;
	padding: 8px 12px !important;
	border-radius: 8px !important;
	font-size: 0.82rem !important;
	border: 1px solid transparent !important;
	display: flex !important;
	align-items: center !important;
	gap: 6px !important;
}
.awe-tier-gold { background: #fffbeb !important; border-color: #fde68a !important; color: #92400e !important; }
.awe-tier-silver { background: #f8fafc !important; border-color: #cbd5e1 !important; color: #334155 !important; }
.awe-tier-bronze { background: #fff7ed !important; border-color: #ffedd5 !important; color: #9a3412 !important; }

/* Badges & Pills */
.awe-pill {
	display: inline-block !important;
	font-size: 0.75rem !important;
	font-weight: 800 !important;
	padding: 0.2rem 0.65rem !important;
	border-radius: 9999px !important;
	letter-spacing: 0.3px !important;
	white-space: nowrap !important;
}
.awe-pill-gold { background: #fef3c7 !important; color: #b45309 !important; border: 1px solid #fde68a !important; }
.awe-pill-silver { background: #f1f5f9 !important; color: #475569 !important; border: 1px solid #cbd5e1 !important; }
.awe-pill-bronze { background: #ffedd5 !important; color: #c2410c !important; border: 1px solid #fed7aa !important; }
.awe-pill-supporter { background: #ecfdf5 !important; color: #047857 !important; border: 1px solid #a7f3d0 !important; }
.awe-badge-gw {
	display: inline-block !important;
	font-size: 0.78rem !important;
	font-weight: 700 !important;
	background: #f1f5f9 !important;
	color: #334155 !important;
	padding: 0.15rem 0.5rem !important;
	border-radius: 4px !important;
}
.awe-mini-progress {
	width: 100% !important;
	height: 8px !important;
	background: #f1f5f9 !important;
	border-radius: 9999px !important;
	overflow: hidden !important;
	position: relative !important;
}
.awe-mini-progress-fill {
	height: 100% !important;
	background: linear-gradient(90deg, #cb4154 0%, #e11d48 100%) !important;
	border-radius: 9999px !important;
}
.awe-table td, .awe-table th {
	padding: 10px 12px !important;
	vertical-align: middle !important;
}

/* Transactions Table Pagination Controls */
.awe-tx-page-btn {
	display: inline-flex !important;
	align-items: center !important;
	justify-content: center !important;
	padding: 5px 12px !important;
	border: 1px solid #cbd5e1 !important;
	background: #ffffff !important;
	color: #334155 !important;
	border-radius: 6px !important;
	cursor: pointer !important;
	font-size: 12.5px !important;
	font-weight: 600 !important;
	transition: all 0.15s ease !important;
	line-height: 1.2 !important;
	text-decoration: none !important;
}
.awe-tx-page-btn:hover:not(:disabled):not(.is-active) {
	background: #f1f5f9 !important;
	border-color: #94a3b8 !important;
	color: #0f172a !important;
}
.awe-tx-page-btn.is-active {
	background: #cb4154 !important;
	border-color: #b91c1c !important;
	color: #ffffff !important;
	cursor: default !important;
}
.awe-tx-page-btn:disabled {
	opacity: 0.45 !important;
	cursor: not-allowed !important;
	background: #f8fafc !important;
	border-color: #e2e8f0 !important;
}
</style>

<div class="wrap awe-admin-wrap">

	<!-- Top Header Area -->
	<div class="awe-admin-header-flex">
		<div>
			<h1>📊 <?php esc_html_e( 'CharityFlow Analytics & Donors Hub', 'awe-charityflow' ); ?> <span class="awe-version-tag">v<?php echo esc_html( AWE_CF_VERSION ); ?></span></h1>
			<p class="awe-subtitle"><?php esc_html_e( 'Real-time peer-to-peer volunteer performance, donor rankings, and dynamic campaign filters.', 'awe-charityflow' ); ?></p>
		</div>
		<div class="awe-header-actions">
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=awe_campaign' ) ); ?>" class="button button-primary">
				➕ <?php esc_html_e( 'Add Volunteer Campaign', 'awe-charityflow' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=awe-charityflow-settings' ) ); ?>" class="button button-secondary">
				⚙️ <?php esc_html_e( 'Settings Hub', 'awe-charityflow' ); ?>
			</a>
		</div>
	</div>

	<!-- Payment Mode Notice Banner -->
	<?php if ( 'test' === $pay_mode ) : ?>
		<div class="awe-banner awe-banner-warning">
			<span class="awe-banner-icon">🧪</span>
			<div>
				<strong><?php esc_html_e( 'TEST / DEMO MODE IS CURRENTLY ACTIVE', 'awe-charityflow' ); ?></strong>
				<p><?php esc_html_e( 'All donations on frontend are simulated for testing. To accept live real card charges, enter your Stripe keys in Settings Hub.', 'awe-charityflow' ); ?></p>
			</div>
		</div>
	<?php else : ?>
		<div class="awe-banner awe-banner-success">
			<span class="awe-banner-icon">💳</span>
			<div>
				<strong><?php esc_html_e( 'LIVE PRODUCTION MODE ACTIVE', 'awe-charityflow' ); ?></strong>
				<p><?php esc_html_e( 'Real payments are securely processed via Stripe & PayPal.', 'awe-charityflow' ); ?></p>
			</div>
		</div>
	<?php endif; ?>

	<!-- ==================== INTERACTIVE FILTER TOOLBAR ==================== -->
	<div class="awe-filter-toolbar">
		<div class="awe-filter-toolbar-header">
			<span class="awe-filter-title">🔍 <?php esc_html_e( 'Filter Analytics & Donors By Campaign / Volunteer:', 'awe-charityflow' ); ?></span>
			<span id="aweActiveFilterLabel" class="awe-active-filter-pill"><?php esc_html_e( 'Showing: All Campaigns (Overview)', 'awe-charityflow' ); ?></span>
		</div>
		
		<div class="awe-filter-controls-grid">
			<!-- 1. Select Campaign Dropdown -->
			<div class="awe-filter-field">
				<label for="aweFilterCampaign"><strong><?php esc_html_e( 'Campaign / Fundraising:', 'awe-charityflow' ); ?></strong></label>
				<select id="aweFilterCampaign" class="awe-admin-select" onchange="aweAdminDash.applyFilters();">
					<option value="all"><?php esc_html_e( '🌟 All Campaigns (Overview)', 'awe-charityflow' ); ?></option>
					<?php foreach ( $campaign_list as $c ) : ?>
						<option value="<?php echo esc_attr( $c['id'] ); ?>" data-volunteer="<?php echo esc_attr( $c['volunteer'] ); ?>" <?php selected( $initial_camp_filter, $c['id'] ); ?>>
							<?php echo esc_html( $c['volunteer'] . ' — ' . $c['trip'] . ' (' . $currency . number_format( $c['raised'] ) . ' raised)' ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- 2. Select Volunteer Leader Dropdown -->
			<div class="awe-filter-field">
				<label for="aweFilterVolunteer"><strong><?php esc_html_e( 'Volunteer Leader:', 'awe-charityflow' ); ?></strong></label>
				<select id="aweFilterVolunteer" class="awe-admin-select" onchange="aweAdminDash.onVolunteerChange();">
					<option value="all"><?php esc_html_e( '👤 All Volunteer Leaders', 'awe-charityflow' ); ?></option>
					<?php foreach ( $volunteers_list as $v ) : ?>
						<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $initial_vol_filter, $v ); ?>>
							<?php echo esc_html( $v ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- 3. Filter by Donor Tier -->
			<div class="awe-filter-field">
				<label for="aweFilterTier"><strong><?php esc_html_e( 'Donor Tier:', 'awe-charityflow' ); ?></strong></label>
				<select id="aweFilterTier" class="awe-admin-select" onchange="aweAdminDash.applyFilters();">
					<option value="all"><?php esc_html_e( '🏆 All Tiers (Gold, Silver, Bronze)', 'awe-charityflow' ); ?></option>
					<option value="gold"><?php esc_html_e( '🥇 Gold Donors ($1,000+)', 'awe-charityflow' ); ?></option>
					<option value="silver"><?php esc_html_e( '🥈 Silver Donors ($500 - $999)', 'awe-charityflow' ); ?></option>
					<option value="bronze"><?php esc_html_e( '🥉 Bronze Donors ($0 - $499)', 'awe-charityflow' ); ?></option>
				</select>
			</div>

			<!-- 4. Search Donor & Reset -->
			<div class="awe-filter-field" style="display:flex; align-items:flex-end; gap:8px;">
				<input type="text" id="aweSearchDonor" placeholder="<?php esc_attr_e( 'Search donor name...', 'awe-charityflow' ); ?>" class="awe-admin-input" oninput="aweAdminDash.applyFilters();">
				<button type="button" class="button" onclick="aweAdminDash.resetFilters();" title="<?php esc_attr_e( 'Reset all filters', 'awe-charityflow' ); ?>">
					🔄 <?php esc_html_e( 'Reset', 'awe-charityflow' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- 4 KEY KPI CARDS (DYNAMIICALLY FILTERABLE) -->
	<div class="awe-kpi-grid">
		<div class="awe-kpi-card">
			<div class="awe-kpi-icon" style="background:#ecfdf5; color:#059669;">💰</div>
			<div class="awe-kpi-info">
				<span class="awe-kpi-label"><?php esc_html_e( 'Total Funds Raised', 'awe-charityflow' ); ?></span>
				<h2 class="awe-kpi-value" id="kpiTotalRaised" style="color:#059669;"><?php echo esc_html( $currency . number_format( $total_raised_all, 2 ) ); ?></h2>
				<span class="awe-kpi-sub" id="kpiTargetGoal"><?php printf( esc_html__( 'Target Goal: %s', 'awe-charityflow' ), esc_html( $currency . number_format( $total_goal_all ) ) ); ?></span>
			</div>
		</div>

		<div class="awe-kpi-card">
			<div class="awe-kpi-icon" style="background:#eff6ff; color:#2563eb;">🚀</div>
			<div class="awe-kpi-info">
				<span class="awe-kpi-label"><?php esc_html_e( 'Fundraising Goal Progress', 'awe-charityflow' ); ?></span>
				<h2 class="awe-kpi-value" id="kpiGoalPercent" style="color:#2563eb;">
					<?php
					$overall_pct = ( $total_goal_all > 0 ) ? round( ( $total_raised_all / $total_goal_all ) * 100 ) : 0;
					echo esc_html( $overall_pct . '%' );
					?>
				</h2>
				<span class="awe-kpi-sub" id="kpiCampaignsCount"><?php printf( esc_html__( '%d Active campaigns', 'awe-charityflow' ), $total_campaigns_count ); ?></span>
			</div>
		</div>

		<div class="awe-kpi-card">
			<div class="awe-kpi-icon" style="background:#fff1f2; color:#cb4154;">👥</div>
			<div class="awe-kpi-info">
				<span class="awe-kpi-label"><?php esc_html_e( 'Supporters / Donors', 'awe-charityflow' ); ?></span>
				<h2 class="awe-kpi-value" id="kpiSupportersCount" style="color:#cb4154;"><?php echo esc_html( count( $all_donors_raw ) ); ?></h2>
				<span class="awe-kpi-sub" id="kpiDonationsCount"><?php printf( esc_html__( '%d contributions logged', 'awe-charityflow' ), count( $all_donors_raw ) ); ?></span>
			</div>
		</div>

		<div class="awe-kpi-card">
			<div class="awe-kpi-icon" style="background:#fef3c7; color:#d97706;">🏆</div>
			<div class="awe-kpi-info">
				<span class="awe-kpi-label"><?php esc_html_e( 'Average Donation Gift', 'awe-charityflow' ); ?></span>
				<h2 class="awe-kpi-value" id="kpiAverageDonation" style="color:#d97706;">
					<?php
					$avg = ( count( $all_donors_raw ) > 0 ) ? ( $total_raised_all / count( $all_donors_raw ) ) : 0;
					echo esc_html( $currency . number_format( $avg, 2 ) );
					?>
				</h2>
				<span class="awe-kpi-sub"><?php esc_html_e( 'Per supporter gift', 'awe-charityflow' ); ?></span>
			</div>
		</div>
	</div>

	<!-- 2-COLUMN SECTION: TOP DONOR RANKINGS + CAMPAIGN PROGRESS -->
	<div class="awe-dashboard-columns">

		<!-- LEFT COLUMN: TOP DONORS & RECOGNITION TIERS (FILTERABLE) -->
		<div class="awe-dashboard-box">
			<div class="awe-box-header">
				<h3>🏆 <?php esc_html_e( 'Top Donors Ranking (Recognition Tiers)', 'awe-charityflow' ); ?></h3>
				<span class="awe-badge-pill" id="donorsCountBadge"><?php printf( esc_html__( '%d Donors', 'awe-charityflow' ), count( $all_donors_raw ) ); ?></span>
			</div>

			<!-- Tiers Summary Bar -->
			<div class="awe-tiers-bar">
				<div class="awe-tier-badge awe-tier-gold" onclick="aweAdminDash.quickFilterTier('gold');" style="cursor:pointer;" title="Click to filter Gold donors">
					🥇 <strong><?php esc_html_e( 'Gold ($1,000+):', 'awe-charityflow' ); ?></strong> <span id="tierGoldCount">0</span>
				</div>
				<div class="awe-tier-badge awe-tier-silver" onclick="aweAdminDash.quickFilterTier('silver');" style="cursor:pointer;" title="Click to filter Silver donors">
					🥈 <strong><?php esc_html_e( 'Silver ($500+):', 'awe-charityflow' ); ?></strong> <span id="tierSilverCount">0</span>
				</div>
				<div class="awe-tier-badge awe-tier-bronze" onclick="aweAdminDash.quickFilterTier('bronze');" style="cursor:pointer;" title="Click to filter Bronze donors">
					🥉 <strong><?php esc_html_e( 'Bronze ($0 - $499):', 'awe-charityflow' ); ?></strong> <span id="tierBronzeCount">0</span>
				</div>
			</div>

			<div id="donorsTableContainer">
				<table class="wp-list-table widefat fixed striped awe-table" id="aweDonorsTable">
					<thead>
						<tr>
							<th style="width:45px;"><strong>#</strong></th>
							<th><strong><?php esc_html_e( 'Donor Name', 'awe-charityflow' ); ?></strong></th>
							<th style="width:130px;"><strong><?php esc_html_e( 'Tier', 'awe-charityflow' ); ?></strong></th>
							<th style="width:130px; text-align:right;"><strong><?php esc_html_e( 'Total Donated', 'awe-charityflow' ); ?></strong></th>
						</tr>
					</thead>
					<tbody id="aweDonorsTableBody">
						<!-- Populated dynamically by JS based on filters -->
					</tbody>
				</table>
			</div>
		</div>

		<!-- RIGHT COLUMN: VOLUNTEER CAMPAIGNS PERFORMANCE -->
		<div class="awe-dashboard-box">
			<div class="awe-box-header">
				<h3>❤️ <?php esc_html_e( 'Volunteer Leaders & Campaign Breakdown', 'awe-charityflow' ); ?></h3>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_campaign' ) ); ?>" class="button button-small">
					<?php esc_html_e( 'Manage All', 'awe-charityflow' ); ?>
				</a>
			</div>

			<table class="wp-list-table widefat fixed striped awe-table" id="aweCampaignsTable">
				<thead>
					<tr>
						<th><strong><?php esc_html_e( 'Volunteer Leader / Trip', 'awe-charityflow' ); ?></strong></th>
						<th style="width:140px;"><strong><?php esc_html_e( 'Progress', 'awe-charityflow' ); ?></strong></th>
						<th style="width:125px; text-align:right;"><strong><?php esc_html_e( 'Raised / Goal', 'awe-charityflow' ); ?></strong></th>
					</tr>
				</thead>
				<tbody id="aweCampaignsTableBody">
					<?php foreach ( $campaign_list as $c ) : ?>
						<tr class="awe-camp-row" data-camp-id="<?php echo esc_attr( $c['id'] ); ?>" data-volunteer="<?php echo esc_attr( $c['volunteer'] ); ?>">
							<td>
								<strong><a href="<?php echo esc_url( $c['edit_link'] ); ?>"><?php echo esc_html( $c['volunteer'] ); ?></a></strong>
								<div style="font-size:0.8rem; color:#64748b;">
									📍 <?php echo esc_html( $c['badge'] ); ?> • 👥 <?php echo esc_html( $c['supporters'] ); ?> supporters
								</div>
							</td>
							<td>
								<div style="display:flex; justify-content:space-between; font-size:0.8rem; margin-bottom:3px; font-weight:700;">
									<span><?php echo esc_html( $c['percent'] ); ?>%</span>
								</div>
								<div class="awe-mini-progress">
									<div class="awe-mini-progress-fill" style="width: <?php echo esc_attr( $c['percent'] ); ?>%;"></div>
								</div>
							</td>
							<td style="text-align:right;">
								<strong style="color:#1e293b;"><?php echo esc_html( $currency . number_format( $c['raised'] ) ); ?></strong>
								<div style="font-size:0.75rem; color:#64748b;">of <?php echo esc_html( $currency . number_format( $c['goal'] ) ); ?></div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<!-- BOTTOM SECTION: RECENT DONATION AUDIT LOG & TRANSACTIONS (FILTERABLE) -->
	<div class="awe-dashboard-box" style="margin-top:24px;">
		<div class="awe-box-header">
			<h3>📜 <?php esc_html_e( 'Live Donation Transactions & Receipts Ledger', 'awe-charityflow' ); ?></h3>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_donation' ) ); ?>" class="button button-small">
				<?php esc_html_e( 'View Full Audit Trail', 'awe-charityflow' ); ?>
			</a>
		</div>

		<table class="wp-list-table widefat fixed striped awe-table" id="aweTransactionsTable">
			<thead>
				<tr>
					<th style="width:130px;"><strong><?php esc_html_e( 'Receipt No', 'awe-charityflow' ); ?></strong></th>
					<th><strong><?php esc_html_e( 'Donor Name & Email', 'awe-charityflow' ); ?></strong></th>
					<th><strong><?php esc_html_e( 'Designated Campaign', 'awe-charityflow' ); ?></strong></th>
					<th style="width:100px;"><strong><?php esc_html_e( 'Gateway', 'awe-charityflow' ); ?></strong></th>
					<th style="width:90px;"><strong><?php esc_html_e( 'Mode', 'awe-charityflow' ); ?></strong></th>
					<th style="width:145px;"><strong><?php esc_html_e( 'Date', 'awe-charityflow' ); ?></strong></th>
					<th style="width:110px; text-align:right;"><strong><?php esc_html_e( 'Amount', 'awe-charityflow' ); ?></strong></th>
				</tr>
			</thead>
			<tbody id="aweTransactionsTableBody">
				<!-- Rendered dynamically by JS -->
			</tbody>
		</table>

		<!-- Dynamic Pagination Bar (Max 20 Transactions Per Page) -->
		<div id="aweTxPaginationBar" style="display:flex; justify-content:space-between; align-items:center; padding:12px 18px; border-top:1px solid #e2e8f0; background:#f8fafc; font-size:12.5px; color:#64748b; flex-wrap:wrap; gap:10px;">
			<div id="aweTxPageInfo" style="font-weight:500;">
				<?php esc_html_e( 'Showing', 'awe-charityflow' ); ?> <strong id="aweTxStart" style="color:#0f172a;">1</strong> <?php esc_html_e( 'to', 'awe-charityflow' ); ?> <strong id="aweTxEnd" style="color:#0f172a;">20</strong> <?php esc_html_e( 'of', 'awe-charityflow' ); ?> <strong id="aweTxTotal" style="color:#0f172a;">0</strong> <?php esc_html_e( 'transactions (Max 20 per page)', 'awe-charityflow' ); ?>
			</div>
			<div id="aweTxPaginationControls" style="display:flex; gap:5px; align-items:center;">
				<!-- Buttons populated dynamically by JS -->
			</div>
		</div>
	</div>

</div>

<!-- JSON DATA EMBED FOR INSTANT REAL-TIME FILTERING -->
<script type="text/javascript">
window.aweDashboardData = {
	currency: <?php echo json_encode( $currency ); ?>,
	campaigns: <?php echo json_encode( $campaign_list ); ?>,
	donors: <?php echo json_encode( $all_donors_raw ); ?>,
	transactions: <?php echo json_encode( $all_transactions ); ?>
};

(function() {
	var DATA = window.aweDashboardData || {};
	var CURR = DATA.currency || '$';

	function escHtml(str) {
		if (str === null || str === undefined) return '';
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	window.aweAdminDash = {
		init: function() {
			this.applyFilters();
		},

		onVolunteerChange: function() {
			var volSelect = document.getElementById('aweFilterVolunteer');
			var campSelect = document.getElementById('aweFilterCampaign');
			if (!volSelect || !campSelect) return;

			var selectedVol = volSelect.value;
			if (selectedVol !== 'all') {
				// Find matching campaign
				for (var i = 0; i < campSelect.options.length; i++) {
					if (campSelect.options[i].getAttribute('data-volunteer') === selectedVol) {
						campSelect.selectedIndex = i;
						break;
					}
				}
			} else {
				campSelect.value = 'all';
			}
			this.applyFilters();
		},

		quickFilterTier: function(tier) {
			var tierSelect = document.getElementById('aweFilterTier');
			if (tierSelect) {
				tierSelect.value = tier;
				this.applyFilters();
			}
		},

		resetFilters: function() {
			var campSelect = document.getElementById('aweFilterCampaign');
			var volSelect  = document.getElementById('aweFilterVolunteer');
			var tierSelect = document.getElementById('aweFilterTier');
			var searchInp  = document.getElementById('aweSearchDonor');

			if (campSelect) campSelect.value = 'all';
			if (volSelect)  volSelect.value = 'all';
			if (tierSelect) tierSelect.value = 'all';
			if (searchInp)  searchInp.value = '';

			this.applyFilters();
		},

		applyFilters: function() {
			var campVal = document.getElementById('aweFilterCampaign') ? document.getElementById('aweFilterCampaign').value : 'all';
			var volVal  = document.getElementById('aweFilterVolunteer') ? document.getElementById('aweFilterVolunteer').value : 'all';
			var tierVal = document.getElementById('aweFilterTier') ? document.getElementById('aweFilterTier').value : 'all';
			var searchQ = document.getElementById('aweSearchDonor') ? document.getElementById('aweSearchDonor').value.trim().toLowerCase() : '';

			var filteredCampaigns = DATA.campaigns || [];
			var filteredDonors = DATA.donors || [];
			var filteredTxs = DATA.transactions || [];

			var activeLabel = 'Showing: All Campaigns (Overview)';

			// Filter by Campaign ID
			if (campVal !== 'all') {
				var campId = parseInt(campVal, 10);
				filteredCampaigns = filteredCampaigns.filter(function(c) { return c.id === campId; });
				filteredDonors = filteredDonors.filter(function(d) { return d.campaign_id === campId; });
				filteredTxs = filteredTxs.filter(function(t) { return t.campaign_id === campId; });

				if (filteredCampaigns.length > 0) {
					activeLabel = 'Showing: ' + filteredCampaigns[0].volunteer + ' (' + filteredCampaigns[0].trip + ')';
				}
			} else if (volVal !== 'all') {
				filteredCampaigns = filteredCampaigns.filter(function(c) { return c.volunteer === volVal; });
				filteredDonors = filteredDonors.filter(function(d) { return d.volunteer === volVal; });
				filteredTxs = filteredTxs.filter(function(t) { return t.volunteer === volVal; });
				activeLabel = 'Showing Volunteer: ' + volVal;
			}

			// Update Active Filter Label Pill
			var labelEl = document.getElementById('aweActiveFilterLabel');
			if (labelEl) labelEl.innerText = activeLabel;

			// ── 1. Calculate & Update KPI Cards ──────────────────────
			var totalRaised = 0;
			var totalGoal = 0;
			filteredCampaigns.forEach(function(c) {
				totalRaised += (c.raised || 0);
				totalGoal += (c.goal || 0);
			});

			var pct = totalGoal > 0 ? Math.round((totalRaised / totalGoal) * 100) : 0;
			var supportersCount = filteredDonors.length;
			var avgGift = supportersCount > 0 ? (totalRaised / supportersCount) : 0;

			var setTxt = function(id, text) { var el = document.getElementById(id); if (el) el.innerText = text; };
			setTxt('kpiTotalRaised', CURR + totalRaised.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
			setTxt('kpiTargetGoal', 'Target Goal: ' + CURR + totalGoal.toLocaleString());
			setTxt('kpiGoalPercent', pct + '%');
			setTxt('kpiCampaignsCount', filteredCampaigns.length + ' Campaign' + (filteredCampaigns.length === 1 ? '' : 's'));
			setTxt('kpiSupportersCount', supportersCount);
			setTxt('kpiDonationsCount', supportersCount + ' gifts logged');
			setTxt('kpiAverageDonation', CURR + avgGift.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));

			// ── 2. Aggregate Top Donors ──────────────────────────────
			var aggMap = {};
			filteredDonors.forEach(function(d) {
				var name = d.name || 'Anonymous';
				var k = name.toLowerCase();
				if (!aggMap[k]) {
					aggMap[k] = { name: name, total: 0, campaigns: [], latestDate: d.date };
				}
				aggMap[k].total += (d.amount || 0);
				if (aggMap[k].campaigns.indexOf(d.campaign || d.volunteer) === -1) {
					aggMap[k].campaigns.push(d.campaign || d.volunteer);
				}
			});

			var aggList = [];
			for (var k in aggMap) { aggList.push(aggMap[k]); }
			aggList.sort(function(a, b) { return b.total - a.total; });

			// Filter by Tier & Search Query
			var goldCount = 0, silverCount = 0, bronzeCount = 0;
			aggList.forEach(function(donor) {
				if (donor.total >= 1000) goldCount++;
				else if (donor.total >= 500) silverCount++;
				else bronzeCount++;
			});

			setTxt('tierGoldCount', goldCount);
			setTxt('tierSilverCount', silverCount);
			setTxt('tierBronzeCount', bronzeCount);

			if (tierVal === 'gold') {
				aggList = aggList.filter(function(d) { return d.total >= 1000; });
			} else if (tierVal === 'silver') {
				aggList = aggList.filter(function(d) { return d.total >= 500 && d.total < 1000; });
			} else if (tierVal === 'bronze') {
				aggList = aggList.filter(function(d) { return d.total < 500; });
			}

			if (searchQ) {
				aggList = aggList.filter(function(d) {
					return d.name.toLowerCase().indexOf(searchQ) !== -1 || d.campaigns.join(' ').toLowerCase().indexOf(searchQ) !== -1;
				});
			}

			setTxt('donorsCountBadge', aggList.length + ' Donors');

			// Render Donors Table Body
			var donorsBody = document.getElementById('aweDonorsTableBody');
			if (donorsBody) {
				if (aggList.length === 0) {
					donorsBody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:1.5rem; color:#64748b;">No matching donors found for this filter.</td></tr>';
				} else {
					var html = '';
					for (var i = 0; i < aggList.length; i++) {
						var item = aggList[i];
						var tierPill = '<span class="awe-pill awe-pill-supporter">Supporter</span>';
						if (item.total >= 1000) tierPill = '<span class="awe-pill awe-pill-gold">🥇 Gold Donor</span>';
						else if (item.total >= 500) tierPill = '<span class="awe-pill awe-pill-silver">🥈 Silver Donor</span>';
						else tierPill = '<span class="awe-pill awe-pill-bronze">🥉 Bronze Donor</span>';

						html += '<tr>' +
							'<td><strong>' + (i + 1) + '</strong></td>' +
							'<td><strong>' + escHtml(item.name) + '</strong><div style="font-size:0.8rem; color:#64748b;">Funded: ' + escHtml(item.campaigns.join(', ')) + '</div></td>' +
							'<td>' + tierPill + '</td>' +
							'<td style="text-align:right; font-weight:800; color:#059669; font-size:1rem;">+' + escHtml(CURR) + item.total.toLocaleString(undefined, {minimumFractionDigits:2}) + '</td>' +
						'</tr>';
					}
					donorsBody.innerHTML = html;
				}
			}

			// ── 3. Filter Rows in Campaigns Table ─────────────────────
			var campRows = document.querySelectorAll('.awe-camp-row');
			campRows.forEach(function(row) {
				var rowId = parseInt(row.getAttribute('data-camp-id'), 10);
				var rowVol = row.getAttribute('data-volunteer');

				if (campVal !== 'all' && rowId !== parseInt(campVal, 10)) {
					row.style.display = 'none';
				} else if (volVal !== 'all' && rowVol !== volVal) {
					row.style.display = 'none';
				} else {
					row.style.display = '';
				}
			});

			// ── 4. Render Transactions Table with Max 20 Pagination ────
			this.filteredTxs = filteredTxs;
			this.txCurrentPage = 1;
			this.renderTxPage();
		},

		renderTxPage: function() {
			var txs = this.filteredTxs || [];
			var total = txs.length;
			var pageSize = this.txPageSize || 20;
			var totalPages = Math.ceil(total / pageSize) || 1;

			if (this.txCurrentPage < 1) this.txCurrentPage = 1;
			if (this.txCurrentPage > totalPages) this.txCurrentPage = totalPages;

			var startIndex = (this.txCurrentPage - 1) * pageSize;
			var endIndex = Math.min(startIndex + pageSize, total);
			var pageItems = txs.slice(startIndex, endIndex);

			var txBody = document.getElementById('aweTransactionsTableBody');
			if (txBody) {
				if (total === 0) {
					txBody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:1.5rem; color:#64748b;">No transaction records found for this selection.</td></tr>';
				} else {
					var txHtml = '';
					pageItems.forEach(function(tx) {
						var gwBadge = tx.gateway === 'stripe'
							? '<span class="awe-badge-gw">💳 Stripe</span>'
							: '<span class="awe-badge-gw">🅿️ PayPal</span>';

						var modeBadge = tx.mode === 'live'
							? '<span style="color:#15803d; font-weight:700; font-size:0.85rem;">✅ Live</span>'
							: '<span style="color:#b45309; font-weight:700; font-size:0.85rem;">🧪 Test</span>';

						txHtml += '<tr>' +
							'<td><strong style="color:#cb4154;">' + escHtml(tx.receipt_no || 'CF-000000') + '</strong></td>' +
							'<td><strong>' + escHtml(tx.donor_name || 'Generous Donor') + '</strong>' + (tx.donor_email ? '<div style="font-size:0.8rem; color:#64748b;">' + escHtml(tx.donor_email) + '</div>' : '') + '</td>' +
							'<td><strong style="color:#0f172a;">' + escHtml(tx.volunteer) + '</strong></td>' +
							'<td>' + gwBadge + '</td>' +
							'<td>' + modeBadge + '</td>' +
							'<td>' + escHtml(tx.date) + '</td>' +
							'<td style="text-align:right; font-weight:800; color:#059669; font-size:1.05rem;">+' + escHtml(CURR) + tx.amount.toLocaleString(undefined, {minimumFractionDigits:2}) + '</td>' +
						'</tr>';
					});
					txBody.innerHTML = txHtml;
				}
			}

			// Render Pagination Info & Buttons
			var startEl = document.getElementById('aweTxStart');
			var endEl   = document.getElementById('aweTxEnd');
			var totalEl = document.getElementById('aweTxTotal');
			var controlsEl = document.getElementById('aweTxPaginationControls');

			if (startEl) startEl.innerText = total > 0 ? (startIndex + 1) : 0;
			if (endEl)   endEl.innerText = endIndex;
			if (totalEl) totalEl.innerText = total;

			if (controlsEl) {
				if (totalPages <= 1) {
					controlsEl.innerHTML = '';
				} else {
					var btnHtml = '';
					var currentPage = this.txCurrentPage;

					// Previous Button
					var prevDisabled = (currentPage === 1) ? 'disabled' : '';
					btnHtml += '<button type="button" class="awe-tx-page-btn" ' + prevDisabled + ' onclick="window.aweAdminDash.goToTxPage(' + (currentPage - 1) + ')">← Previous</button>';

					// Page numbers
					for (var p = 1; p <= totalPages; p++) {
						if (totalPages > 7) {
							if (p !== 1 && p !== totalPages && Math.abs(p - currentPage) > 1) {
								if (p === 2 || p === totalPages - 1) {
									btnHtml += '<span style="padding:0 3px; color:#94a3b8;">...</span>';
								}
								continue;
							}
						}
						var activeClass = (p === currentPage) ? 'is-active' : '';
						btnHtml += '<button type="button" class="awe-tx-page-btn ' + activeClass + '" onclick="window.aweAdminDash.goToTxPage(' + p + ')">' + p + '</button>';
					}

					// Next Button
					var nextDisabled = (currentPage === totalPages) ? 'disabled' : '';
					btnHtml += '<button type="button" class="awe-tx-page-btn" ' + nextDisabled + ' onclick="window.aweAdminDash.goToTxPage(' + (currentPage + 1) + ')">Next →</button>';

					controlsEl.innerHTML = btnHtml;
				}
			}
		},

		goToTxPage: function(page) {
			this.txCurrentPage = page;
			this.renderTxPage();
			var table = document.getElementById('aweTransactionsTable');
			if (table) {
				table.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			}
		}
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function() { window.aweAdminDash.init(); });
	} else {
		window.aweAdminDash.init();
	}
})();
</script>
