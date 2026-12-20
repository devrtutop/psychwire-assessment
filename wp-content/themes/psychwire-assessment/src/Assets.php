<?php
/**
 * Front-end and editor styles, plus font preloads.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues stylesheets and preloads the registered fonts.
 */
final class Assets {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_action( 'wp_head', array( $this, 'preload_fonts' ), 2 );
	}

	/**
	 * Load the theme stylesheets. Block themes do not enqueue style.css on their own.
	 */
	public function enqueue_styles(): void {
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

	/**
	 * Preload the two font files theme.json registers.
	 */
	public function preload_fonts(): void {
		foreach ( array( 'inter-latin-400.woff2', 'inter-latin-500.woff2' ) as $file ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( 'assets/fonts/' . $file ) )
			);
		}
	}
}
