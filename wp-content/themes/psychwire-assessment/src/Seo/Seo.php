<?php
/**
 * Title, meta description, language, and JSON-LD.
 *
 * Visible copy lives in the block templates. Structured data is read from
 * those blocks so a Site Editor change stays in the schema.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment\Seo;

defined( 'ABSPATH' ) || exit;

/**
 * Registers SEO filters and prints the biography head tags.
 */
final class Seo {

	/**
	 * Page facts reader.
	 *
	 * @var PageFacts
	 */
	private PageFacts $page_facts;

	/**
	 * Schema printer.
	 *
	 * @var Schema
	 */
	private Schema $schema;

	/**
	 * @param PageFacts $page_facts Page facts reader.
	 */
	public function __construct( PageFacts $page_facts ) {
		$this->page_facts = $page_facts;
		$this->schema     = new Schema( $page_facts );
	}

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_filter( 'language_attributes', array( $this, 'language_attributes' ) );
		add_filter( 'document_title_parts', array( $this, 'document_title_parts' ) );
		add_filter( 'document_title_separator', array( $this, 'document_title_separator' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'sitemap_provider' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( $this, 'sitemap_post_types' ) );
		add_action( 'wp_head', array( $this, 'seo_head' ), 1 );
	}

	/**
	 * Mark the public pages as Australian English.
	 *
	 * @param string $output Existing language attributes.
	 */
	public function language_attributes( string $output ): string {
		if ( is_admin() ) {
			return $output;
		}

		return 'lang="en-AU" dir="ltr"';
	}

	/**
	 * Front-page title from the template heading and role.
	 *
	 * @param array<string, string> $parts Document title parts.
	 * @return array<string, string>
	 */
	public function document_title_parts( array $parts ): array {
		if ( is_404() ) {
			$parts['title'] = __( 'Page not found', 'psychwire-assessment' );
			return $parts;
		}

		if ( ! $this->page_facts->is_bio_page() ) {
			return $parts;
		}

		$facts = $this->page_facts->facts();

		if ( '' === $facts['name'] ) {
			return $parts;
		}

		return array(
			'title'   => $facts['name'],
			'tagline' => $facts['job_title'],
		);
	}

	/**
	 * Use the separator from the assessment title.
	 */
	public function document_title_separator(): string {
		return $this->page_facts->is_bio_page() ? '|' : '-';
	}

	/**
	 * Publish pages only.
	 *
	 * @param \WP_Sitemaps_Provider|false $provider Provider instance.
	 * @param string                      $name     Provider name.
	 * @return \WP_Sitemaps_Provider|false
	 */
	public function sitemap_provider( $provider, string $name ) {
		if ( in_array( $name, array( 'users', 'taxonomies' ), true ) ) {
			return false;
		}

		return $provider;
	}

	/**
	 * Keep the sitemap to pages.
	 *
	 * @param array<string, \WP_Post_Type> $post_types Post types in the sitemap.
	 * @return array<string, \WP_Post_Type>
	 */
	public function sitemap_post_types( array $post_types ): array {
		unset( $post_types['post'] );

		return $post_types;
	}

	/**
	 * Print the meta description and JSON-LD graph.
	 */
	public function seo_head(): void {
		if ( ! $this->page_facts->is_bio_page() ) {
			return;
		}

		$facts = $this->page_facts->facts();

		if ( '' === $facts['name'] || '' === $facts['bio'] ) {
			return;
		}

		$page_url    = get_permalink();
		$description = $this->page_facts->meta_description( $facts['bio'] );
		$title       = $facts['name'] . ( '' !== $facts['job_title'] ? ' | ' . $facts['job_title'] : '' );

		printf(
			'<meta name="description" content="%s" />' . "\n",
			esc_attr( $description )
		);

		$this->schema->print_graph( $facts, (string) $page_url, $description, $title );
	}
}
