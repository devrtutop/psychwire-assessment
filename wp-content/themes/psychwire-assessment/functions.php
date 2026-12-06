<?php
/**
 * Psychwire Assessment theme.
 *
 * Block templates and template parts live in their own folders.
 * This file loads theme support and the small set of PHP the Site Editor
 * cannot express: the skip link, security headers, font preload, and structured data.
 *
 * @package Psychwire_Assessment
 */

defined( 'ABSPATH' ) || exit;

require get_template_directory() . '/inc/seo.php';

/**
 * Theme supports used by the Site Editor and the front end.
 */
function psychwire_assessment_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support(
		'html5',
		array(
			'style',
			'script',
		)
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 54,
			'width'       => 162,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_editor_style(
		array(
			'assets/css/normalize.css',
			'assets/css/root.css',
			'assets/css/header.css',
			'assets/css/footer.css',
			'assets/css/intro.css',
			'assets/css/courses.css',
			'assets/css/contact.css',
		)
	);
}
add_action( 'after_setup_theme', 'psychwire_assessment_setup' );

/**
 * Load the theme stylesheets. Block themes do not enqueue style.css on their own.
 */
function psychwire_assessment_enqueue_styles(): void {
	$base    = get_template_directory_uri() . '/assets/css/';
	$version = wp_get_theme()->get( 'Version' );
	$files   = array(
		'psychwire-assessment-normalize' => array( 'normalize.css', array() ),
		'psychwire-assessment-root'      => array( 'root.css', array( 'psychwire-assessment-normalize' ) ),
		'psychwire-assessment-header'    => array( 'header.css', array( 'psychwire-assessment-root' ) ),
		'psychwire-assessment-footer'    => array( 'footer.css', array( 'psychwire-assessment-root' ) ),
		'psychwire-assessment-intro'     => array( 'intro.css', array( 'psychwire-assessment-root' ) ),
		'psychwire-assessment-courses'   => array( 'courses.css', array( 'psychwire-assessment-root' ) ),
		'psychwire-assessment-contact'   => array( 'contact.css', array( 'psychwire-assessment-root' ) ),
	);

	foreach ( $files as $handle => $file ) {
		wp_enqueue_style( $handle, $base . $file[0], $file[1], $version );
	}
}
add_action( 'wp_enqueue_scripts', 'psychwire_assessment_enqueue_styles' );

/**
 * The header template already prints a skip link. Core adds a second one with JavaScript.
 */
function psychwire_assessment_remove_scripted_skip_link(): void {
	remove_action( 'wp_footer', 'the_block_template_skip_link' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
}
add_action( 'wp_enqueue_scripts', 'psychwire_assessment_remove_scripted_skip_link', 1 );

/**
 * WordPress emoji detection is unused on this page.
 */
function psychwire_assessment_disable_emoji(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'psychwire_assessment_disable_emoji' );

/**
 * Preload the two font files theme.json registers.
 */
function psychwire_assessment_preload_fonts(): void {
	foreach ( array( 'inter-latin-400.woff2', 'inter-latin-500.woff2' ) as $file ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/' . $file ) )
		);
	}
}
add_action( 'wp_head', 'psychwire_assessment_preload_fonts', 2 );

/**
 * Response headers for every front-end view.
 */
function psychwire_assessment_security_headers(): void {
	if ( headers_sent() || is_admin() ) {
		return;
	}

	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );
}
add_action( 'send_headers', 'psychwire_assessment_security_headers' );
