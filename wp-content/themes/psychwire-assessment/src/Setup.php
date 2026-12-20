<?php
/**
 * Theme supports used by the Site Editor and the front end.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment;

defined( 'ABSPATH' ) || exit;

/**
 * Registers editor and front-end theme support.
 */
final class Setup {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
	}

	/**
	 * Theme supports used by the Site Editor and the front end.
	 */
	public function setup(): void {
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
}
