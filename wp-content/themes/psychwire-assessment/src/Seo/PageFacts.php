<?php
/**
 * Page copy read from the saved biography blocks.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment\Seo;

defined( 'ABSPATH' ) || exit;

/**
 * Extracts structured facts from the biography page content.
 */
final class PageFacts {

	/**
	 * Cached facts for the current request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $facts = null;

	/**
	 * Whether the current page uses the shared Biography template.
	 */
	public function is_bio_page(): bool {
		if ( is_front_page() && is_page() ) {
			return true;
		}

		return is_page() && 'bio' === get_page_template_slug();
	}

	/**
	 * Read the page copy out of the template blocks.
	 *
	 * @return array<string, mixed>
	 */
	public function facts(): array {
		if ( null !== $this->facts ) {
			return $this->facts;
		}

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

		$this->walk( $this->front_blocks(), $facts );

		$this->facts = $facts;

		return $this->facts;
	}

	/**
	 * ISO 8601 duration from a visible length such as "6 hours, online".
	 *
	 * @return array{duration: string, repeat: string}
	 */
	public function workload( string $length ): array {
		if ( ! preg_match( '/(\d+(?:\.\d+)?)\s*hours?/i', $length, $match ) ) {
			return array(
				'duration' => '',
				'repeat'   => '',
			);
		}

		$hours   = (float) $match[1];
		$whole   = (int) $hours;
		$minutes = (int) round( ( $hours - $whole ) * 60 );
		$iso     = 'PT' . $whole . 'H' . ( $minutes > 0 ? $minutes . 'M' : '' );
		$repeat  = preg_match( '/month/i', $length ) ? 'P1M' : '';

		return array(
			'duration' => $iso,
			'repeat'   => $repeat,
		);
	}

	/**
	 * First sentence of the biography, used as the meta description.
	 */
	public function meta_description( string $bio ): string {
		$bio = trim( $bio );

		if ( preg_match( '/^.*?[.!?](?:\s|$)/u', $bio, $match ) ) {
			return trim( $match[0] );
		}

		return $bio;
	}

	/**
	 * Blocks saved on this biography page.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function front_blocks(): array {
		$post = get_queried_object();

		if ( ! $post instanceof \WP_Post || '' === $post->post_content ) {
			return array();
		}

		return parse_blocks( $post->post_content );
	}

	/**
	 * Walk the block tree and fill the facts array.
	 *
	 * @param array<int, mixed>    $blocks Parsed blocks.
	 * @param array<string, mixed> $facts  Facts collected so far.
	 */
	private function walk( array $blocks, array &$facts ): void {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$name  = (string) ( $block['blockName'] ?? '' );
			$class = (string) ( $block['attrs']['className'] ?? '' );
			$html  = (string) ( $block['innerHTML'] ?? '' );

			if ( 'core/heading' === $name && 1 === (int) ( $block['attrs']['level'] ?? 2 ) ) {
				$facts['name'] = $this->block_text( $block );
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'intro__role' ) ) {
				$facts['job_title'] = $this->block_text( $block );
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'intro__bio' ) ) {
				$facts['bio'] = $this->block_text( $block );
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'eyebrow' ) ) {
				$place             = $this->block_text( $block );
				$parts             = array_map( 'trim', explode( ',', $place, 2 ) );
				$facts['locality'] = $parts[0] ?? '';
				$facts['region']   = $parts[1] ?? '';
			}

			if ( 'core/paragraph' === $name && str_contains( $class, 'courses__subject' ) ) {
				$facts['knows_about'] = $this->block_text( $block );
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
				$course = $this->course_from_block( $block );

				if ( '' !== $course['name'] ) {
					$facts['courses'][] = $course;
				}

				continue;
			}

			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$this->walk( $block['innerBlocks'], $facts );
			}
		}
	}

	/**
	 * Read one course card.
	 *
	 * @param array<string, mixed> $block Course card block.
	 * @return array{name: string, description: string, length: string}
	 */
	private function course_from_block( array $block ): array {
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
				$course['name'] = $this->block_text( $child );
			}

			if ( str_contains( $child_class, 'course-card__summary' ) ) {
				$course['description'] = $this->block_text( $child );
			}

			if ( str_contains( $child_class, 'course-card__meta' ) && preg_match_all( '/<span[^>]*>(.*?)<\/span>/', $child_html, $spans ) ) {
				$course['length'] = trim( wp_strip_all_tags( (string) end( $spans[1] ) ) );
			}
		}

		return $course;
	}

	/**
	 * Plain text from a block's saved HTML.
	 *
	 * @param array<string, mixed> $block Parsed block.
	 */
	private function block_text( array $block ): string {
		return trim( wp_strip_all_tags( (string) ( $block['innerHTML'] ?? '' ) ) );
	}
}
