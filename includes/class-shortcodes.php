<?php
/**
 * Shortcodes Registry & Output Renderers for AWE CharityFlow
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Shortcodes' ) ) {
class AWE_CF_Shortcodes {

	/**
	 * Initialize
	 */
	public static function init() {
		// Render Global Toast Notification in Footer — BUG-07 FIX: conditionally only.
		add_action( 'wp_footer', array( __CLASS__, 'render_global_toast_conditionally' ) );

		// Register Shortcodes (WordPress.org: must use add_shortcode() on init)
		add_action( 'init', array( __CLASS__, 'register_shortcodes' ) );
	}

	/**
	 * Register all plugin shortcodes with the WordPress Shortcodes API.
	 *
	 * Hooked to 'init' to ensure the WP environment is fully loaded
	 * before shortcodes are made available.
	 */
	public static function register_shortcodes() {
		add_shortcode( 'awe_donate_box', array( __CLASS__, 'render_donate_box' ) );
		add_shortcode( 'awe_campaigns_grid', array( __CLASS__, 'render_campaigns_grid' ) );
		add_shortcode( 'awe_documents_list', array( __CLASS__, 'render_documents_list' ) );
		add_shortcode( 'awe_campaign_gallery', array( __CLASS__, 'render_campaign_gallery' ) );
	}

	/**
	 * Render Ready-made Donation Sidebar Box
	 *
	 * [awe_donate_box campaign_id="123"]
	 */
	public static function render_donate_box( $atts = array() ) {
		$atts = shortcode_atts( array(
			'campaign_id'    => get_the_ID(),
			'badge_text'     => '100% Tax Deductible',
			'title_override' => '',
			'default_amount' => 50,
			'button_text'    => '',
		), $atts, 'awe_donate_box' );

		$campaign_id = absint( $atts['campaign_id'] );
		$post        = get_post( $campaign_id );

		$name        = $post ? get_post_meta( $campaign_id, '_awe_volunteer_name', true ) : '';
		if ( empty( $name ) && $post ) {
			$name = $post->post_title;
		}
		$goal        = $post ? floatval( get_post_meta( $campaign_id, '_awe_target_goal', true ) ) : 1500;
		$raised      = $post ? floatval( get_post_meta( $campaign_id, '_awe_raised_amount', true ) ) : 0;
		$presets_str = $post ? get_post_meta( $campaign_id, '_awe_preset_amounts', true ) : '';
		$donors_data = $post ? get_post_meta( $campaign_id, '_awe_donors_data', true ) : array();
		$supporters  = is_array( $donors_data ) ? count( $donors_data ) : 0;

		if ( $goal <= 0 ) { $goal = 1500; }
		$percent = min( 100, round( ( $raised / $goal ) * 100 ) );

		// Parse Presets
		$presets = array( 25, 50, 100, 250, 500 );
		if ( ! empty( $presets_str ) ) {
			$custom_presets = array_map( 'absint', explode( ',', $presets_str ) );
			if ( ! empty( $custom_presets ) ) {
				$presets = $custom_presets;
			}
		}

		$def_amount = absint( $atts['default_amount'] );
		if ( $def_amount <= 0 ) { $def_amount = 50; } // BUG-12 FIX: Braces per WordPress Coding Standards.

		// Box Title
		$box_title = $atts['title_override'];
		if ( empty( $box_title ) ) {
			$box_title = ! empty( $name ) ? sprintf( __( 'Fund %s', 'awe-charityflow' ), $name ) : __( 'Fund this Volunteer', 'awe-charityflow' );
		}

		// Button Text
		$btn_text = $atts['button_text'];
		if ( empty( $btn_text ) ) {
			$btn_text = ! empty( $name ) ? sprintf( __( '❤️ Donate to %s', 'awe-charityflow' ), $name ) : __( '❤️ Donate Now', 'awe-charityflow' );
		} else {
			$btn_text = str_replace( '[Volunteer]', $name, $btn_text );
		}
		$checkout_page_id = get_option( 'awe_cf_checkout_page_id' );
		$checkout_url     = $checkout_page_id ? get_permalink( $checkout_page_id ) : '';

		ob_start();
		?>
		<form method="GET" action="<?php echo esc_url( $checkout_url ); ?>" class="awe-donation-sidebar-box" id="awe-donate-box-<?php echo esc_attr( $campaign_id ); ?>" data-campaign-id="<?php echo esc_attr( $campaign_id ); ?>" data-campaign-name="<?php echo esc_attr( $name ); ?>">
			<input type="hidden" name="cf_campaign_id" value="<?php echo esc_attr( $campaign_id ); ?>">
			<input type="hidden" name="campaign_id" value="<?php echo esc_attr( $campaign_id ); ?>">
			<span class="awe-tax-badge"><?php echo esc_html( $atts['badge_text'] ); ?></span>
			<h3 class="awe-box-title"><?php echo esc_html( $box_title ); ?></h3>

			<!-- Goal Progress Totalizer -->
			<div class="awe-progress-block">
				<div class="awe-progress-header">
					<span class="awe-amount-raised">$<?php echo esc_html( number_format( $raised ) ); ?></span>
					<span class="awe-amount-target"><?php printf( esc_html__( 'raised of $%s', 'awe-charityflow' ), esc_html( number_format( $goal ) ) ); ?></span>
				</div>

				<div class="awe-progress-track">
					<div class="awe-progress-fill" style="width: <?php echo esc_attr( $percent ); ?>%;"></div>
				</div>

				<div class="awe-progress-footer">
					<span><strong><?php echo esc_html( $percent ); ?>%</strong> <?php esc_html_e( 'achieved', 'awe-charityflow' ); ?></span>
					<span><strong><?php echo esc_html( $supporters ); ?></strong> <?php esc_html_e( 'supporters', 'awe-charityflow' ); ?></span>
				</div>
			</div>

			<!-- Preset Donation Chips -->
			<div class="awe-presets-block">
				<label class="awe-label" style="font-weight:700; color:#111c2e; font-size:0.95rem; margin-bottom:0.5rem; display:block;">
					<?php esc_html_e( 'Select Donation Amount', 'awe-charityflow' ); ?>
				</label>
				<div class="awe-presets-grid">
					<?php foreach ( $presets as $amt ) : ?>
						<button type="button" class="awe-chip <?php echo ( $amt === $def_amount ) ? 'active' : ''; ?>" data-amount="<?php echo esc_attr( $amt ); ?>" onclick="if(window.aweCF&&aweCF.selectChip)aweCF.selectChip(this);">
							$<?php echo esc_html( $amt ); ?>
						</button>
					<?php endforeach; ?>
					<button type="button" class="awe-chip awe-chip-custom" data-amount="custom" onclick="if(window.aweCF&&aweCF.selectChip)aweCF.selectChip(this);"><?php esc_html_e( 'Custom', 'awe-charityflow' ); ?></button>
				</div>

				<div class="awe-custom-amount-wrap">
					<span class="awe-curr">$</span>
					<input type="number" name="amount" class="awe-custom-amount-input" min="5" value="<?php echo esc_attr( $def_amount ); ?>" oninput="if(window.aweCF&&aweCF.syncCustomAmount)aweCF.syncCustomAmount(this);">
				</div>
			</div>

			<!-- Donor Info Inputs -->
			<div class="awe-donor-quick-inputs">
				<input type="text" name="donor_name" class="awe-control awe-donor-name" placeholder="<?php esc_attr_e( 'Your Name (for Tax Receipt)', 'awe-charityflow' ); ?>" required>
				<input type="email" name="donor_email" class="awe-control awe-donor-email" placeholder="<?php esc_attr_e( 'Your Email (to receive 501(c)(3) Receipt)', 'awe-charityflow' ); ?>" required>
				<input type="text" name="donor_message" class="awe-control awe-donor-note" placeholder="<?php esc_attr_e( 'Leave an encouraging note (Optional)', 'awe-charityflow' ); ?>">
			</div>

			<!-- Action Trigger Button -->
			<button type="submit" class="awe-btn awe-btn-primary awe-btn-lg awe-trigger-donate" style="width:100%;">
				<?php echo esc_html( $btn_text ); ?>
			</button>

			<div class="awe-secure-footer">
				<span>🔒 <?php esc_html_e( 'Secure Stripe & PayPal', 'awe-charityflow' ); ?></span>
				<?php
				$tax_id = trim( (string) get_option( 'awe_cf_tax_id', '' ) );
				if ( '' !== $tax_id ) :
				?>
					<span>•</span>
					<span>TAX ID # <?php echo esc_html( $tax_id ); ?></span>
				<?php endif; ?>
			</div>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render Global Toast Element in Footer — conditionally on plugin pages only
	 *
	 * BUG-07 COMPLETE FIX: Now also detects any of the three CharityFlow shortcodes
	 * in the current page's post_content, satisfying the requirement that the toast
	 * renders on "page that actually uses any CharityFlow shortcode".
	 * Reference: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
	 */
	public static function render_global_toast_conditionally() {
		// 1. Always render in Elementor editor / preview mode.
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$elementor = \Elementor\Plugin::$instance;
			if ( $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode() ) {
				self::render_global_toast();
				return;
			}
		}

		// 2. Always render on CharityFlow CPT singular pages.
		if ( is_singular( array( 'awe_campaign', 'awe_document' ) ) ) {
			self::render_global_toast();
			return;
		}

		// 3. Always render on the dedicated secure checkout page.
		$checkout_id = absint( get_option( 'awe_cf_checkout_page_id', 0 ) );
		if ( $checkout_id && is_page( $checkout_id ) ) {
			self::render_global_toast();
			return;
		}

		// 4. BUG-07 FIX (complete): Render on any page whose content contains a
		//    CharityFlow shortcode — [awe_donate_box], [awe_campaigns_grid], [awe_documents_list].
		//    Uses WordPress native has_shortcode() which reads the global $post object.
		global $post;
		if ( $post instanceof WP_Post && ! empty( $post->post_content ) ) {
			$awe_shortcodes = array(
				'awe_donate_box',
				'awe_campaigns_grid',
				'awe_documents_list',
				'awe_secure_checkout',
				'awe_volunteer_form',
			);
			foreach ( $awe_shortcodes as $sc ) {
				if ( has_shortcode( $post->post_content, $sc ) ) {
					self::render_global_toast();
					return;
				}
			}
		}

		// 5. Allow third-party code to force-render via filter.
		if ( apply_filters( 'awe_cf_load_frontend_assets', false ) ) {
			self::render_global_toast();
		}
	}

	/**
	 * Render Global Toast Element in Footer
	 */
	public static function render_global_toast() {
		?>
		<!-- AWE CharityFlow Toast Notification -->
		<div id="aweGlobalToast" class="awe-global-toast">
			✓ <span id="aweGlobalToastText"><?php esc_html_e( 'Link copied to clipboard!', 'awe-charityflow' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Campaigns Grid shortcode
	 * [awe_campaigns_grid count="3"]
	 */
	public static function render_campaigns_grid( $atts = array() ) {
		$atts = shortcode_atts( array(
			'count' => 3,
		), $atts, 'awe_campaigns_grid' );

		$q = new WP_Query( array(
			'post_type'      => 'awe_campaign',
			'post_status'    => 'publish',
			'posts_per_page' => absint( $atts['count'] ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		) );

		if ( ! $q->have_posts() ) {
			return '<p style="text-align:center; color:#64748b; padding:2rem 0;">' . esc_html__( 'No volunteer campaigns found.', 'awe-charityflow' ) . '</p>';
		}

		ob_start();
		?>
		<div class="awe-campaigns-grid-container" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:1.5rem; margin:1.5rem 0;">
			<?php
			while ( $q->have_posts() ) :
				$q->the_post();
				$cid     = get_the_ID();
				$name    = get_post_meta( $cid, '_awe_volunteer_name', true );
		// BUG-13 FIX: Braces required by WordPress PHP Coding Standards.
		if ( empty( $name ) ) { $name = get_the_title(); }
				$country = get_post_meta( $cid, '_awe_country_badge', true );
				$goal    = floatval( get_post_meta( $cid, '_awe_target_goal', true ) );
				$raised  = floatval( get_post_meta( $cid, '_awe_raised_amount', true ) );
				if ( $goal <= 0 ) {
					$goal = 1500;
				}
				$percent = min( 100, round( ( $raised / $goal ) * 100 ) );
				$avatar  = get_post_meta( $cid, '_awe_avatar_url', true );
				if ( empty( $avatar ) && has_post_thumbnail( $cid ) ) {
					$avatar = get_the_post_thumbnail_url( $cid, 'medium' );
				}
				$link = get_permalink( $cid );
			?>
				<div class="awe-campaign-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 1px 3px rgba(0,0,0,0.05); transition:transform 0.2s, box-shadow 0.2s;">
					<?php if ( ! empty( $avatar ) ) : ?>
						<div style="height:200px; overflow:hidden; background:#f1f5f9; position:relative;">
							<img src="<?php echo esc_url( $avatar ); ?>" alt="<?php echo esc_attr( $name ); ?>" style="width:100%; height:100%; object-fit:cover;">
							<?php if ( ! empty( $country ) ) : ?>
								<span style="position:absolute; top:12px; left:12px; background:rgba(17,28,46,0.85); color:#ffffff; font-size:0.78rem; font-weight:700; padding:4px 10px; border-radius:9999px;"><?php echo esc_html( $country ); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<div style="padding:1.5rem; display:flex; flex-direction:column; flex:1;">
						<h3 style="margin:0 0 0.5rem; font-size:1.25rem; color:#111c2e;">
							<a href="<?php echo esc_url( $link ); ?>" style="color:#111c2e; text-decoration:none;"><?php echo esc_html( $name ); ?></a>
						</h3>
						<div style="margin-top:auto; padding-top:1rem;">
							<div style="display:flex; justify-content:space-between; font-size:0.88rem; margin-bottom:6px; color:#475569;">
								<span><strong>$<?php echo esc_html( number_format( $raised ) ); ?></strong> <?php esc_html_e( 'raised', 'awe-charityflow' ); ?></span>
								<span><?php printf( esc_html__( 'Goal: $%s', 'awe-charityflow' ), esc_html( number_format( $goal ) ) ); ?></span>
							</div>
							<div style="background:#e2e8f0; height:8px; border-radius:9999px; overflow:hidden; margin-bottom:1.25rem;">
								<div style="background:#cb4154; height:100%; width:<?php echo esc_attr( $percent ); ?>%;"></div>
							</div>
							<a href="<?php echo esc_url( $link ); ?>" style="display:block; text-align:center; background:#cb4154; color:#ffffff; padding:10px 16px; border-radius:8px; font-weight:700; text-decoration:none; font-size:0.95rem;"><?php esc_html_e( 'View Campaign & Donate', 'awe-charityflow' ); ?></a>
						</div>
					</div>
				</div>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Documents List shortcode
	 * [awe_documents_list]
	 */
	public static function render_documents_list() {
		$q = new WP_Query( array(
			'post_type'      => 'awe_document',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		) );

		if ( ! $q->have_posts() ) {
			return '';
		}

		ob_start();
		?>
		<div class="awe-documents-list-container" style="display:flex; flex-direction:column; gap:0.75rem; margin:1.5rem 0;">
			<?php
			while ( $q->have_posts() ) :
				$q->the_post();
				$doc_id   = get_the_ID();
				$title    = get_the_title();
				$pdf_url  = get_post_meta( $doc_id, '_awe_pdf_file_url', true );
				if ( empty( $pdf_url ) ) {
					$pdf_url = get_post_meta( $doc_id, '_awe_pdf_url', true );
				}
				$badge    = get_post_meta( $doc_id, '_awe_pdf_badge', true );
				$subtitle = get_post_meta( $doc_id, '_awe_pdf_subtitle', true );
			?>
				<div class="awe-document-row" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:1.2rem 1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
					<div style="display:flex; align-items:center; gap:1rem;">
						<div style="width:40px; height:40px; border-radius:8px; background:#fee2e2; color:#cb4154; display:flex; align-items:center; justify-content:center; font-size:1.25rem;">📄</div>
						<div>
							<h4 style="margin:0 0 0.25rem; font-size:1.05rem; color:#111c2e;"><?php echo esc_html( $title ); ?></h4>
							<?php if ( ! empty( $subtitle ) ) : ?>
								<p style="margin:0; font-size:0.85rem; color:#64748b;"><?php echo esc_html( $subtitle ); ?></p>
							<?php endif; ?>
						</div>
					</div>
					<div style="display:flex; align-items:center; gap:0.75rem;">
						<?php if ( ! empty( $badge ) ) : ?>
							<span style="background:#f1f5f9; color:#475569; font-size:0.8rem; font-weight:700; padding:4px 10px; border-radius:9999px;"><?php echo esc_html( $badge ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $pdf_url ) ) : ?>
							<a href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener" style="background:#111c2e; color:#ffffff; padding:8px 14px; border-radius:6px; text-decoration:none; font-size:0.88rem; font-weight:600;"><?php esc_html_e( 'Download PDF', 'awe-charityflow' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render Campaign Photo Gallery Shortcode
	 *
	 * [awe_campaign_gallery campaign_id="" columns="3"]
	 */
	public static function render_campaign_gallery( $atts = array() ) {
		$atts = shortcode_atts( array(
			'campaign_id' => get_the_ID(),
			'columns'     => 3,
		), $atts, 'awe_campaign_gallery' );

		$campaign_id = absint( $atts['campaign_id'] );
		$gallery_ids = get_post_meta( $campaign_id, '_awe_campaign_gallery_ids', true );

		if ( empty( $gallery_ids ) ) {
			return '';
		}

		$ids = array_filter( array_map( 'absint', explode( ',', $gallery_ids ) ) );
		if ( empty( $ids ) ) {
			return '';
		}

		$cols = max( 1, min( 6, absint( $atts['columns'] ) ) );
		ob_start();
		?>
		<div class="awe-campaign-gallery-grid" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap:16px; margin: 20px 0;">
			<?php foreach ( $ids as $img_id ) :
				$full_url  = wp_get_attachment_image_url( $img_id, 'large' );
				$thumb_url = wp_get_attachment_image_url( $img_id, 'medium_large' );
				if ( ! $thumb_url ) {
					$thumb_url = $full_url;
				}
				if ( $thumb_url ) :
			?>
				<div class="awe-gallery-card" style="border-radius:10px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08); aspect-ratio:4/3; background:#f1f5f9;">
					<a href="<?php echo esc_url( $full_url ); ?>" target="_blank" rel="noopener" style="display:block; width:100%; height:100%;">
						<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" style="width:100%; height:100%; object-fit:cover; transition:transform 0.3s ease; display:block;" />
					</a>
				</div>
			<?php endif; endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
}
