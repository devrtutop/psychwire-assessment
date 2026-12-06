<?php
/**
 * Title, meta description, language, and JSON-LD.
 *
 * Visible copy lives in the block templates. Structured data is read from
 * those blocks so a Site Editor change stays in the schema.
 *
 * @package Psychwire_Assessment
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mark the public pages as Australian English.
 *
 * @param string $output Existing language attributes.
 */
function psychwire_assessment_language_attributes( string $output ): string {
	if ( is_admin() ) {
		return $output;
	}

	return 'lang="en-AU" dir="ltr"';
}
add_filter( 'language_attributes', 'psychwire_assessment_language_attributes' );

/**
 * Whether the current page uses the shared Biography template.
 */
function psychwire_assessment_is_bio_page(): bool {
	if ( is_front_page() && is_page() ) {
		return true;
	}

	return is_page() && 'bio' === get_page_template_slug();
}

/**
 * Blocks saved on this biography page.
 *
 * @return array<int, array<string, mixed>>
 */
function psychwire_assessment_front_blocks(): array {
	$post = get_queried_object();

	if ( ! $post instanceof WP_Post || '' === $post->post_content ) {
		return array();
	}

	return parse_blocks( $post->post_content );
}

/**
 * Plain text from a block's saved HTML.
 *
 * @param array<string, mixed> $block Parsed block.
 */
function psychwire_assessment_block_text( array $block ): string {
	return trim( wp_strip_all_tags( (string) ( $block['innerHTML'] ?? '' ) ) );
}

/**
 * Read the page copy out of the template blocks.
 *
 * @return array<string, mixed>
 */
function psychwire_assessment_page_facts(): array {
	$facts = array(
		'name'        => '',
		'job_title'   => '',
		'bio'         => '',
		'email'       => '',
		'locality'    => '',
		'region'      => '',
		'knows_about' => '',
		'image'       => '',
		'image_alt'   => '',
		'courses'     => array(),
	);

	$walk = static function ( array $blocks ) use ( &$walk, &$facts ): void {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$name  = (string) ( $block['blockName'] ?? '' );
			$class = (string) ( $block['attrs']['className'] ?? '' );
			$html  = (string) ( $block['innerHTML'] ?? '' );

			if ( 'core/heading' === $name && 1 === (int) ( $block['attrs']['level'] ?? 2 ) ) {
				$facts['name'] = psychwire_assessment_block_text( $block );
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'intro__role' ) ) {
				$facts['job_title'] = psychwire_assessment_block_text( $block );
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'intro__bio' ) ) {
				$facts['bio'] = psychwire_assessment_block_text( $block );
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'eyebrow' ) ) {
				$place = psychwire_assessment_block_text( $block );
				$parts = array_map( 'trim', explode( ',', $place, 2 ) );
				$facts['locality'] = $parts[0] ?? '';
				$facts['region']   = $parts[1] ?? '';
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'courses__subject' ) ) {
				$facts['knows_about'] = psychwire_assessment_block_text( $block );
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'contact__email' ) && preg_match( '/mailto:([^"\']+)/', $html, $match ) ) {
				$facts['email'] = sanitize_email( rawurldecode( $match[1] ) );
			}

			if ( 'core/image' === $name && '' === $facts['image'] && preg_match( '/<img\b[^>]*>/', $html, $match ) ) {
				$tag = $match[0];
				if ( preg_match( '/\bsrc="([^"]+)"/', $tag, $src ) ) {
					$facts['image'] = $src[1];
				}
				if ( preg_match( '/\balt="([^"]*)"/', $tag, $alt ) ) {
					$facts['image_alt'] = $alt[1];
				}
			}

			if ( 'core/group' === $name && str_contains( $class, 'course-card' ) ) {
				$course = array(
					'name'        => '',
					'description' => '',
					'length'      => '',
				);

				foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $child ) {
					if ( ! is_array( $child ) ) {
						continue;
					}

					$child_name  = (string) ( $child['blockName'] ?? '' );
					$child_class = (string) ( $child['attrs']['className'] ?? '' );
					$child_html  = (string) ( $child['innerHTML'] ?? '' );

					if ( 'core/heading' === $child_name ) {
						$course['name'] = psychwire_assessment_block_text( $child );
					}

					if ( str_contains( $child_class, 'course-card__summary' ) ) {
						$course['description'] = psychwire_assessment_block_text( $child );
					}

					if ( str_contains( $child_class, 'course-card__meta' ) && preg_match_all( '/<span[^>]*>(.*?)<\/span>/', $child_html, $spans ) ) {
						$course['length'] = trim( wp_strip_all_tags( (string) end( $spans[1] ) ) );
					}
				}

				if ( '' !== $course['name'] ) {
					$facts['courses'][] = $course;
				}

				continue;
			}

			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$walk( $block['innerBlocks'] );
			}
		}
	};

	$walk( psychwire_assessment_front_blocks() );

	return $facts;
}

/**
 * ISO 8601 duration from a visible length such as "6 hours, online".
 *
 * @return array{0: string, 1: string} Duration and repeat frequency.
 */
