<?php
/**
 * Define the movie grid class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Query\Movies;
use WPMovieLibrary\Registrars\Taxonomies;

/**
 * The movie grid block (`wpmovielibrary/movies`): published movies chosen
 * by terms, years and rating, as a poster grid or as the site's movie
 * cards, on one or several pages.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movie_Grid {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Movie_Grid
	 */
	private static $_instance = null;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function __construct() {}

	/**
	 * Get the instance of this class, instantiating it if it doesn't exist
	 * yet.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @return Movie_Grid
	 */
	public static function get_instance() {

		if ( ! is_object( self::$_instance ) ) {
			self::$_instance = new self;
			self::$_instance->init();
		}

		return self::$_instance;
	}

	/**
	 * Initialize.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function init() {}

	/**
	 * Render the block.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $attributes Block attributes (`blocks/movies/block.json`).
	 *
	 * @return string
	 */
	public function render( array $attributes ) : string {

		$shortcodes = Shortcodes::get_instance();
		$paginate   = ! empty( $attributes['pagination'] );
		$cards      = 'cards' === ( $attributes['display'] ?? '' );

		[ $var, $page ] = $paginate ? $shortcodes->page_var( 'grid:' . wp_json_encode( $attributes ) ) : [ '', 1 ];

		/**
		 * Filters the query of a movie grid block.
		 *
		 * @since 3.0.0
		 *
		 * @param array $args       `Query\Movies` arguments. Only published
		 *                          movies are listed, whatever they say.
		 * @param array $attributes Block attributes.
		 */
		$args  = (array) apply_filters( 'wpmovielibrary/grid/query', $this->query_args( $attributes, $page ), $attributes );
		$query = Movies::get_instance()->published( $args );

		if ( ! $query->have_posts() ) {
			$output = '<p class="wpmovielibrary-empty">' . esc_html__( 'No movies found.', 'wpmovielibrary' ) . '</p>';
		} elseif ( $cards ) {
			update_post_thumbnail_cache( $query );
			$output = '';
			foreach ( $query->posts as $post ) {
				$output .= Card::get_instance()->render( $post->ID, [ 'linked' => true ] );
			}
		} else {
			$columns = max( 1, min( 8, (int) ( $attributes['columns'] ?? 5 ) ) );
			$output  = $shortcodes->movie_list( $query, [
				'class'       => 'is-grid has-' . $columns . '-columns',
				'poster'      => 3 < $columns ? 'medium' : 'large',
				'placeholder' => true,
				'title'       => ! empty( $attributes['showTitle'] ),
				'meta'        => array_keys( array_filter( [
					'year'   => ! empty( $attributes['showYear'] ),
					'genres' => ! empty( $attributes['showGenres'] ),
				] ) ),
				'details'     => ! empty( $attributes['showRating'] ) ? [ 'rating' ] : [],
			] );
		}

		if ( $paginate ) {
			$output .= $shortcodes->page_links( $var, $page, (int) $query->max_num_pages );
		}

		// The editor's preview gets the HTML alone: a composition's layout
		// styles, which a page prints itself, go with it.
		if ( $cards && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$styles  = wp_style_engine_get_stylesheet_from_context( 'block-supports' );
			$output .= '' === $styles ? '' : '<style>' . wp_strip_all_tags( $styles ) . '</style>';
		}

		return '<div ' . get_block_wrapper_attributes( [ 'class' => $cards ? 'is-cards' : 'is-posters' ] ) . '>' . $output . '</div>';
	}

	/**
	 * The query arguments of a block's attributes.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $attributes Block attributes.
	 * @param int   $page       Page.
	 *
	 * @return array `Query\Movies` arguments.
	 */
	private function query_args( array $attributes, int $page ) : array {

		$args = [
			'orderby'  => (string) ( $attributes['orderby'] ?? 'date' ),
			'order'    => (string) ( $attributes['order'] ?? 'desc' ),
			'per_page' => (int) ( $attributes['number'] ?? 10 ),
			'page'     => $page,
			'year'     => [ $attributes['yearFrom'] ?? null, $attributes['yearTo'] ?? null ],
			'rating'   => [ ( $attributes['rating'] ?? 0 ) ?: null, null ],
		];

		$terms = (array) ( $attributes['terms'] ?? [] );
		foreach ( Taxonomies::keys() as $key ) {
			if ( ! empty( $terms[ $key ] ) ) {
				$args[ $key ] = array_map( 'absint', (array) $terms[ $key ] );
			}
		}

		return $args;
	}
}
