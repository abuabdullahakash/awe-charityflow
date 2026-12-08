<?php
/**
 * Custom Meta Boxes & Data Sanitization for AWE CharityFlow
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Meta_Boxes' ) ) {
class AWE_CF_Meta_Boxes {

	/**
	 * Initialize
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_boxes' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'render_editor_label_hint' ) );
	}

	/**
	 * Render clear descriptive banner above Main Editor
	 */
	public static function render_editor_label_hint( $post ) {
		if ( 'awe_campaign' !== $post->post_type ) {
			return;
		}
		?>
		<div style="background:#f1f5f9; border-left:4px solid #111c2e; padding:10px 14px; margin: 15px 0 5px 0; border-radius:4px;">
			<strong style="color:#111c2e; font-size:14px;">🏠 <?php esc_html_e( 'About the Build Trip / Charity Mission Overview (Project Description):', 'awe-charityflow' ); ?></strong>
			<p style="margin:4px 0 0 0; color:#64748b; font-size:12px;">
				<?php esc_html_e( 'Write the detailed overview about the charity mission and project trip here (e.g. The Delia Foundation, water, solar, and bathroom construction in Ciughes, Romania).', 'awe-charityflow' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Add Meta Boxes
	 */
	public static function add_meta_boxes() {
		// Campaign Meta Box
		add_meta_box(
			'awe_campaign_details',
			__( '❤️ Volunteer Story, Details & Fundraising Goal', 'awe-charityflow' ),
			array( __CLASS__, 'render_campaign_meta_box' ),
			'awe_campaign',
			'normal',
			'high'
		);

		// Document Meta Box
		add_meta_box(
			'awe_document_details',
			__( '📄 PDF Document File & Metadata', 'awe-charityflow' ),
			array( __CLASS__, 'render_document_meta_box' ),
			'awe_document',
			'normal',
			'high'
		);

	}

	/**
	 * Render Campaign Meta Box
	 */
	public static function render_campaign_meta_box( $post ) {
		wp_enqueue_media();
		wp_nonce_field( 'awe_save_campaign_meta', 'awe_campaign_nonce' );

		$name           = get_post_meta( $post->ID, '_awe_volunteer_name', true );
		$email          = get_post_meta( $post->ID, '_awe_volunteer_email', true );
		$country_badge  = get_post_meta( $post->ID, '_awe_country_badge', true );
		$trip_title     = get_post_meta( $post->ID, '_awe_trip_title', true );
		$trip_dates     = get_post_meta( $post->ID, '_awe_trip_dates', true );
		$goal           = get_post_meta( $post->ID, '_awe_target_goal', true );
		$raised         = get_post_meta( $post->ID, '_awe_raised_amount', true );
		$presets        = get_post_meta( $post->ID, '_awe_preset_amounts', true );
		$avatar_url     = get_post_meta( $post->ID, '_awe_avatar_url', true );
		$cover_url      = get_post_meta( $post->ID, '_awe_cover_url', true );
		$story          = get_post_meta( $post->ID, '_awe_volunteer_story', true );
		$gallery_ids    = get_post_meta( $post->ID, '_awe_campaign_gallery_ids', true );

		if ( empty( $name ) && ! empty( $post->post_title ) ) {
			$name = $post->post_title;
		}
		// BUG-13 FIX: WordPress PHP Coding Standards require braces on all control structures.
		// Reference: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/#brace-style
		if ( empty( $goal ) ) { $goal = '1500'; }
		if ( '' === $raised ) { $raised = '0'; }
		if ( empty( $presets ) ) { $presets = '25, 50, 100, 250, 500'; }
		?>
		<div class="awe-meta-box-wrap" style="padding: 10px 0;">

			<?php if ( 'pending' === $post->post_status ) : ?>
			<div style="background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #f59e0b; border-radius:6px; padding:14px 18px; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:center;">
				<div>
					<strong style="font-size:15px; color:#92400e;">⏳ <?php esc_html_e( 'Volunteer Submission Pending Review & Approval', 'awe-charityflow' ); ?></strong>
					<p style="margin:4px 0 0 0; color:#78350f; font-size:13px;"><?php esc_html_e( 'This campaign was submitted by a volunteer. Review their personal story, target goal, and avatar photo below. When ready, click "Publish" on the top-right to approve and make it live on the website!', 'awe-charityflow' ); ?></p>
				</div>
			</div>
			<?php endif; ?>

			<!-- 1. Top Section: Volunteer Personal Story (My Story) -->
			<div style="background:#fff1f2; border:1px solid #fecdd3; border-left:4px solid #cb4154; border-radius:6px; padding:15px; margin-bottom:1.5rem;">
				<label for="awe_volunteer_story">
					<strong style="font-size:15px; color:#111c2e;">👤 <?php esc_html_e( 'Volunteer Personal Story & Motivation (My Story):', 'awe-charityflow' ); ?></strong>
				</label><br>
				<textarea id="awe_volunteer_story" name="awe_volunteer_story" rows="6" style="width:100%; padding:10px 12px; margin-top:8px; font-size:14px; line-height:1.6; border:1px solid #cbd5e1; border-radius:6px; background:#fff;" placeholder="<?php esc_attr_e( 'Hi, My name is Jake Richardson... (Share why you are joining this trip and asking for support)', 'awe-charityflow' ); ?>"><?php echo esc_textarea( $story ); ?></textarea>
				<small style="color:#64748b; display:block; margin-top:6px;">
					💡 <?php esc_html_e( 'This personal story will appear under the "My Story" section on the single campaign page and will automatically generate the 2-line summary on listing cards.', 'awe-charityflow' ); ?>
				</small>
			</div>

			<!-- 2. Middle Section: Volunteer & Trip Information (2 Columns) -->
			<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:15px; margin-bottom:1.5rem;">
				<!-- Left Column -->
				<div>
					<p style="margin-top:0;">
						<label for="awe_volunteer_name"><strong><?php esc_html_e( 'Volunteer Full Name / Title:', 'awe-charityflow' ); ?></strong></label><br>
						<input type="text" id="awe_volunteer_name" name="awe_volunteer_name" value="<?php echo esc_attr( $name ); ?>" placeholder="e.g. Jake Richardson" style="width:100%; padding:7px 10px; margin-top:4px;">
						<small style="color:#64748b;"><?php esc_html_e( 'Displayed as the primary name/heading on card and single campaign.', 'awe-charityflow' ); ?></small>
					</p>

					<p>
						<label for="awe_country_badge"><strong><?php esc_html_e( 'Country / Location Badge:', 'awe-charityflow' ); ?></strong></label><br>
						<input type="text" id="awe_country_badge" name="awe_country_badge" value="<?php echo esc_attr( $country_badge ); ?>" placeholder="e.g. Comanesti, Romania" style="width:100%; padding:7px 10px; margin-top:4px;">
						<small style="color:#64748b;"><?php esc_html_e( 'Shown in the top-right badge of the campaign card.', 'awe-charityflow' ); ?></small>
					</p>

					<p>
						<label for="awe_trip_title"><strong><?php esc_html_e( 'Trip Subtitle / Destination:', 'awe-charityflow' ); ?></strong></label><br>
						<input type="text" id="awe_trip_title" name="awe_trip_title" value="<?php echo esc_attr( $trip_title ); ?>" placeholder="e.g. Jake's Romania Global Village Trip Fundraising Page" style="width:100%; padding:7px 10px; margin-top:4px;">
						<small style="color:#64748b;"><?php esc_html_e( 'Subtitle shown below the volunteer name.', 'awe-charityflow' ); ?></small>
					</p>

					<p style="margin-bottom:0;">
						<label for="awe_trip_dates"><strong><?php esc_html_e( 'Trip Dates:', 'awe-charityflow' ); ?></strong></label><br>
						<input type="text" id="awe_trip_dates" name="awe_trip_dates" value="<?php echo esc_attr( $trip_dates ); ?>" placeholder="e.g. April 11 - 19, 2026" style="width:100%; padding:7px 10px; margin-top:4px;">
					</p>
				</div>

				<!-- Right Column -->
				<div>
					<p style="margin-top:0;">
						<label for="awe_target_goal"><strong><?php esc_html_e( 'Target Goal Amount ($ USD):', 'awe-charityflow' ); ?></strong></label><br>
						<input type="number" step="1" id="awe_target_goal" name="awe_target_goal" value="<?php echo esc_attr( $goal ); ?>" style="width:100%; padding:7px 10px; margin-top:4px;">
						<small style="color:#64748b;"><?php esc_html_e( 'Target fundraising target (e.g. 1500).', 'awe-charityflow' ); ?></small>
					</p>

					<p>
						<label for="awe_raised_amount"><strong><?php esc_html_e( 'Raised Amount So Far ($ USD):', 'awe-charityflow' ); ?></strong></label><br>
						<input type="number" step="0.01" id="awe_raised_amount" name="awe_raised_amount" value="<?php echo esc_attr( $raised ); ?>" style="width:100%; padding:7px 10px; margin-top:4px;">
						<small style="color:#64748b;"><?php esc_html_e( 'Automatically updates on live donations or can be adjusted manually (e.g. 1125).', 'awe-charityflow' ); ?></small>
					</p>

					<p>
						<label for="awe_preset_amounts"><strong><?php esc_html_e( 'Donation Preset Chips ($):', 'awe-charityflow' ); ?></strong></label><br>
						<input type="text" id="awe_preset_amounts" name="awe_preset_amounts" value="<?php echo esc_attr( $presets ); ?>" placeholder="25, 50, 100, 250, 500" style="width:100%; padding:7px 10px; margin-top:4px;">
						<small style="color:#64748b;"><?php esc_html_e( 'Comma-separated donation amounts for sidebar box.', 'awe-charityflow' ); ?></small>
					</p>

					<p style="margin-bottom:0;">
						<label for="awe_volunteer_email"><strong><?php esc_html_e( 'Volunteer Notification Email:', 'awe-charityflow' ); ?></strong></label><br>
						<input type="email" id="awe_volunteer_email" name="awe_volunteer_email" value="<?php echo esc_attr( $email ); ?>" placeholder="e.g. jake@example.com" style="width:100%; padding:7px 10px; margin-top:4px;">
					</p>
				</div>
			</div>

			<!-- 3. Bottom Section: Media Pickers (Avatar & Banner Cover) -->
			<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; background:#ffffff; border:1px solid #e2e8f0; border-radius:6px; padding:15px;">
				<p style="margin:0;">
					<label for="awe_avatar_url"><strong><?php esc_html_e( 'Volunteer Profile Photo (Avatar URL):', 'awe-charityflow' ); ?></strong></label><br>
					<div style="display:flex; gap:6px; margin-top:4px;">
						<input type="url" id="awe_avatar_url" name="awe_avatar_url" value="<?php echo esc_url( $avatar_url ); ?>" placeholder="https://..." style="flex:1; padding:7px 10px;">
						<button type="button" class="button awe-media-upload-btn" data-target="#awe_avatar_url"><?php esc_html_e( 'Choose Image', 'awe-charityflow' ); ?></button>
					</div>
					<small style="color:#64748b;"><?php esc_html_e( 'Round profile image of the volunteer.', 'awe-charityflow' ); ?></small>
				</p>

				<p style="margin:0;">
					<label for="awe_cover_url"><strong><?php esc_html_e( 'Trip Banner Cover Image URL:', 'awe-charityflow' ); ?></strong></label><br>
					<div style="display:flex; gap:6px; margin-top:4px;">
						<input type="url" id="awe_cover_url" name="awe_cover_url" value="<?php echo esc_url( $cover_url ); ?>" placeholder="https://..." style="flex:1; padding:7px 10px;">
						<button type="button" class="button awe-media-upload-btn" data-target="#awe_cover_url"><?php esc_html_e( 'Choose Image', 'awe-charityflow' ); ?></button>
					</div>
					<small style="color:#64748b;"><?php esc_html_e( 'Large build banner image displayed on single page and card.', 'awe-charityflow' ); ?></small>
				</p>
			</div>

			<!-- 4. Section: Photo Gallery Showcase (Multiple Images) -->
			<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:6px; padding:15px; margin-top:1.5rem;">
				<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
					<div>
						<strong style="font-size:13px; color:#1e293b;">📸 <?php esc_html_e( 'Campaign Photo Gallery (Add Multiple Images):', 'awe-charityflow' ); ?></strong>
						<p style="margin:2px 0 0 0; color:#64748b; font-size:12px;">
							<?php esc_html_e( 'Upload or select multiple volunteer photos. These can be displayed dynamically via Elementor Gallery Widget or [awe_campaign_gallery] shortcode.', 'awe-charityflow' ); ?>
						</p>
					</div>
					<div style="display:flex; gap:8px;">
						<button type="button" class="button button-primary awe-gallery-upload-btn">
							<span class="dashicons dashicons-images-alt2" style="margin-top:3px;"></span> <?php esc_html_e( 'Add Images to Gallery', 'awe-charityflow' ); ?>
						</button>
						<button type="button" class="button awe-gallery-clear-btn" style="color:#ef4444;">
							<?php esc_html_e( 'Clear All', 'awe-charityflow' ); ?>
						</button>
					</div>
				</div>

				<input type="hidden" id="awe_campaign_gallery_ids" name="awe_campaign_gallery_ids" value="<?php echo esc_attr( $gallery_ids ); ?>">

				<div id="awe-gallery-preview-wrap" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap:10px; margin-top:12px; min-height:45px; padding:12px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:6px;">
					<?php
					if ( ! empty( $gallery_ids ) ) :
						$id_array = array_filter( array_map( 'absint', explode( ',', $gallery_ids ) ) );
						foreach ( $id_array as $img_id ) :
							$img_src = wp_get_attachment_image_url( $img_id, 'thumbnail' );
							if ( $img_src ) :
								?>
								<div class="awe-gallery-item" data-id="<?php echo esc_attr( $img_id ); ?>" style="position:relative; width:90px; height:90px; border-radius:4px; overflow:hidden; border:1px solid #cbd5e1; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
									<img src="<?php echo esc_url( $img_src ); ?>" style="width:100%; height:100%; object-fit:cover;" />
									<button type="button" class="awe-gallery-remove-item" style="position:absolute; top:3px; right:3px; background:#ef4444; color:#fff; border:none; border-radius:50%; width:20px; height:20px; font-size:12px; line-height:1; cursor:pointer; display:flex; align-items:center; justify-content:center;">&times;</button>
								</div>
								<?php
							endif;
						endforeach;
					else :
						?>
						<span class="awe-gallery-empty-hint" style="grid-column: 1 / -1; color:#94a3b8; font-size:12px; text-align:center; padding:10px;">
							<?php esc_html_e( 'No gallery images selected yet. Click "Add Images to Gallery" to choose photos.', 'awe-charityflow' ); ?>
						</span>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Document Meta Box
	 */
	public static function render_document_meta_box( $post ) {
		wp_nonce_field( 'awe_save_document_meta', 'awe_document_nonce' );

		$file_url = get_post_meta( $post->ID, '_awe_pdf_file_url', true );
		$badge    = get_post_meta( $post->ID, '_awe_pdf_badge', true );
		$subtitle = get_post_meta( $post->ID, '_awe_pdf_subtitle', true );
		?>
		<div style="padding:10px 0;">
			<p>
				<label for="awe_pdf_file_url"><strong><?php esc_html_e( 'PDF Document Download URL:', 'awe-charityflow' ); ?></strong></label><br>
				<div style="display:flex; gap:6px; margin-top:4px;">
					<input type="url" id="awe_pdf_file_url" name="awe_pdf_file_url" value="<?php echo esc_url( $file_url ); ?>" placeholder="https://yoursite.com/wp-content/uploads/...pdf" style="flex:1; padding:6px 10px;" required>
					<button type="button" class="button awe-media-upload-btn" data-target="#awe_pdf_file_url"><?php esc_html_e( 'Choose PDF', 'awe-charityflow' ); ?></button>
				</div>
				<small style="color:#64748b;"><?php esc_html_e( 'Upload your PDF to Media Library and select or paste the link here.', 'awe-charityflow' ); ?></small>
			</p>
			<p>
				<label for="awe_pdf_badge"><strong><?php esc_html_e( 'Category / Tax Badge Text:', 'awe-charityflow' ); ?></strong></label><br>
				<input type="text" id="awe_pdf_badge" name="awe_pdf_badge" value="<?php echo esc_attr( $badge ); ?>" placeholder="e.g. 501(c)(3) Determination" style="width:100%; padding:6px 10px; margin-top:4px;">
			</p>
			<p>
				<label for="awe_pdf_subtitle"><strong><?php esc_html_e( 'Short Description / File Subtitle:', 'awe-charityflow' ); ?></strong></label><br>
				<input type="text" id="awe_pdf_subtitle" name="awe_pdf_subtitle" value="<?php echo esc_attr( $subtitle ); ?>" placeholder="e.g. Official IRS 501(c)(3) Tax Exemption Letter (PDF)" style="width:100%; padding:6px 10px; margin-top:4px;">
			</p>
		</div>
		<?php
	}

	/**
	 * Save Meta Box Data Securely
	 */
	public static function save_meta_boxes( $post_id ) {
		// Avoid Autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check User Capability
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// 1. Save Campaign Meta
		if ( isset( $_POST['awe_campaign_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['awe_campaign_nonce'] ), 'awe_save_campaign_meta' ) ) {
			if ( isset( $_POST['awe_volunteer_story'] ) ) {
				$story = wp_kses_post( wp_unslash( $_POST['awe_volunteer_story'] ) );
				update_post_meta( $post_id, '_awe_volunteer_story', $story );
			}
			if ( isset( $_POST['awe_volunteer_name'] ) ) {
				$name = sanitize_text_field( wp_unslash( $_POST['awe_volunteer_name'] ) );
				update_post_meta( $post_id, '_awe_volunteer_name', $name );
			}
			if ( isset( $_POST['awe_country_badge'] ) ) {
				update_post_meta( $post_id, '_awe_country_badge', sanitize_text_field( wp_unslash( $_POST['awe_country_badge'] ) ) );
			}
			if ( isset( $_POST['awe_volunteer_email'] ) ) {
				update_post_meta( $post_id, '_awe_volunteer_email', sanitize_email( wp_unslash( $_POST['awe_volunteer_email'] ) ) );
			}
			if ( isset( $_POST['awe_trip_title'] ) ) {
				update_post_meta( $post_id, '_awe_trip_title', sanitize_text_field( wp_unslash( $_POST['awe_trip_title'] ) ) );
			}
			if ( isset( $_POST['awe_trip_dates'] ) ) {
				update_post_meta( $post_id, '_awe_trip_dates', sanitize_text_field( wp_unslash( $_POST['awe_trip_dates'] ) ) );
			}
			if ( isset( $_POST['awe_target_goal'] ) ) {
				update_post_meta( $post_id, '_awe_target_goal', absint( $_POST['awe_target_goal'] ) );
			}
			if ( isset( $_POST['awe_raised_amount'] ) ) {
				update_post_meta( $post_id, '_awe_raised_amount', floatval( $_POST['awe_raised_amount'] ) );
			}
			if ( isset( $_POST['awe_preset_amounts'] ) ) {
				update_post_meta( $post_id, '_awe_preset_amounts', sanitize_text_field( wp_unslash( $_POST['awe_preset_amounts'] ) ) );
			}
			if ( isset( $_POST['awe_avatar_url'] ) ) {
				update_post_meta( $post_id, '_awe_avatar_url', esc_url_raw( wp_unslash( $_POST['awe_avatar_url'] ) ) );
			}
			if ( isset( $_POST['awe_cover_url'] ) ) {
				update_post_meta( $post_id, '_awe_cover_url', esc_url_raw( wp_unslash( $_POST['awe_cover_url'] ) ) );
			}
			if ( isset( $_POST['awe_campaign_gallery_ids'] ) ) {
				$raw_gallery = sanitize_text_field( wp_unslash( $_POST['awe_campaign_gallery_ids'] ) );
				$clean_ids   = implode( ',', array_filter( array_map( 'absint', explode( ',', $raw_gallery ) ) ) );
				update_post_meta( $post_id, '_awe_campaign_gallery_ids', $clean_ids );
			}
		}

		// 2. Save Document Meta
		if ( isset( $_POST['awe_document_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['awe_document_nonce'] ), 'awe_save_document_meta' ) ) {
			if ( isset( $_POST['awe_pdf_file_url'] ) ) {
				update_post_meta( $post_id, '_awe_pdf_file_url', esc_url_raw( wp_unslash( $_POST['awe_pdf_file_url'] ) ) );
			}
			if ( isset( $_POST['awe_pdf_badge'] ) ) {
				update_post_meta( $post_id, '_awe_pdf_badge', sanitize_text_field( wp_unslash( $_POST['awe_pdf_badge'] ) ) );
			}
			if ( isset( $_POST['awe_pdf_subtitle'] ) ) {
				update_post_meta( $post_id, '_awe_pdf_subtitle', sanitize_text_field( wp_unslash( $_POST['awe_pdf_subtitle'] ) ) );
			}
		}
	}
}
}
