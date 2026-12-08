<?php
/**
 * Add / Record Manual & Offline Donation View
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'Unauthorized access.', 'awe-charityflow' ) );
}

// Fetch all published campaigns for selection
$campaigns = get_posts( array(
	'post_type'      => 'awe_campaign',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'orderby'        => 'title',
	'order'          => 'ASC',
) );

$success_msg = '';
if ( isset( $_GET['donation_added'] ) && '1' === $_GET['donation_added'] ) {
	$amount_added = isset( $_GET['amount'] ) ? sanitize_text_field( wp_unslash( $_GET['amount'] ) ) : '';
	$donor_name   = isset( $_GET['donor'] ) ? sanitize_text_field( wp_unslash( $_GET['donor'] ) ) : '';
	$success_msg  = sprintf(
		esc_html__( 'Success! Offline donation of $%1$s from %2$s has been recorded and synchronized successfully.', 'awe-charityflow' ),
		esc_html( $amount_added ),
		esc_html( $donor_name )
	);
}
?>

<div class="wrap awe-admin-wrap" style="max-width: 950px; margin-top: 20px;">
	<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
		<div>
			<h1 style="display: flex; align-items: center; gap: 8px; font-size: 24px; font-weight: 700; color: #0f172a; margin: 0;">
				<span style="background: #2563eb; color: #fff; width: 34px; height: 34px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 18px;">+</span>
				<?php esc_html_e( 'Record Manual / Offline Donation', 'awe-charityflow' ); ?>
			</h1>
			<p style="color: #64748b; margin: 5px 0 0 0; font-size: 13.5px;">
				<?php esc_html_e( 'Add cash, checks, wire transfers, or offline donations. Recorded gifts are immediately logged in All Transactions and visible on the Donors Wall.', 'awe-charityflow' ); ?>
			</p>
		</div>
		<div>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_donation' ) ); ?>" class="button button-secondary" style="padding: 4px 14px; height: auto; font-size: 13px;">
				&larr; <?php esc_html_e( 'Back to All Transactions', 'awe-charityflow' ); ?>
			</a>
		</div>
	</div>

	<?php if ( ! empty( $success_msg ) ) : ?>
		<div class="notice notice-success is-dismissible" style="padding: 12px 16px; border-left-color: #16a34a; background: #f0fdf4; border-radius: 6px; margin-bottom: 20px;">
			<p style="margin: 0; color: #15803d; font-size: 14px; font-weight: 600;">
				&#10003; <?php echo esc_html( $success_msg ); ?>
			</p>
		</div>
	<?php endif; ?>

	<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 28px;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'awe_cf_add_manual_donation', 'awe_manual_donation_nonce' ); ?>
			<input type="hidden" name="action" value="awe_record_manual_donation">

			<!-- Two Columns: Donor & Amount -->
			<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
				<!-- Donor Name -->
				<div>
					<label for="awe_donor_name" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 13.5px;">
						<?php esc_html_e( 'Donor Full Name *', 'awe-charityflow' ); ?>
					</label>
					<input type="text" id="awe_donor_name" name="donor_name" placeholder="<?php esc_attr_e( 'e.g. John & Sarah Miller', 'awe-charityflow' ); ?>" required style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;">
					<small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
						<?php esc_html_e( 'Name displayed on recent supporters list and official tax receipt.', 'awe-charityflow' ); ?>
					</small>
				</div>

				<!-- Donation Amount -->
				<div>
					<label for="awe_donation_amount" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 13.5px;">
						<?php esc_html_e( 'Donation Amount ($ USD) *', 'awe-charityflow' ); ?>
					</label>
					<div style="position: relative;">
						<span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-weight: 700; color: #64748b; font-size: 15px;">$</span>
						<input type="number" step="0.01" min="1" id="awe_donation_amount" name="donation_amount" placeholder="100.00" required style="width: 100%; padding: 9px 12px 9px 28px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; font-weight: 600;">
					</div>
					<small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
						<?php esc_html_e( 'Exact amount received in dollars (e.g. 50 or 500.00).', 'awe-charityflow' ); ?>
					</small>
				</div>
			</div>

			<!-- Two Columns: Email & Date -->
			<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
				<!-- Donor Email -->
				<div>
					<label for="awe_donor_email" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 13.5px;">
						<?php esc_html_e( 'Donor Email Address (Optional)', 'awe-charityflow' ); ?>
					</label>
					<input type="email" id="awe_donor_email" name="donor_email" placeholder="donor@example.com" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;">
					<small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
						<?php esc_html_e( 'Leave blank if cash/anonymous donor with no email provided.', 'awe-charityflow' ); ?>
					</small>
				</div>

				<!-- Donation Date -->
				<div>
					<label for="awe_donation_date" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 13.5px;">
						<?php esc_html_e( 'Date of Contribution', 'awe-charityflow' ); ?>
					</label>
					<input type="date" id="awe_donation_date" name="donation_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;">
					<small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
						<?php esc_html_e( 'Date contribution was received (defaults to today).', 'awe-charityflow' ); ?>
					</small>
				</div>
			</div>

			<!-- Campaign Destination Selector -->
			<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px; margin-bottom: 20px;">
				<label for="awe_campaign_id" style="display: block; font-weight: 700; color: #0f172a; margin-bottom: 6px; font-size: 14px;">
					&#127919; <?php esc_html_e( 'Assign to Volunteer Campaign (or General Fund)', 'awe-charityflow' ); ?>
				</label>
				<p style="color: #64748b; font-size: 12.5px; margin: 0 0 10px 0;">
					<?php esc_html_e( 'Selecting a campaign will dynamically add this amount to that volunteer\'s progress bar and add the donor to their Recent Supporters wall. If none is selected, it will be recorded as a General Donation.', 'awe-charityflow' ); ?>
				</p>
				<select id="awe_campaign_id" name="campaign_id" style="width: 100%; max-width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;">
					<option value="0" style="font-weight: 700; color: #2563eb;">
						&#9733; <?php esc_html_e( '-- General Charity Fund (No Specific Volunteer Campaign) --', 'awe-charityflow' ); ?>
					</option>
					<?php if ( ! empty( $campaigns ) ) : ?>
						<optgroup label="<?php esc_attr_e( 'Active Volunteer Campaigns', 'awe-charityflow' ); ?>">
							<?php foreach ( $campaigns as $camp ) :
								$v_name = get_post_meta( $camp->ID, '_awe_volunteer_name', true );
								if ( empty( $v_name ) ) {
									$v_name = $camp->post_title;
								}
								$c_raised = floatval( get_post_meta( $camp->ID, '_awe_raised_amount', true ) );
								$c_goal   = floatval( get_post_meta( $camp->ID, '_awe_target_goal', true ) );
								?>
								<option value="<?php echo esc_attr( $camp->ID ); ?>">
									<?php echo esc_html( $v_name . ' — ' . $camp->post_title . ' ($' . number_format( $c_raised ) . ' / $' . number_format( $c_goal ) . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</optgroup>
					<?php endif; ?>
				</select>
			</div>

			<!-- Donor Encouragement Note -->
			<div style="margin-bottom: 24px;">
				<label for="awe_donor_note" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 6px; font-size: 13.5px;">
					&#128172; <?php esc_html_e( 'Donor Encouragement Note (Optional)', 'awe-charityflow' ); ?>
				</label>
				<textarea id="awe_donor_note" name="donor_note" rows="3" placeholder="<?php esc_attr_e( 'e.g. So proud of you! Keep making a positive difference.', 'awe-charityflow' ); ?>" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;"></textarea>
				<small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
					<?php esc_html_e( 'Shown under Recent Supporters on the campaign page if assigned to a volunteer.', 'awe-charityflow' ); ?>
				</small>
			</div>

			<!-- Submit Button -->
			<div style="display: flex; gap: 12px; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 20px;">
				<button type="submit" name="awe_submit_manual_donation" class="button button-primary" style="padding: 9px 24px; font-size: 15px; font-weight: 700; height: auto; background: #2563eb; border-color: #1d4ed8; border-radius: 6px; box-shadow: 0 2px 4px rgba(37,99,235,0.2);">
					<?php esc_html_e( 'Record Donation & Update Ledger', 'awe-charityflow' ); ?>
				</button>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=awe_donation' ) ); ?>" class="button button-secondary" style="padding: 8px 16px; font-size: 14px; height: auto;">
					<?php esc_html_e( 'Cancel', 'awe-charityflow' ); ?>
				</a>
			</div>
		</form>
	</div>
</div>
