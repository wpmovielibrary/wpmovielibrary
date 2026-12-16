<?php
/**
 * Define the TMDb movie importer class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\TMDb;

use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;

use WP_Error;

/**
 * Import TMDb data into a movie post: meta and terms.
 *
 * Shared by the movie editor block and the bulk importer through the
 * `wpmovielibrary/v1/movies/{id}/import` REST route. Images are handled
 * separately by `Images`, so that metadata imports stay fast.
 *
 * An import is a sync: every TMDb-sourced meta and taxonomy is overwritten,
 * including terms added manually to those taxonomies.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movie_Importer {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Movie_Importer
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
	 * @return Movie_Importer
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
	 * Fetch a movie from TMDb and write it to a movie post.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int  $post_id      Movie post ID.
	 * @param int  $tmdb_id      TMDb movie ID.
	 * @param bool $update_title Whether to replace the post title with the
	 *                           TMDb title. The block editor manages the title
	 *                           itself; the bulk importer needs this.
	 *
	 * @return array|WP_Error The normalized data that was written (`meta` and
	 *                        `terms`), or an error.
	 */
	public function import( int $post_id, int $tmdb_id, bool $update_title = false ) {

		$post = get_post( $post_id );
		if ( ! $post || 'movie' !== $post->post_type ) {
			return new WP_Error( 'wpmoly_invalid_movie', __( 'Invalid movie.', 'wpmovielibrary' ), [ 'status' => 404 ] );
		}

		$response = Client::get_instance()->get_movie( $tmdb_id );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = Mapper::get_instance()->movie( $response );

		$keys = Post_Meta::keys( 'movie' );
		foreach ( $data['meta'] as $key => $value ) {
			if ( ! in_array( $key, $keys, true ) ) {
				continue;
			}
			// update_post_meta() unslashes its value; slash it first so
			// backslashes in TMDb strings survive.
			update_post_meta( $post_id, Post_Meta::key( $key ), wp_slash( $value ) );
		}

		foreach ( $data['terms'] as $taxonomy => $names ) {
			$result = wp_set_object_terms( $post_id, $names, Taxonomies::name( $taxonomy ) );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		if ( $update_title && '' !== $data['meta']['title'] ) {
			wp_update_post( wp_slash( [
				'ID'         => $post_id,
				'post_title' => $data['meta']['title'],
			] ) );
		}

		return $data;
	}
}