function psychwire_assessment_workload( string $length ): array {
	if ( ! preg_match( '/(\d+(?:\.\d+)?)\s*hours?/i', $length, $match ) ) {
		return array( '', '' );
	}

	$hours   = (float) $match[1];
	$whole   = (int) $hours;
	$minutes = (int) round( ( $hours - $whole ) * 60 );
	$iso     = 'PT' . $whole . 'H' . ( $minutes > 0 ? $minutes . 'M' : '' );
	$repeat  = preg_match( '/month/i', $length ) ? 'P1M' : '';

	return array( $iso, $repeat );
}

/**
 * First sentence of the biography, used as the meta description.
 */
function psychwire_assessment_meta_description( string $bio ): string {
	$bio = trim( $bio );

	if ( preg_match( '/^.*?[.!?](?:\s|$)/u', $bio, $match ) ) {
		return trim( $match[0] );
	}

	return $bio;
}

/**
 * Front-page title from the template heading and role.
 *
 * @param array<string, string> $parts Document title parts.
 * @return array<string, string>
 */
function psychwire_assessment_document_title_parts( array $parts ): array {
	if ( is_404() ) {
		$parts['title'] = __( 'Page not found', 'psychwire-assessment' );
		return $parts;
	}

	if ( ! psychwire_assessment_is_bio_page() ) {
		return $parts;
	}

	$facts = psychwire_assessment_page_facts();

	if ( '' === $facts['name'] ) {
		return $parts;
	}

	return array(
		'title'   => $facts['name'],
		'tagline' => $facts['job_title'],
	);
}
add_filter( 'document_title_parts', 'psychwire_assessment_document_title_parts' );

/**
 * Use the separator from the assessment title.
 */
function psychwire_assessment_document_title_separator(): string {
	return psychwire_assessment_is_bio_page() ? '|' : '-';
}
add_filter( 'document_title_separator', 'psychwire_assessment_document_title_separator' );

/**
 * Publish pages only.
 *
 * @param WP_Sitemaps_Provider|false $provider Provider instance.
 * @param string                     $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function psychwire_assessment_sitemap_provider( $provider, string $name ) {
	if ( in_array( $name, array( 'users', 'taxonomies' ), true ) ) {
		return false;
	}

	return $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'psychwire_assessment_sitemap_provider', 10, 2 );

/**
 * Keep the sitemap to pages.
 *
 * @param array<string, WP_Post_Type> $post_types Post types in the sitemap.
 * @return array<string, WP_Post_Type>
 */
function psychwire_assessment_sitemap_post_types( array $post_types ): array {
	unset( $post_types['post'] );

	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'psychwire_assessment_sitemap_post_types' );

/**
 * Print the meta description and JSON-LD graph.
 */
function psychwire_assessment_seo_head(): void {
	if ( ! psychwire_assessment_is_bio_page() ) {
		return;
	}

	$facts = psychwire_assessment_page_facts();

	if ( '' === $facts['name'] || '' === $facts['bio'] ) {
		return;
	}

	$page_url    = get_permalink();
	$person_id   = $page_url . '#person';
	$description = psychwire_assessment_meta_description( $facts['bio'] );
	$title       = $facts['name'] . ( '' !== $facts['job_title'] ? ' | ' . $facts['job_title'] : '' );

	printf(
		'<meta name="description" content="%s" />' . "\n",
		esc_attr( $description )
	);

	$course_nodes = array();
	$course_ids   = array();

	foreach ( $facts['courses'] as $course ) {
		$course_id    = $page_url . '#course-' . sanitize_title( $course['name'] );
		$course_ids[] = array( '@id' => $course_id );
		list( $workload, $repeat ) = psychwire_assessment_workload( $course['length'] );

		$instance = array(
			'@type'      => 'CourseInstance',
			'courseMode' => 'online',
		);

		if ( '' !== $workload ) {
			$instance['courseWorkload'] = $workload;
		}

		if ( '' !== $repeat ) {
			$instance['courseSchedule'] = array(
				'@type'           => 'Schedule',
				'repeatFrequency' => $repeat,
				'duration'        => $workload,
			);
		}

		$course_nodes[] = array(
			'@type'             => 'Course',
			'@id'               => $course_id,
			'name'              => $course['name'],
			'description'       => $course['description'],
			'provider'          => array( '@id' => $person_id ),
			'hasCourseInstance' => $instance,
		);
	}

	$image = $facts['image'];
	if ( '' !== $image && ! preg_match( '#^https?://#i', $image ) ) {
		$image = home_url( $image );
	}

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array_merge(
			array(
				array(
					'@type'       => 'WebPage',
					'@id'         => $page_url . '#webpage',
					'url'         => $page_url,
					'name'        => $title,
					'description' => $description,
					'inLanguage'  => 'en-AU',
					'about'       => array( '@id' => $person_id ),
					'mainEntity'  => array( '@id' => $person_id ),
					'hasPart'     => $course_ids,
				),
				array(
					'@type'       => 'Person',
					'@id'         => $person_id,
					'name'        => $facts['name'],
					'jobTitle'    => $facts['job_title'],
					'email'       => 'mailto:' . $facts['email'],
					'url'         => $page_url,
					'image'       => $image,
					'description' => $facts['bio'],
					'knowsAbout'  => $facts['knows_about'],
					'address'     => array(
						'@type'           => 'PostalAddress',
						'addressLocality' => $facts['locality'],
						'addressCountry'  => 'AU',
					),
				),
			),
			$course_nodes
		),
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'psychwire_assessment_seo_head', 1 );
