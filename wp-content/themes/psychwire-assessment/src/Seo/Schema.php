<?php
/**
 * JSON-LD graph for the biography page.
 *
 * @package Psychwire_Assessment
 */

namespace Psychwire\Assessment\Seo;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the schema.org graph from page facts.
 */
final class Schema {

	/**
	 * Page facts reader.
	 *
	 * @var PageFacts
	 */
	private PageFacts $page_facts;

	/**
	 * @param PageFacts $page_facts Page facts reader.
	 */
	public function __construct( PageFacts $page_facts ) {
		$this->page_facts = $page_facts;
	}

	/**
	 * Print the JSON-LD graph.
	 *
	 * @param array<string, mixed> $facts       Page facts.
	 * @param string               $page_url    Canonical page URL.
	 * @param string               $description Meta description.
	 * @param string               $title       Document title.
	 */
	public function print_graph( array $facts, string $page_url, string $description, string $title ): void {
		$person_id    = $page_url . '#person';
		$course_nodes = array();
		$course_ids   = array();

		foreach ( $facts['courses'] as $course ) {
			$course_id    = $page_url . '#course-' . sanitize_title( $course['name'] );
			$course_ids[] = array( '@id' => $course_id );
			$workload     = $this->page_facts->workload( $course['length'] );

			$instance = array(
				'@type'      => 'CourseInstance',
				'courseMode' => 'online',
			);

			if ( '' !== $workload['duration'] ) {
				$instance['courseWorkload'] = $workload['duration'];
			}

			if ( '' !== $workload['repeat'] ) {
				$instance['courseSchedule'] = array(
					'@type'           => 'Schedule',
					'repeatFrequency' => $workload['repeat'],
					'duration'        => $workload['duration'],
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
}
