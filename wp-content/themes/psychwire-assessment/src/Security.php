<?php
/**
 * Response headers for every front-end view.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment;

defined( 'ABSPATH' ) || exit;

/**
 * Sends a small set of security headers on public responses.
 */
final class Security {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'send_headers', array( $this, 'send_headers' ) );
	}

	/**
	 * Response headers for every front-end view.
	 */
	public function send_headers(): void {
		if ( headers_sent() || is_admin() ) {
			return;
		}

		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );
	}
}
