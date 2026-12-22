<?php
/**
 * Define the enrichment of movies without TMDb data.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Import;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;
use WP_Query;
use WPMovieLibrary\Admin\Dashboard;
use WPMovieLibrary\Query\Movies;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\TMDb\Images;
use WPMovieLibrary\TMDb\Mapper;
use WPMovieLibrary\TMDb\Movie_Importer;

/**
 * TMDb enrichment of library movies that have a TMDb id but no snapshot:
 * movies migrated from 2.1, mostly.
 *
 * One movie at a time, the editor's Sync: `Movie_Importer` with its first
 * sync rule (what the movie has is kept, only empty fields are filled; kept
 * fields are reported), then the poster and backdrop the movie lacks. Never
 * automatic: started by hand from the dashboard (or `wp wpmoly enrich`).
 * Movies that fail are remembered and skipped until a retry. Import drafts
 * and queued movies are the importer's.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Enrichment {

	/**
	 * State option: failures by post ID.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const OPTION = 'wpmovielibrary_enrichment';

	/**
	 * Statuses of library movies.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const STATUSES = Movies::STATUSES;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Enrichment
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
	 * @return Enrichment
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
	 * Enrichment state, for the dashboard.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array {
	 *     @type string $message   What the movies to enrich lack.
	 *     @type int   $pending    Movies to enrich (failures excluded).
	 *     @type int   $enriched   Movies with a snapshot.
	 *     @type int   $without_id Movies without a TMDb id (cannot be enriched).
	 *     @type array $failed     Failed movies: `id`, `title`, `link`, `message`.
	 * }
	 */
	public function summary() : array {

		$failed = [];
		foreach ( $this->failures() as $post_id => $message ) {
			$failed[] = [
				'id'      => (int) $post_id,
				'title'   => html_entity_decode( get_the_title( (int) $post_id ), ENT_QUOTES, 'UTF-8' ),
				'link'    => (string) get_edit_post_link( (int) $post_id, 'raw' ),
				'message' => (string) $message,
			];
		}

		$pending = $this->count( 'pending' );

		return [
			'message'    => sprintf(
				/* translators: %s: number of movies */
				_n( '%s movie has no TMDb data yet: no cast with characters, no list of posters and backdrops, no original language nor TMDb rating.', '%s movies have no TMDb data yet: no cast with characters, no list of posters and backdrops, no original language nor TMDb rating.', $pending, 'wpmovielibrary' ),
				number_format_i18n( $pending )
			),
			'pending'    => $pending,
			'enriched'   => $this->count( 'enriched' ),
			'without_id' => $this->count( 'without_id' ),
			'failed'     => $failed,
		];
	}

	/**
	 * A page of movies to enrich.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $page     Page, from 1.
	 * @param int $per_page Movies per page.
	 *
	 * @return array { @type array $items (`id`, `title`, `year`, `directors`), @type int $total }
	 */
	public function movies( int $page = 1, int $per_page = 100 ) : array {

		$query = new WP_Query( $this->query_args( 'pending', [
			'paged'          => max( 1, $page ),
			'posts_per_page' => max( 1, min( 500, $per_page ) ),
			'orderby'        => 'title',
			'order'          => 'ASC',
			// Year and directors are read for every movie: one query each, not one per movie.
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		] ) );

		$items = [];
		foreach ( $query->posts as $post ) {
			$directors = get_the_terms( $post, Taxonomies::name( 'director' ) );
			$items[]   = [
				'id'        => (int) $post->ID,
				'title'     => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'year'      => (int) get_post_meta( $post->ID, Post_Meta::key( 'year' ), true ) ?: null,
				'directors' => is_array( $directors ) ? array_map( 'html_entity_decode', wp_list_pluck( $directors, 'name' ) ) : [],
			];
		}

		return [
			'items' => $items,
			'total' => (int) $query->found_posts,
		];
	}

	/**
	 * Next movie to enrich.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int[] $skip Movies to leave out, besides the failed ones.
	 *
	 * @return int Post ID, 0 when none is left.
	 */
	public function next( array $skip = [] ) : int {

		$args = $this->query_args( 'pending' );
		$skip = array_merge( (array) ( $args['post__not_in'] ?? [] ), array_map( 'intval', $skip ) );

		$ids = get_posts( array_merge( $args, [
			'post__not_in'   => $skip, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- failed and skipped movies, a short list.
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		] ) );

		return (int) ( $ids[0] ?? 0 );
	}

	/**
	 * Enrich one movie: TMDb data with the first sync rule, then the
	 * missing poster and backdrop.
	 *
	 * A rate-limit error is returned as is (the movie is not marked failed:
	 * the caller waits and retries); any other error marks it failed.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return array|WP_Error {
	 *     @type int      $id      Post ID.
	 *     @type string   $title   Movie title.
	 *     @type string[] $kept    Labels of the fields kept because they
	 *                             differ from TMDb.
	 *     @type string[] $images  Image types downloaded.
	 *     @type string   $warning Why the missing images could not be
	 *                             downloaded; empty when they were.
	 * } Or an error.
	 */
	public function enrich( int $post_id ) {

		$post = get_post( $post_id );
		if ( ! $post || 'movie' !== $post->post_type || ! in_array( $post->post_status, self::STATUSES, true ) ) {
			return new WP_Error( 'wpmoly_invalid_movie', __( 'Invalid movie.', 'wpmovielibrary' ), [ 'status' => 404 ] );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'wpmoly_cannot_edit', __( 'You cannot edit this movie.', 'wpmovielibrary' ), [ 'status' => 403 ] );
		}

		$tmdb_id = (int) get_post_meta( $post_id, Post_Meta::key( 'tmdb_id' ), true );
		if ( ! $tmdb_id ) {
			return new WP_Error( 'wpmoly_not_matched', __( 'This movie has no TMDb id.', 'wpmovielibrary' ), [ 'status' => 400 ] );
		}

		$this->suspend();

		$result  = Movie_Importer::get_instance()->import( $post_id, $tmdb_id );
		$images  = [];
		$warning = '';
		if ( ! is_wp_error( $result ) ) {
			// The movie is enriched once its data is written: an image that
			// cannot be downloaded is a warning, the poster or backdrop can
			// be picked in the editor later.
			$images = $this->download_missing_images( $post_id );
			if ( is_wp_error( $images ) ) {
				$warning = sprintf(
					/* translators: 1: movie title, 2: error message */
					__( '%1$s: the images could not be downloaded (%2$s).', 'wpmovielibrary' ),
					html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
					$images->get_error_message()
				);
				$images  = [];
			}
		}

		$this->resume();

		if ( is_wp_error( $result ) ) {
			// TMDb or the relay out of reach says nothing of the movie: it
			// is not failed, the driver stops.
			if ( $this->unavailable( $result ) ) {
				return new WP_Error(
					'wpmoly_tmdb_unavailable',
					/* translators: %s: error message */
					sprintf( __( 'TMDb cannot be reached for now (%s). Try again later.', 'wpmovielibrary' ), $result->get_error_message() ),
					[ 'status' => 503 ]
				);
			}
			if ( 'wpmoly_tmdb_rate_limited' !== $result->get_error_code() ) {
				$this->fail( $post_id, $result->get_error_message() );
			}
			return $result;
		}

		$this->forget( $post_id );

		return [
			'id'     => $post_id,
			'title'  => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
			'kept'   => $this->labels( (array) ( $result['kept'] ?? [] ) ),
			'images'  => $images,
			'warning' => $warning,
		];
	}

	/**
	 * Whether an error is TMDb's or the relay's, not the movie's: network,
	 * refused key or relay, server error.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param WP_Error $error Import error.
	 *
	 * @return bool
	 */
	private function unavailable( WP_Error $error ) : bool {

		$code = $error->get_error_code();
		if ( in_array( $code, [ 'wpmoly_tmdb_http_error', 'wpmoly_tmdb_relay_refused', 'wpmoly_tmdb_unauthorized' ], true ) ) {
			return true;
		}

		$data = (array) $error->get_error_data();

		return 'wpmoly_tmdb_error' === $code && (int) ( $data['tmdb_status'] ?? 0 ) >= 500;
	}

	/**
	 * Labels of kept fields, as the movie editor words them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string[] $keys Field keys (`Movie_Importer::import()` `kept`).
	 *
	 * @return string[]
	 */
	private function labels( array $keys ) : array {

		$labels = [
			'post_title'         => __( 'post title', 'wpmovielibrary' ),
			'title'              => __( 'title', 'wpmovielibrary' ),
			'original_title'     => __( 'original title', 'wpmovielibrary' ),
			'tagline'            => __( 'tagline', 'wpmovielibrary' ),
			'overview'           => __( 'overview', 'wpmovielibrary' ),
			'release_date'       => __( 'release date', 'wpmovielibrary' ),
			'local_release_date' => __( 'local release date', 'wpmovielibrary' ),
			'year'               => __( 'year', 'wpmovielibrary' ),
			'runtime'            => __( 'runtime', 'wpmovielibrary' ),
			'certification'      => __( 'certification', 'wpmovielibrary' ),
			'original_language'  => __( 'original language', 'wpmovielibrary' ),
			'budget'             => __( 'budget', 'wpmovielibrary' ),
			'revenue'            => __( 'revenue', 'wpmovielibrary' ),
			'homepage'           => __( 'homepage', 'wpmovielibrary' ),
			'imdb_id'            => __( 'IMDb id', 'wpmovielibrary' ),
			'genre'              => __( 'genres', 'wpmovielibrary' ),
			'actor'              => __( 'actors', 'wpmovielibrary' ),
			'director'           => __( 'directors', 'wpmovielibrary' ),
			'production_company' => __( 'production companies', 'wpmovielibrary' ),
			'production_country' => __( 'production countries', 'wpmovielibrary' ),
			'spoken_language'    => __( 'spoken languages', 'wpmovielibrary' ),
			'keyword'            => __( 'keywords', 'wpmovielibrary' ),
		];

		return array_values( array_map( fn( $key ) => $labels[ $key ] ?? (string) $key, $keys ) );
	}

	/**
	 * Forget the failures, so that those movies are tried again.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function retry() {

		delete_option( self::OPTION );
	}

	/**
	 * Download the poster and backdrop a movie lacks, from its snapshot.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return string[]|WP_Error Types downloaded, or an error.
	 */
	private function download_missing_images( int $post_id ) {

		if ( ! current_user_can( 'upload_files' ) ) {
			return [];
		}

		$snapshot = Movie_Importer::get_instance()->snapshot( $post_id );
		$paths    = $snapshot ? Mapper::get_instance()->movie( $snapshot )['images'] : [];
		$current  = [
			'poster'   => (int) get_post_thumbnail_id( $post_id ),
			'backdrop' => (int) get_post_meta( $post_id, Post_Meta::key( 'backdrop_id' ), true ),
		];

		$downloaded = [];
		foreach ( $current as $type => $attachment_id ) {
			if ( ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) || '' === (string) ( $paths[ $type ] ?? '' ) ) {
				continue;
			}
			$result = Images::get_instance()->download( $post_id, $type, $paths[ $type ] );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$downloaded[] = $type;
		}

		return $downloaded;
	}

	/**
	 * Count movies in a group.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $group `pending`, `enriched` or `without_id`.
	 *
	 * @return int
	 */
	private function count( string $group ) : int {

		$query = new WP_Query( $this->query_args( $group, [
			'posts_per_page' => 1,
			'fields'         => 'ids',
		] ) );

		return (int) $query->found_posts;
	}

	/**
	 * Query arguments for a group of movies.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $group `pending` (TMDb id, no snapshot, not failed),
	 *                      `enriched` (snapshot) or `without_id`.
	 * @param array  $args  Extra arguments.
	 *
	 * @return array
	 */
	private function query_args( string $group, array $args = [] ) : array {

		$tmdb_id  = Post_Meta::key( 'tmdb_id' );
		$snapshot = Post_Meta::key( 'snapshot' );

		$meta_query = [
			'enriched'   => [
				[ 'key' => $snapshot, 'compare' => 'EXISTS' ],
			],
			'without_id' => [
				'relation' => 'OR',
				[ 'key' => $tmdb_id, 'compare' => 'NOT EXISTS' ],
				[ 'key' => $tmdb_id, 'value' => [ '', '0' ], 'compare' => 'IN' ],
			],
			'pending'    => [
				[ 'key' => $tmdb_id, 'value' => 0, 'compare' => '>', 'type' => 'UNSIGNED' ],
				[ 'key' => $snapshot, 'compare' => 'NOT EXISTS' ],
			],
		];

		$base = [
			'post_type'              => 'movie',
			'post_status'            => self::STATUSES,
			'meta_query'             => $meta_query[ $group ], // phpcs:ignore WordPress.DB.SlowDBQuery
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		];

		if ( 'pending' === $group && $this->failures() ) {
			$base['post__not_in'] = array_map( 'intval', array_keys( $this->failures() ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- failed movies, a short list.
		}

		return array_merge( $base, $args );
	}

	/**
	 * Failures by post ID.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return array
	 */
	private function failures() : array {

		$state  = get_option( self::OPTION, [] );
		$failed = is_array( $state['failed'] ?? null ) ? $state['failed'] : [];

		// Movies deleted or trashed since are no failures any more.
		return array_filter(
			$failed,
			fn( $post_id ) => 'movie' === get_post_type( (int) $post_id ) && in_array( get_post_status( (int) $post_id ), self::STATUSES, true ),
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Remember a failure.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $message Error message.
	 */
	private function fail( int $post_id, string $message ) {

		$failed             = $this->failures();
		$failed[ $post_id ] = $message;
		update_option( self::OPTION, [ 'failed' => $failed ], false );
	}

	/**
	 * Forget a failure.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Movie post ID.
	 */
	private function forget( int $post_id ) {

		$failed = $this->failures();
		if ( isset( $failed[ $post_id ] ) ) {
			unset( $failed[ $post_id ] );
			update_option( self::OPTION, [ 'failed' => $failed ], false );
		}
	}

	/**
	 * Suspend the dashboard statistics invalidation.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function suspend() {

		if ( class_exists( Dashboard::class ) ) {
			Dashboard::suspend_cache_invalidation( true );
		}
	}

	/**
	 * Resume the dashboard statistics invalidation and flush the cache once.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function resume() {

		if ( class_exists( Dashboard::class ) ) {
			Dashboard::suspend_cache_invalidation( false );
			Dashboard::flush_stats_cache();
		}
	}
}
