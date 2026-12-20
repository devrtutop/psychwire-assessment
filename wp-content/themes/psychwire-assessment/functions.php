<?php
/**
 * Psychwire Assessment theme.
 *
 * Block templates and template parts live in their own folders.
 * This file loads Composer and boots the namespaced theme classes.
 *
 * @package Psychwire_Assessment
 */

defined( 'ABSPATH' ) || exit;

$psychwire_assessment_autoload = get_template_directory() . '/vendor/autoload.php';

if ( ! is_readable( $psychwire_assessment_autoload ) ) {
	return;
}

require_once $psychwire_assessment_autoload;

Psychwire\Assessment\Theme::boot();
