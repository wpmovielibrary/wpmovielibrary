<?php
/**
 * The 2.1 WPMOLY_Utils class, for themes written for 2.1.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- 2.1's own class name.

use WPMovieLibrary\Legacy\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPMOLY_Utils' ) ) :

	/**
	 * The display helpers of 2.1's `WPMOLY_Utils` themes called, answered
	 * by `Legacy\API`. Loaded only on a site that ran 2.1, with the
	 * `display.legacy_api` setting on.
	 *
	 * @since 3.0.0
	 */
	class WPMOLY_Utils {

		/**
		 * Rating stars.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param mixed $rating        Rating, 0–5.
		 * @param mixed $post_id       Unused.
		 * @param mixed $base          Unused (the site's scale applies).
		 * @param bool  $include_empty Stars for a movie without rating.
		 *
		 * @return string
		 */
		public static function get_movie_rating_stars( $rating, $post_id = null, $base = null, $include_empty = false ) {
			return API::get_instance()->stars( $rating, $post_id, $base, $include_empty );
		}

		/**
		 * A meta value linked to its filtered archive.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param array $args `key`, `value`, `text`, `title`.
		 *
		 * @return string
		 */
		public static function add_meta_link( $args ) {
			return API::get_instance()->meta_link( $args );
		}

		/**
		 * Names linked to their terms.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param string $data     Comma string of names.
		 * @param string $taxonomy 2.1 taxonomy: `collection`, `genre` or `actor`.
		 *
		 * @return string
		 */
		public static function format_movie_terms_list( $data, $taxonomy ) {
			$keys = [ 'collection' => 'director', 'genre' => 'genres', 'actor' => 'cast' ];
			return API::get_instance()->format( $keys[ $taxonomy ] ?? 'field', $data );
		}
	}

endif;
