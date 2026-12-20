<?php
/**
 * Front-end cleanup that the Site Editor cannot express.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment;

defined( 'ABSPATH' ) || exit;

/**
 * Removes unused core output from the public pages.
 */
final class Frontend {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'remove_scripted_skip_link' ), 1 );
		add_action( 'init', array( $this, 'disable_emoji' ) );
	}

	/**
	 * The header template already prints a skip link. Core adds a second one with JavaScript.
	 */
	public function remove_scripted_skip_link(): void {
		remove_action( 'wp_footer', 'the_block_template_skip_link' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
	}

	/**
	 * WordPress emoji detection is unused on this page.
	 */
	public function disable_emoji(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}
}
