<?php
/**
 * Elementor Dynamic Tag: Campaign Content & Story (Multi-source Selector)
 *
 * @package AWE_CharityFlow
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

class AWE_CF_Tag_Campaign_Story extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'awe-campaign-story';
	}

	public function get_title() {
		return esc_html__( 'Campaign Content / Story', 'awe-charityflow' );
	}

	public function get_group() {
		return 'awe-campaign-group';
	}

	public function get_categories() {
		return array( 'text' );
	}

	protected function register_controls() {
		$this->add_control(
			'content_source',
			array(
				'label'   => esc_html__( 'Select Content Source', 'awe-charityflow' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'excerpt',
				'options' => array(
					'excerpt'             => esc_html__( 'Short Excerpt (Auto from Volunteer Story)', 'awe-charityflow' ),
					'volunteer_story'     => esc_html__( 'Volunteer Personal Story (Full Text)', 'awe-charityflow' ),
					'charity_description' => esc_html__( 'Charity / Trip Full Description (From Main Editor)', 'awe-charityflow' ),
				),
			)
		);

		$this->add_control(
			'trim_type',
			array(
				'label'     => esc_html__( 'Trim By', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'words',
				'options'   => array(
					'words'      => esc_html__( 'Word Count', 'awe-charityflow' ),
					'characters' => esc_html__( 'Character Count', 'awe-charityflow' ),
				),
				'condition' => array(
					'content_source' => 'excerpt',
				),
			)
		);

		$this->add_control(
			'word_limit',
			array(
				'label'     => esc_html__( 'Max Words', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'default'   => 20,
				'min'       => 1,
				'max'       => 500,
				'condition' => array(
					'content_source' => 'excerpt',
					'trim_type'      => 'words',
				),
			)
		);

		$this->add_control(
			'char_limit',
			array(
				'label'     => esc_html__( 'Max Characters', 'awe-charityflow' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'default'   => 120,
				'min'       => 10,
				'max'       => 2000,
				'condition' => array(
					'content_source' => 'excerpt',
					'trim_type'      => 'characters',
				),
			)
		);
	}

	public function render() {
		$post_id = get_the_ID();
		$post    = get_post( $post_id );
		if ( ! $post ) {
			return;
		}

		$settings = $this->get_settings();
		$source   = isset( $settings['content_source'] ) ? $settings['content_source'] : 'excerpt';

		if ( 'volunteer_story' === $source ) {
			$story = get_post_meta( $post_id, '_awe_volunteer_story', true );
			if ( empty( $story ) ) {
				$story = $post->post_content;
			}
			echo wp_kses_post( wpautop( $story ) );
		} elseif ( 'charity_description' === $source ) {
			echo wp_kses_post( wpautop( $post->post_content ) );
		} else {
			// Short Excerpt: auto-generated from Volunteer Story (fallback to post_content)
			$text = get_post_meta( $post_id, '_awe_volunteer_story', true );
			if ( empty( $text ) ) {
				$text = $post->post_content;
			}
			$clean_text = wp_strip_all_tags( $text );

			$trim_type = isset( $settings['trim_type'] ) ? $settings['trim_type'] : 'words';

			if ( 'characters' === $trim_type ) {
				$char_limit = ! empty( $settings['char_limit'] ) ? absint( $settings['char_limit'] ) : 120;
				if ( mb_strlen( $clean_text ) > $char_limit ) {
					$clean_text = mb_substr( $clean_text, 0, $char_limit ) . '...';
				}
				echo esc_html( $clean_text );
			} else {
				$word_limit = ! empty( $settings['word_limit'] ) ? absint( $settings['word_limit'] ) : 20;
				echo esc_html( wp_trim_words( $clean_text, $word_limit, '...' ) );
			}
		}
	}
}
