<?php
/**
 * Define the movie list admin page class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Query\Movies as MovieQuery;
use WPMovieLibrary\Registrars\Taxonomies;

/**
 * Render the movie list, above the core list table of movies.
 *
 * Single-action class: instantiated on demand by Backstage on the movie
 * list screen (`edit.php?post_type=movie`) and invoked directly. The list
 * is driven by Alpine (`admin/assets/js/movies.js`) through
 * `GET /wpmovielibrary/v1/movies`; it covers the core list table, which
 * stays the list without JavaScript and behind the "Classic list" link
 * (`mode=classic`).
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movies {

	use Renderable;

	/**
	 * Taxonomies with more terms than this are searched (autocomplete)
	 * rather than listed in the filters.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const LISTED_TERMS = 60;

	/**
	 * Render the movie list.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __invoke() {

		$query = MovieQuery::get_instance();

		$statuses = [];
		foreach ( $query->statuses() as $status ) {
			$object              = get_post_status_object( $status );
			$statuses[ $status ] = $object ? $object->label : $status;
		}

		$taxonomies = [];
		foreach ( Taxonomies::keys() as $key ) {
			$taxonomy = get_taxonomy( Taxonomies::name( $key ) );
			if ( ! $taxonomy ) {
				continue;
			}
			$count   = (int) wp_count_terms( [ 'taxonomy' => $taxonomy->name, 'hide_empty' => true ] );
			$options = null;
			if ( $count <= self::LISTED_TERMS ) {
				$terms   = get_terms( [ 'taxonomy' => $taxonomy->name, 'hide_empty' => true, 'orderby' => 'name' ] );
				$options = is_array( $terms ) ? array_values( array_map( fn( $term ) => [ 'id' => (int) $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) ], $terms ) ) : [];
			}
			$taxonomies[ $key ] = [
				'label'    => $taxonomy->labels->name,
				'singular' => $taxonomy->labels->singular_name,
				'path'     => '/' . ( $taxonomy->rest_namespace ?: 'wp/v2' ) . '/' . ( $taxonomy->rest_base ?: $taxonomy->name ),
				'options'  => $options,
				'count'    => $count,
			];
		}

		$type = get_post_type_object( 'movie' );

		$this->render( 'movies', [
			'hook_suffix' => 'edit-movie',
			'post_type'   => 'movie',
			'variant'     => 'movies',
			'state'       => [
				'counts'     => $query->counts(),
				'statuses'   => $statuses,
				'taxonomies' => $taxonomies,
				'columns'    => $this->columns( $taxonomies ),
				'bounds'     => [
					'year'    => $query->bounds( 'year' ),
					'runtime' => $query->bounds( 'runtime' ),
				],
				'canEnrich'  => current_user_can( 'manage_options' ),
				'canPublish' => $type && current_user_can( $type->cap->publish_posts ),
				'links'      => [
					'trash' => admin_url( 'edit.php?post_status=trash&post_type=movie&mode=classic' ),
				],
				'i18n'       => [
					'all'          => _x( 'All', 'movies', 'wpmovielibrary' ),
					/* translators: 1: current page, 2: number of pages */
					'page'         => __( '%1$d of %2$d', 'wpmovielibrary' ),
					'noMovies'     => __( 'No movies yet.', 'wpmovielibrary' ),
					'noResults'    => __( 'No movies match these filters.', 'wpmovielibrary' ),
					'notRated'     => __( 'Not rated', 'wpmovielibrary' ),
					/* translators: %s: rating, e.g. "3.5" */
					'rated'        => __( 'Rated %s out of 5', 'wpmovielibrary' ),
					/* translators: %s: search words */
					'search'       => __( 'Search: %s', 'wpmovielibrary' ),
					/* translators: 1: filter label, 2: value */
					'filter'       => __( '%1$s: %2$s', 'wpmovielibrary' ),
					/* translators: %s: lowest value */
					'from'         => __( 'from %s', 'wpmovielibrary' ),
					/* translators: %s: highest value */
					'to'           => __( 'up to %s', 'wpmovielibrary' ),
					'year'         => __( 'Year', 'wpmovielibrary' ),
					'runtime'      => __( 'Runtime', 'wpmovielibrary' ),
					'rating'       => __( 'Rating', 'wpmovielibrary' ),
					'tmdb'         => __( 'TMDb', 'wpmovielibrary' ),
					'status'       => __( 'Status', 'wpmovielibrary' ),
					/* translators: 1: hours, 2: minutes */
					'duration'     => __( '%1$d h %2$02d', 'wpmovielibrary' ),
					/* translators: %d: minutes */
					'minutes'      => __( '%d min', 'wpmovielibrary' ),
					'tmdbStates'   => [
						'synced'  => __( 'Complete', 'wpmovielibrary' ),
						'pending' => __( 'To complete', 'wpmovielibrary' ),
						'none'    => __( 'No TMDb id', 'wpmovielibrary' ),
					],
					/* translators: %s: number of more terms */
					'more'         => __( '+%s', 'wpmovielibrary' ),
					'noTerms'      => __( 'No match.', 'wpmovielibrary' ),
					/* translators: 1: done, 2: total */
					'progress'     => __( '%1$s of %2$s…', 'wpmovielibrary' ),
					'viewTrash'    => __( 'View the trash', 'wpmovielibrary' ),
					/* translators: %d: seconds */
					'waiting'      => __( 'TMDb asked to slow down, resuming in %d s', 'wpmovielibrary' ),
				],
			],
		] );
	}

	/**
	 * Columns of the list, after the title.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $taxonomies Taxonomies, by key, see `__invoke()`.
	 *
	 * @return array[] `key`, `label`, `type`, `sort` (or null), `default`.
	 */
	private function columns( array $taxonomies ) : array {

		$term = fn( $key, $default = false ) => isset( $taxonomies[ $key ] ) ? [ 'key' => $key, 'label' => $taxonomies[ $key ]['label'], 'type' => 'terms', 'sort' => null, 'default' => $default ] : null;

		return array_values( array_filter( [
			[ 'key' => 'year', 'label' => __( 'Year', 'wpmovielibrary' ), 'type' => 'year', 'sort' => 'year', 'default' => true ],
			$term( 'director', true ),
			$term( 'genre', true ),
			$term( 'actor' ),
			$term( 'collection' ),
			[ 'key' => 'runtime', 'label' => __( 'Runtime', 'wpmovielibrary' ), 'type' => 'runtime', 'sort' => 'runtime', 'default' => true ],
			[ 'key' => 'rating', 'label' => __( 'Rating', 'wpmovielibrary' ), 'type' => 'rating', 'sort' => 'rating', 'default' => true ],
			$term( 'status' ),
			$term( 'media' ),
			$term( 'format' ),
			$term( 'language' ),
			$term( 'subtitles' ),
			[ 'key' => 'tmdb', 'label' => __( 'TMDb', 'wpmovielibrary' ), 'type' => 'tmdb', 'sort' => null, 'default' => true ],
			[ 'key' => 'date', 'label' => __( 'Added', 'wpmovielibrary' ), 'type' => 'date', 'sort' => 'date', 'default' => true ],
		] ) );
	}
}
