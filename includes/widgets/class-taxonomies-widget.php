<?php
/**
 * Define the taxonomies widget.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Registrars\Taxonomies;

/**
 * 2.1's taxonomies widget: the collections, genres, actors (or, since
 * 3.0, directors) of the library.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Taxonomies_Widget extends Widget {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __construct() {

		parent::__construct(
			'wpmovielibrary-taxonomies-widget',
			__( 'Movie Taxonomies', 'wpmovielibrary' ),
			[
				'classname'   => 'wpmovielibrary-taxonomies-widget',
				'description' => __( 'The collections, genres, actors or directors of your movies.', 'wpmovielibrary' ),
			]
		);
	}

	/**
	 * Fields.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @return array
	 */
	protected function fields() : array {

		return [
			'title'       => [ 'type' => 'text', 'label' => __( 'Title', 'wpmovielibrary' ), 'default' => __( 'Movie Taxonomies', 'wpmovielibrary' ) ],
			'description' => [ 'type' => 'text', 'label' => __( 'Description', 'wpmovielibrary' ), 'default' => '' ],
			'taxonomy'    => [
				'type'    => 'select',
				'label'   => __( 'Taxonomy', 'wpmovielibrary' ),
				'default' => 'genre',
				'choices' => [
					'collection' => __( 'Collections', 'wpmovielibrary' ),
					'genre'      => __( 'Genres', 'wpmovielibrary' ),
					'actor'      => __( 'Actors', 'wpmovielibrary' ),
					'director'   => __( 'Directors', 'wpmovielibrary' ),
				],
			],
			'list'        => [ 'type' => 'checkbox', 'label' => __( 'Show as dropdown', 'wpmovielibrary' ), 'default' => 0 ],
			'count'       => [ 'type' => 'checkbox', 'label' => __( 'Show number of movies', 'wpmovielibrary' ), 'default' => 0 ],
			'orderby'     => [ 'type' => 'select', 'label' => __( 'Sort by', 'wpmovielibrary' ), 'default' => 'count', 'choices' => [ 'count' => __( 'Number of movies', 'wpmovielibrary' ), 'name' => __( 'Name', 'wpmovielibrary' ) ] ],
			'order'       => [ 'type' => 'select', 'label' => __( 'Order', 'wpmovielibrary' ), 'default' => 'DESC', 'choices' => [ 'DESC' => __( 'Descending', 'wpmovielibrary' ), 'ASC' => __( 'Ascending', 'wpmovielibrary' ) ] ],
			'limit'       => [ 'type' => 'number', 'label' => __( 'Number of items (0 for all)', 'wpmovielibrary' ), 'default' => '50' ],
		];
	}

	/**
	 * The 2.1 classes of this widget.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	protected function legacy_style( array $instance ) : string {

		return 'wpmoly taxonomies ' . sanitize_html_class( (string) $instance['taxonomy'] );
	}

	/**
	 * Widget body.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	protected function content( array $instance ) : string {

		$key = (string) $instance['taxonomy'];
		if ( ! in_array( $key, [ 'collection', 'genre', 'actor', 'director' ], true ) ) {
			return '';
		}

		$args = [
			'taxonomy'   => Taxonomies::name( $key ),
			'orderby'    => 'name' === $instance['orderby'] ? 'name' : 'count',
			'order'      => 'ASC' === $instance['order'] ? 'ASC' : 'DESC',
			'hide_empty' => true,
		];
		if ( 0 < (int) $instance['limit'] ) {
			$args['number'] = (int) $instance['limit'];
		}

		$items = [];
		$terms = get_terms( $args );
		foreach ( is_array( $terms ) ? $terms : [] as $term ) {
			$link    = get_term_link( $term );
			$items[] = [
				'label' => esc_html( $term->name ),
				'url'   => is_wp_error( $link ) ? '' : $link,
				'count' => empty( $instance['count'] ) ? null : (int) $term->count,
			];
		}

		$prompts = [
			'collection' => __( 'Select a collection', 'wpmovielibrary' ),
			'genre'      => __( 'Select a genre', 'wpmovielibrary' ),
			'actor'      => __( 'Select an actor', 'wpmovielibrary' ),
			'director'   => __( 'Select a director', 'wpmovielibrary' ),
		];

		return $this->links( $items, ! empty( $instance['list'] ), $prompts[ $key ] );
	}
}
