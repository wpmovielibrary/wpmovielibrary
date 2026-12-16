<?php
/**
 * Define the TMDb images class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\TMDb;

use WPMovieLibrary\Registrars\Post_Meta;

use WP_Error;

/**
 * Download TMDb posters and backdrops into the media library.
 *
 * Images are attached to their movie and tagged with their TMDb path and type,
 * so downloading the same image twice for the same movie returns the existing
 * attachment instead of duplicating it.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Images {

	/**
	 * TMDb image base URL, for original-size images.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const IMAGE_URL = 'https://image.tmdb.org/t/p/original';

	/**
	 * Supported image types.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const TYPES = [ 'poster', 'backdrop' ];

	/**
	 * Attachment meta key holding the TMDb image path.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const PATH_META_KEY = '_wpmovielibrary_image_tmdb_path';

	/**
	 * Attachment meta key holding the image type.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const TYPE_META_KEY = '_wpmovielibrary_image_type';

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Images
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
	 * @return Images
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
	 * Whether a string is a valid TMDb image path, e.g. `/abc123.jpg`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $path Image path.
	 *
	 * @return bool
	 */
	public function is_valid_path( string $path ) : bool {

		return 1 === preg_match( '#^/[A-Za-z0-9_-]+\.(jpe?g|png|webp)$#', $path );
	}

	/**
	 * Download a TMDb image and attach it to a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int       $post_id  Movie post ID.
	 * @param string    $type     Image type, `poster` or `backdrop`.
	 * @param string    $path     TMDb image path.
	 * @param bool|null $featured Whether to set the image as the movie's
	 *                            featured image. Null: only for a poster, and
	 *                            only when the movie has none yet.
	 *
	 * @return array|WP_Error {
	 *     @type int    $attachment_id Attachment ID.
	 *     @type string $url           Attachment URL.
	 *     @type bool   $existing      Whether the image was already downloaded.
	 *     @type bool   $featured      Whether the image is the featured image.
	 * } or an error.
	 */
	public function download( int $post_id, string $type, string $path, ?bool $featured = null ) {

		$post = get_post( $post_id );
		if ( ! $post || 'movie' !== $post->post_type ) {
			return new WP_Error( 'wpmoly_invalid_movie', __( 'Invalid movie.', 'wpmovielibrary' ), [ 'status' => 404 ] );
		}

		if ( ! in_array( $type, self::TYPES, true ) ) {
			return new WP_Error( 'wpmoly_invalid_image_type', __( 'Invalid image type.', 'wpmovielibrary' ), [ 'status' => 400 ] );
		}

		if ( ! $this->is_valid_path( $path ) ) {
			return new WP_Error( 'wpmoly_invalid_image_path', __( 'Invalid TMDb image path.', 'wpmovielibrary' ), [ 'status' => 400 ] );
		}

		$attachment_id = $this->find( $post_id, $path );
		$existing      = 0 < $attachment_id;

		if ( ! $existing ) {
			$attachment_id = $this->sideload( $post_id, $type, $path );
			if ( is_wp_error( $attachment_id ) ) {
				return $attachment_id;
			}
		}

		if ( null === $featured ) {
			$featured = 'poster' === $type && ! has_post_thumbnail( $post_id );
		}

		if ( $featured ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}

		return [
			'attachment_id' => $attachment_id,
			'url'           => (string) wp_get_attachment_url( $attachment_id ),
			'existing'      => $existing,
			'featured'      => (int) get_post_thumbnail_id( $post_id ) === $attachment_id,
		];
	}

	/**
	 * Find an image already downloaded for a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $path    TMDb image path.
	 *
	 * @return int Attachment ID, or 0 if none.
	 */
	private function find( int $post_id, string $path ) : int {

		$attachments = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => $post_id,
			'meta_key'       => self::PATH_META_KEY,
			'meta_value'     => $path,
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		] );

		return (int) ( $attachments[0] ?? 0 );
	}

	/**
	 * Download an image into the media library.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $type    Image type.
	 * @param string $path    TMDb image path.
	 *
	 * @return int|WP_Error Attachment ID, or an error.
	 */
	private function sideload( int $post_id, string $type, string $path ) {

		// media_sideload_image() lives in admin includes, which REST requests
		// don't load.
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$title = get_post_meta( $post_id, Post_Meta::key( 'title' ), true ) ?: get_the_title( $post_id );
		$description = 'poster' === $type
			/* translators: %s: movie title */
			? sprintf( __( '%s poster', 'wpmovielibrary' ), $title )
			/* translators: %s: movie title */
			: sprintf( __( '%s backdrop', 'wpmovielibrary' ), $title );

		$attachment_id = media_sideload_image( self::IMAGE_URL . $path, $post_id, $description, 'id' );
		if ( is_wp_error( $attachment_id ) ) {
			return new WP_Error( 'wpmoly_image_download_failed', $attachment_id->get_error_message(), [ 'status' => 502 ] );
		}

		update_post_meta( $attachment_id, self::PATH_META_KEY, $path );
		update_post_meta( $attachment_id, self::TYPE_META_KEY, $type );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $description ) );

		return (int) $attachment_id;
	}
}
