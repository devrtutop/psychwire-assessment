<?php
/**
 * Theme bootstrap.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the theme services.
 */
final class Theme {

	/**
	 * Start the theme.
	 */
	public static function boot(): void {
		( new Setup() )->register();
		( new Assets() )->register();
		( new Frontend() )->register();
		( new Security() )->register();
		( new Seo\Seo( new Seo\PageFacts() ) )->register();
	}
}
