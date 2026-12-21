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
use WP_Post;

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
	 * TMDb image base URL; the size is appended (`original`, `w780`…).
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const IMAGE_URL = 'https://image.tmdb.org/t/p/';

	/**
	 * TMDb image sizes accepted by the `wpmovielibrary/import/image_size`
	 * filter.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const SIZES = [ 'original', 'w300', 'w342', 'w500', 'w780', 'w1280' ];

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
	 * Seconds a download waits for another request downloading the same
	 * image.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const LOCK_WAIT = 30;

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
	private function init() {

		add_action( 'before_delete_post', [ $this, 'delete_movie_images' ], 10, 2 );
	}

	/**
	 * Delete a movie's images with the movie, when asked for. By default
	 * they stay in the media library, as WordPress keeps the attachments of
	 * a deleted post.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int          $post_id Post ID.
	 * @param WP_Post|null $post    Post.
	 */
	public function delete_movie_images( $post_id, $post = null ) {

		if ( 'movie' !== get_post_type( $post_id ) ) {
			return;
		}

		/**
		 * Filters whether a deleted movie's images are deleted too.
		 *
		 * An auto-draft (a new movie left without being saved, deleted by
		 * WordPress after a week) and an import draft or queued movie
		 * deleted from the importer lose them by default: nothing else
		 * uses images downloaded for them.
		 *
		 * @since 3.0.0
		 *
		 * @param bool $delete   Delete the images. Default false, true for
		 *                       an auto-draft, import draft or queued movie.
		 * @param int  $movie_id Movie post ID.
		 */
		if ( ! apply_filters( 'wpmovielibrary/movie/delete_images', in_array( get_post_status( $post_id ), [ 'auto-draft', 'import-draft', 'import-queued' ], true ), (int) $post_id ) ) {
			return;
		}

		$ids = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => (int) $post_id,
			'meta_key'       => self::TYPE_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- images of one movie
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		] );

		foreach ( $ids as $id ) {
			wp_delete_attachment( (int) $id, true );
		}
	}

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
	 * @param bool|null $featured Whether to make the image the movie's poster
	 *                            (featured image) or backdrop (`backdrop_id`).
	 *                            Null: only when the movie has none yet.
	 *
	 * @return array|WP_Error {
	 *     @type int    $attachment_id Attachment ID.
	 *     @type string $url           Attachment URL.
	 *     @type bool   $existing      Whether the image was already downloaded.
	 *     @type bool   $featured      Whether the image is the movie's poster
	 *                                 or backdrop.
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
			// Another request downloading the same image (the editor's
			// automatic download and a pick, two tabs): wait for its
			// attachment instead of creating a second one.
			$waited = 0;
			while ( ! $this->lock( $post_id, $path ) ) {
				if ( $waited >= self::LOCK_WAIT ) {
					return new WP_Error( 'wpmoly_image_busy', __( 'This image is being downloaded already. Try again in a moment.', 'wpmovielibrary' ), [ 'status' => 409 ] );
				}
				sleep( 1 );
				++$waited;
				$attachment_id = $this->find( $post_id, $path );
				if ( $attachment_id ) {
					$existing = true;
					break;
				}
			}
		}

		if ( ! $existing ) {
			try {
				$attachment_id = $this->find( $post_id, $path );
				$existing      = 0 < $attachment_id;
				if ( ! $existing ) {
					$attachment_id = $this->sideload( $post_id, $type, $path );
				}
			} finally {
				$this->unlock( $post_id, $path );
			}
			if ( is_wp_error( $attachment_id ) ) {
				return $attachment_id;
			}
		}

		$backdrop_key = Post_Meta::key( 'backdrop_id' );
		$current      = 'poster' === $type
			? (int) get_post_thumbnail_id( $post_id )
			: (int) get_post_meta( $post_id, $backdrop_key, true );

		if ( null === $featured ) {
			$featured = ! $current || ! wp_attachment_is_image( $current );
		}

		if ( $featured && 'poster' === $type ) {
			set_post_thumbnail( $post_id, $attachment_id );
			$current = $attachment_id;
		} elseif ( $featured ) {
			update_post_meta( $post_id, $backdrop_key, $attachment_id );
			$current = $attachment_id;
		}

		return [
			'attachment_id' => $attachment_id,
			'url'           => (string) wp_get_attachment_url( $attachment_id ),
			'existing'      => $existing,
			'featured'      => $current === $attachment_id,
		];
	}

	/**
	 * Take the download lock of an image of a movie.
	 *
	 * `INSERT IGNORE` of an option row, as the migration batch lock: one
	 * request only gets it. A lock older than two minutes is stale (a
	 * request that died while downloading).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $path    TMDb image path.
	 *
	 * @return bool
	 */
	private function lock( int $post_id, string $path ) : bool {

		global $wpdb;

		$name = $this->lock_name( $post_id, $path );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- atomic lock, never cached; $insert is prepared above.
		$insert = $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )", $name, (string) time() );
		if ( $wpdb->query( $insert ) ) {
			return true;
		}

		$held = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) );
		if ( '' !== $held && time() - (int) $held > 2 * MINUTE_IN_SECONDS ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $name, $held ) );
			return (bool) $wpdb->query( $insert );
		}
		// phpcs:enable

		return false;
	}

	/**
	 * Release the download lock of an image of a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $path    TMDb image path.
	 */
	private function unlock( int $post_id, string $path ) {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic lock, never cached.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", $this->lock_name( $post_id, $path ) ) );
	}

	/**
	 * Option name of the download lock of an image of a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $path    TMDb image path.
	 *
	 * @return string
	 */
	private function lock_name( int $post_id, string $path ) : string {

		return 'wpmovielibrary_image_lock_' . md5( $post_id . $path );
	}

	/**
	 * The TMDb images already downloaded for a movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return array Attachments by TMDb path, each `id`, `type` and `url`
	 *               (medium size).
	 */
	public function attachments( int $post_id ) : array {

		$ids = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_parent'    => $post_id,
			'meta_key'       => self::PATH_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one movie's attachments (post_parent).
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		] );

		$images = [];
		foreach ( $ids as $id ) {
			$path = (string) get_post_meta( $id, self::PATH_META_KEY, true );
			if ( '' === $path ) {
				continue;
			}
			$images[ $path ] = [
				'id'   => (int) $id,
				'type' => (string) get_post_meta( $id, self::TYPE_META_KEY, true ),
				'url'  => (string) wp_get_attachment_image_url( $id, 'medium' ),
			];
		}

		return $images;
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
			'meta_key'       => self::PATH_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one movie's attachments (post_parent).
			'meta_value'     => $path, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one movie's attachments (post_parent).
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			// Asked again while another request downloads the image: never a cached answer.
			'cache_results'  => false,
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

		// Media functions live in admin includes, which REST requests don't
		// load.
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		/**
		 * Filter the TMDb size of downloaded images.
		 *
		 * Images are downloaded in their original size: they can be resized
		 * in bulk afterwards, never upscaled.
		 *
		 * @since 3.0.0
		 *
		 * @param string $size TMDb size: `original`, `w300`, `w342`, `w500`, `w780` or `w1280`. Default `original`.
		 * @param string $type Image type, `poster` or `backdrop`.
		 */
		$size = (string) apply_filters( 'wpmovielibrary/import/image_size', 'original', $type );
		if ( ! in_array( $size, self::SIZES, true ) ) {
			$size = 'original';
		}

		$file = download_url( self::IMAGE_URL . $size . $path );
		if ( is_wp_error( $file ) ) {
			return new WP_Error( 'wpmoly_image_download_failed', $file->get_error_message(), [ 'status' => 502 ] );
		}

		$title = get_post_meta( $post_id, Post_Meta::key( 'title' ), true ) ?: get_the_title( $post_id );
		$year  = (int) get_post_meta( $post_id, Post_Meta::key( 'year' ), true );
		$label = $year ? sprintf( '%s (%d)', $title, $year ) : $title;

		/**
		 * Filter the attributes of a downloaded image.
		 *
		 * @since 3.0.0
		 *
		 * @param array  $attributes {
		 *     @type string $title       Attachment title. Default "{title} ({year}) — poster" or "— backdrop".
		 *     @type string $description Attachment description. Default empty.
		 *     @type string $alt         Alternative text. Default the title.
		 * }
		 * @param int    $post_id Movie post ID.
		 * @param string $type    Image type, `poster` or `backdrop`.
		 */
		$attributes = (array) apply_filters( 'wpmovielibrary/import/image_attributes', [
			'title'       => 'poster' === $type
				/* translators: %s: movie title, with its year when known */
				? sprintf( __( '%s — poster', 'wpmovielibrary' ), $label )
				/* translators: %s: movie title, with its year when known */
				: sprintf( __( '%s — backdrop', 'wpmovielibrary' ), $label ),
			'description' => '',
			'alt'         => '',
		], $post_id, $type );

		$title = (string) ( $attributes['title'] ?? '' );
		$alt   = (string) ( $attributes['alt'] ?? '' ) ?: $title;

		$attachment_id = media_handle_sideload( [
			'name'     => wp_basename( $path ),
			'tmp_name' => $file,
		], $post_id, null, wp_slash( [
			'post_title'   => $title,
			'post_content' => (string) ( $attributes['description'] ?? '' ),
		] ) );

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $file );
			return new WP_Error( 'wpmoly_image_download_failed', $attachment_id->get_error_message(), [ 'status' => 502 ] );
		}

		update_post_meta( $attachment_id, self::PATH_META_KEY, $path );
		update_post_meta( $attachment_id, self::TYPE_META_KEY, $type );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $alt ) );

		return (int) $attachment_id;
	}
}
