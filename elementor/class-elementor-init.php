<?php
/**
 * Elementor Integration Orchestrator for AWE CharityFlow
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_CF_Elementor_Init' ) ) {
class AWE_CF_Elementor_Init {

	/**
	 * Initialize
	 */
	public static function init() {
		// Include and initialize Custom Queries
		require_once AWE_CF_PLUGIN_DIR . 'elementor/class-elementor-queries.php';
		\AWE_CF_Elementor_Queries::init();

		add_action( 'elementor/init', array( __CLASS__, 'on_elementor_init' ) );
	}


	/**
	 * When Elementor is Fully Initialized
	 */
	public static function on_elementor_init() {
		// Register Widget Category
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_widget_category' ) );

		// Register Native Widgets (Works in both Free and Pro)
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );

		// Register Dynamic Tags
		add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'register_dynamic_tags' ) );
	}

	/**
	 * Register Widget Category
	 */
	public static function register_widget_category( $elements_manager ) {
		$elements_manager->add_category(
			'awe-charityflow',
			array(
				'title' => esc_html__( 'AWE CharityFlow Engine', 'awe-charityflow' ),
				'icon'  => 'fa fa-heart',
			)
		);
	}

	/**
	 * Register Dynamic Tags Group & Tags
	 */
	public static function register_dynamic_tags( $dynamic_tags_manager ) {
		// Ensure Elementor Core DynamicTags Tag class exists
		if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
			return;
		}

		// 1. Volunteer Campaigns Group
		$dynamic_tags_manager->register_group(
			'awe-campaign-group',
			array(
				'title' => esc_html__( '❤️ Volunteer Campaign Data', 'awe-charityflow' ),
			)
		);

		// 2. PDF Documents Group
		$dynamic_tags_manager->register_group(
			'awe-document-group',
			array(
				'title' => esc_html__( '📄 PDF Documents Data', 'awe-charityflow' ),
			)
		);

		// 3. Donors Wall Group
		$dynamic_tags_manager->register_group(
			'awe-donor-group',
			array(
				'title' => esc_html__( '🏆 Donors Wall Data', 'awe-charityflow' ),
			)
		);

		// Include All Dynamic Tag Classes
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-volunteer-name.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-country-badge.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-trip-title.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-trip-dates.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-target-goal.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-raised-amount.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-goal-summary.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-remaining-amount.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-progress-percent.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donors-count.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-campaign-story.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-campaign-url.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donate-action.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-share-facebook.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-share-twitter.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-share-whatsapp.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-share-email.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-copy-link.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-pdf-download-url.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-document-badge.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-document-subtitle.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donor-name.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donor-amount.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donor-note.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donation-date.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donor-initial.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-donor-tier.php';

		// Register Dynamic Tags
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Volunteer_Name() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Country_Badge() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Trip_Title() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Trip_Dates() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Target_Goal() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Raised_Amount() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Goal_Summary() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Remaining_Amount() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Progress_Percent() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donors_Count() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Campaign_Story() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Campaign_URL() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donate_Action() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Share_Facebook() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Share_Twitter() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Share_WhatsApp() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Share_Email() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Copy_Link() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_PDF_Download_URL() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Document_Badge() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Document_Subtitle() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donor_Name() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donor_Amount() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donor_Note() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donation_Date() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donor_Initial() );
		$dynamic_tags_manager->register( new \AWE_CF_Tag_Donor_Tier() );

		// Register Data Tags (Image Tags) if Data_Tag class exists
		if ( class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) ) {
			require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-volunteer-avatar.php';
			require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-campaign-cover.php';
			require_once AWE_CF_PLUGIN_DIR . 'elementor/dynamic-tags/tag-campaign-gallery.php';

			$dynamic_tags_manager->register( new \AWE_CF_Tag_Volunteer_Avatar() );
			$dynamic_tags_manager->register( new \AWE_CF_Tag_Campaign_Cover() );
			$dynamic_tags_manager->register( new \AWE_CF_Tag_Campaign_Gallery() );
		}
	}

	/**
	 * Register Native Elementor Widgets
	 */
	public static function register_widgets( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once AWE_CF_PLUGIN_DIR . 'elementor/widgets/widget-donation-box.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/widgets/widget-campaign-grid.php';
		require_once AWE_CF_PLUGIN_DIR . 'elementor/widgets/widget-documents-list.php';

		$widgets_manager->register( new \AWE_CF_Widget_Donation_Box() );
		$widgets_manager->register( new \AWE_CF_Widget_Campaign_Grid() );
		$widgets_manager->register( new \AWE_CF_Widget_Documents_List() );
	}
}
}
