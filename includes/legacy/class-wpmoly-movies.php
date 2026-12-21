<?php
/**
 * The 2.1 WPMOLY_Movies class, for themes written for 2.1.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- 2.1's own class name.

use WPMovieLibrary\Legacy\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPMOLY_Movies' ) ) :

	/**
	 * The movie getters of 2.1's `WPMOLY_Movies`, answered by `Legacy\API`.
	 * Loaded only on a site that ran 2.1, with the `display.legacy_api`
	 * setting on.
	 *
	 * @since 3.0.0
	 */
	class WPMOLY_Movies {

		/**
		 * A movie's meta.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param int|null $post_id Movie ID.
		 * @param string   $meta    Key, `data` or `details`.
		 *
		 * @return mixed
		 */
		public static function get_movie_meta( $post_id = null, $meta = null ) {
			return API::get_instance()->meta( $post_id, $meta ?? 'data' );
		}

		/**
		 * A movie.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param int|WP_Post|null $post   Movie.
		 * @param string           $output OBJECT, ARRAY_A or ARRAY_N.
		 * @param string           $filter Sanitation filter.
		 *
		 * @return mixed
		 */
		public static function get_movie( $post = null, $output = OBJECT, $filter = 'raw' ) {
			return get_post( $post, $output, $filter );
		}

		/**
		 * A movie by its title.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param string $movie_title Title.
		 * @param string $output      OBJECT, ARRAY_A or ARRAY_N.
		 *
		 * @return mixed
		 */
		public static function get_movie_by_title( $movie_title, $output = OBJECT ) {
			return API::get_instance()->movie_by_title( $movie_title, $output );
		}

		/**
		 * Movies.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param array|string|null $args 2.1 arguments.
		 *
		 * @return WP_Post[]
		 */
		public static function get_movies( $args = null ) {
			return API::get_instance()->movies( $args );
		}

		/**
		 * Movies by a meta or detail value.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param string $meta  Key.
		 * @param string $value Value.
		 *
		 * @return WP_Post[]
		 */
		public static function get_movies_by_meta( $meta, $value ) {
			return API::get_instance()->movies_by( $meta, $value );
		}
	}

endif;
