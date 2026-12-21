<?php
/**
 * Define the import manager.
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
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\TMDb\Images;
use WPMovieLibrary\TMDb\Mapper;
use WPMovieLibrary\TMDb\Movie_Importer;

/**
 * Bulk import: import drafts and the import queue.
 *
 * A pasted title becomes an import draft (`import-draft` status). Matching a
 * draft with a TMDb movie imports its data right away (snapshot, meta,
 * terms: the editor's import), so the draft shows what will be published.
 * Queued drafts (`import-queued`, ordered by `menu_order`) are completed one
 * step at a time by the importer page: data when missing (queued 2.1 movies
 * have a TMDb id but no snapshot), poster, backdrop, then publication.
 *
 * Every write suspends the dashboard statistics invalidation and flushes the
 * cache once, instead of once per term and meta write.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Manager {

	/**
	 * Status of import drafts.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const DRAFT = 'import-draft';

	/**
	 * Status of queued movies.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const QUEUED = 'import-queued';

	/**
	 * Most drafts created by one request.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const MAX_DRAFTS = 100;

	/**
	 * Queue steps, in order.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const STEPS = [ 'data', 'poster', 'backdrop', 'publish' ];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Manager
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
	 * @return Manager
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
	 * Movie counts for the importer: published, drafts, queued.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array
	 */
	public function counts() : array {

		$counts = wp_count_posts( 'movie' );

		return [
			'imported' => (int) ( $counts->publish ?? 0 ),
			'drafts'   => (int) ( $counts->{self::DRAFT} ?? 0 ),
			'queued'   => (int) ( $counts->{self::QUEUED} ?? 0 ),
		];
	}

	/**
	 * A page of import drafts or queued movies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $status   `import-draft` or `import-queued`.
	 * @param array  $args {
	 *     @type int    $page     Page, from 1.
	 *     @type int    $per_page Items per page.
	 *     @type string $search   Title search (drafts).
	 *     @type int[]  $exclude  Movies to leave out (the queue runner skips
	 *                            the ones that failed).
	 *     @type string $orderby  `date` or `title` (drafts; the queue is
	 *                            always in queue order).
	 *     @type string $order    `asc` or `desc`.
	 * }
	 *
	 * @return array { @type array $items, @type int $total, @type int $pages }
	 */
	public function items( string $status, array $args = [] ) : array {

		$query_args = [
			'post_type'      => 'movie',
			'post_status'    => $status,
			'posts_per_page' => max( 1, min( 100, (int) ( $args['per_page'] ?? 20 ) ) ),
			'paged'          => max( 1, (int) ( $args['page'] ?? 1 ) ),
		];

		if ( self::QUEUED === $status ) {
			$query_args['orderby'] = [ 'menu_order' => 'ASC', 'ID' => 'ASC' ];
		} else {
			$order = 'asc' === strtolower( (string) ( $args['order'] ?? 'desc' ) ) ? 'ASC' : 'DESC';
			$query_args['orderby'] = [ ( 'title' === ( $args['orderby'] ?? '' ) ? 'title' : 'date' ) => $order, 'ID' => $order ];
			if ( '' !== (string) ( $args['search'] ?? '' ) ) {
				$query_args['s'] = (string) $args['search'];
			}
		}

		$exclude = array_filter( array_map( 'intval', (array) ( $args['exclude'] ?? [] ) ) );
		if ( $exclude ) {
			$query_args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- movies that failed in this run, a short list.
		}

		$query = new WP_Query( $query_args );

		update_post_thumbnail_cache( $query );
		$duplicates = $this->duplicates( $query->posts );

		return [
			'items' => array_map( fn( $post ) => $this->item( $post, $duplicates ), $query->posts ),
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		];
	}

	/**
	 * One draft or queued movie, as the importer page shows it.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param \WP_Post|int $post       Movie.
	 * @param array|null   $duplicates Library movie IDs by TMDb id, from
	 *                                 `duplicates()` for a page of items;
	 *                                 null to look this movie up alone.
	 *
	 * @return array
	 */
	public function item( $post, ?array $duplicates = null ) : array {

		$post    = get_post( $post );
		$id      = (int) $post->ID;
		$meta    = fn( $key ) => get_post_meta( $id, Post_Meta::key( $key ), true );
		$tmdb_id = (int) $meta( 'tmdb_id' );

		// The snapshot is decoded only for a movie without a poster of its own.
		$synced = '' !== (string) $meta( 'snapshot' );
		$poster = (string) get_the_post_thumbnail_url( $id, 'thumbnail' );
		if ( ! $poster && $synced ) {
			$snapshot = Movie_Importer::get_instance()->snapshot( $id );
			if ( ! empty( $snapshot['poster_path'] ) ) {
				$poster = 'https://image.tmdb.org/t/p/w92' . $snapshot['poster_path'];
			}
		}

		if ( null === $duplicates ) {
			$duplicates = $this->duplicates( [ $post ] );
		}
		$others    = array_diff( $duplicates[ $tmdb_id ] ?? [], [ $id ] );
		$duplicate = $others ? reset( $others ) : 0;

		$directors = get_the_terms( $id, Taxonomies::name( 'director' ) );
		$directors = is_array( $directors ) ? wp_list_pluck( $directors, 'name' ) : [];

		return [
			'id'             => $id,
			'title'          => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'status'         => $post->post_status,
			'tmdb_id'        => $tmdb_id,
			'synced'         => $synced,
			'original_title' => (string) $meta( 'original_title' ),
			'year'           => (int) $meta( 'year' ) ?: null,
			'directors'      => array_values( array_map( 'html_entity_decode', $directors ) ),
			'poster'         => $poster,
			'duplicate'      => $duplicate ? [
				'title'     => html_entity_decode( get_the_title( $duplicate ), ENT_QUOTES, 'UTF-8' ),
				'edit_link' => (string) get_edit_post_link( $duplicate, 'raw' ),
			] : null,
			'edit_link'      => (string) get_edit_post_link( $id, 'raw' ),
		];
	}

	/**
	 * Library movies holding the TMDb movies of some drafts or queued
	 * movies, in one query.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param \WP_Post[] $posts Movies.
	 *
	 * @return array Movie IDs (lowest first) by TMDb id; a movie is listed
	 *               under its own TMDb id too, callers leave it out.
	 */
	private function duplicates( array $posts ) : array {

		global $wpdb;

		$tmdb_ids = array_values( array_unique( array_filter( array_map( fn( $post ) => (int) get_post_meta( $post->ID, Post_Meta::key( 'tmdb_id' ), true ), $posts ) ) ) );
		if ( ! $tmdb_ids ) {
			return [];
		}

		$statuses = [ 'publish', 'future', 'draft', 'pending', 'private' ];
		$values   = implode( ',', array_fill( 0, count( $tmdb_ids ), '%s' ) );
		$in       = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one lookup for a page of items; $in and $values are placeholder lists built above.
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT p.ID, pm.meta_value FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
			WHERE p.post_type = 'movie' AND p.post_status IN ($in) AND pm.meta_key = %s AND pm.meta_value IN ($values)
			ORDER BY p.ID ASC",
			array_merge( $statuses, [ Post_Meta::key( 'tmdb_id' ) ], array_map( 'strval', $tmdb_ids ) )
		) );
		// phpcs:enable

		$duplicates = [];
		foreach ( (array) $rows as $row ) {
			$duplicates[ (int) $row->meta_value ][] = (int) $row->ID;
		}

		return $duplicates;
	}

	/**
	 * Create import drafts from titles.
	 *
	 * Drafts hold the movie block, so that they are edited and displayed as
	 * any movie once published.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string[] $titles Titles (or `tt…` / `tmdb:` ids).
	 *
	 * @return array|WP_Error Created items, or an error.
	 */
	public function create_drafts( array $titles ) {

		$titles = array_values( array_filter( array_map( fn( $title ) => trim( sanitize_text_field( (string) $title ) ), $titles ) ) );
		if ( count( $titles ) > self::MAX_DRAFTS ) {
			/* translators: %d: maximum number of drafts */
			return new WP_Error( 'wpmoly_too_many_drafts', sprintf( __( 'At most %d titles at once.', 'wpmovielibrary' ), self::MAX_DRAFTS ), [ 'status' => 400 ] );
		}

		$this->suspend();
		$items = [];
		foreach ( $titles as $title ) {
			$id = wp_insert_post( wp_slash( [
				'post_type'    => 'movie',
				'post_status'  => self::DRAFT,
				'post_title'   => $title,
				'post_content' => '<!-- wp:wpmovielibrary/movie /-->',
			] ), true );
			if ( is_wp_error( $id ) ) {
				$this->resume();
				return $id;
			}
			$items[] = $this->item( $id );
		}
		$this->resume();

		return $items;
	}

	/**
	 * Match a draft with a TMDb movie: import its data, title included.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Draft or queued movie.
	 * @param int $tmdb_id TMDb movie ID.
	 *
	 * @return array|WP_Error The item, or an error.
	 */
	public function match( int $post_id, int $tmdb_id ) {

		$post = $this->post( $post_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$this->suspend();
		$result = $this->import( $post_id, $tmdb_id );
		$this->resume();

		return is_wp_error( $result ) ? $result : $this->item( $post_id );
	}

	/**
	 * Import a movie's TMDb data and take TMDb's title: the draft title was
	 * a search, not a title the user chose.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int $post_id Draft or queued movie.
	 * @param int $tmdb_id TMDb movie ID.
	 *
	 * @return array|WP_Error What `Movie_Importer::import()` returns.
	 */
	private function import( int $post_id, int $tmdb_id ) {

		$result = Movie_Importer::get_instance()->import( $post_id, $tmdb_id );
		if ( ! is_wp_error( $result ) && '' !== (string) ( $result['meta']['title'] ?? '' ) ) {
			wp_update_post( wp_slash( [
				'ID'         => $post_id,
				'post_title' => $result['meta']['title'],
			] ) );
		}

		return $result;
	}

	/**
	 * Queue drafts, after the movies already queued.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int[] $ids Draft IDs. Drafts without a TMDb id are skipped.
	 *
	 * @return int[] IDs queued.
	 */
	public function enqueue( array $ids ) : array {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$order = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(menu_order) FROM {$wpdb->posts} WHERE post_type = 'movie' AND post_status = %s", self::QUEUED ) );

		$queued = [];
		$this->suspend();
		foreach ( array_map( 'intval', $ids ) as $id ) {
			$post = $this->post( $id, [ self::DRAFT ] );
			if ( is_wp_error( $post ) || ! (int) get_post_meta( $id, Post_Meta::key( 'tmdb_id' ), true ) ) {
				continue;
			}
			wp_update_post( [
				'ID'          => $id,
				'post_status' => self::QUEUED,
				'menu_order'  => ++$order,
			] );
			$queued[] = $id;
		}
		$this->resume();

		return $queued;
	}

	/**
	 * Put queued movies back with the drafts.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int[] $ids Queued movie IDs.
	 *
	 * @return int[] IDs moved back.
	 */
	public function dequeue( array $ids ) : array {

		$moved = [];
		$this->suspend();
		foreach ( array_map( 'intval', $ids ) as $id ) {
			if ( is_wp_error( $this->post( $id, [ self::QUEUED ] ) ) ) {
				continue;
			}
			wp_update_post( [
				'ID'          => $id,
				'post_status' => self::DRAFT,
				'menu_order'  => 0,
			] );
			$moved[] = $id;
		}
		$this->resume();

		return $moved;
	}

	/**
	 * Delete drafts or queued movies, with the images downloaded for them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int[] $ids Draft or queued movie IDs.
	 *
	 * @return int[] IDs deleted.
	 */
	public function delete( array $ids ) : array {

		$deleted = [];
		$this->suspend();
		foreach ( array_map( 'intval', $ids ) as $id ) {
			if ( is_wp_error( $this->post( $id ) ) || ! current_user_can( 'delete_post', $id ) ) {
				continue;
			}
			foreach ( Images::get_instance()->attachments( $id ) as $image ) {
				wp_delete_attachment( $image['id'], true );
			}
			if ( wp_delete_post( $id, true ) ) {
				$deleted[] = $id;
			}
		}
		$this->resume();

		return $deleted;
	}

	/**
	 * Run one step of a queued movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int    $post_id Queued movie.
	 * @param string $step    `data`, `poster`, `backdrop` or `publish`.
	 *
	 * @return array|WP_Error {
	 *     @type string $step    The step run.
	 *     @type bool   $skipped Whether there was nothing to do.
	 *     @type array  $item    The movie, after the step.
	 * } Or an error (TMDb errors keep their status and `retry_after`).
	 */
	public function step( int $post_id, string $step ) {

		$post = $this->post( $post_id, [ self::QUEUED ] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! in_array( $step, self::STEPS, true ) ) {
			return new WP_Error( 'wpmoly_invalid_step', __( 'Invalid import step.', 'wpmovielibrary' ), [ 'status' => 400 ] );
		}

		$importer = Movie_Importer::get_instance();
		$tmdb_id  = (int) get_post_meta( $post_id, Post_Meta::key( 'tmdb_id' ), true );
		$skipped  = false;
		$result   = null;

		$this->suspend();

		switch ( $step ) {
			case 'data':
				if ( ! $tmdb_id ) {
					$result = new WP_Error( 'wpmoly_not_matched', __( 'This movie is not matched with a TMDb movie.', 'wpmovielibrary' ), [ 'status' => 400 ] );
				} elseif ( $importer->snapshot( $post_id ) ) {
					$skipped = true;
				} else {
					$result = $this->import( $post_id, $tmdb_id );
				}
				break;
			case 'poster':
			case 'backdrop':
				$snapshot = $importer->snapshot( $post_id );
				$path     = $snapshot ? (string) ( Mapper::get_instance()->movie( $snapshot )['images'][ $step ] ?? '' ) : '';
				if ( '' === $path || ! current_user_can( 'upload_files' ) ) {
					$skipped = true;
				} else {
					$result = Images::get_instance()->download( $post_id, $step, $path );
				}
				break;
			case 'publish':
				// A movie whose data step failed or never ran stays queued.
				if ( ! $importer->snapshot( $post_id ) ) {
					$result = new WP_Error( 'wpmoly_not_imported', __( 'This movie has no TMDb data yet: it cannot be published.', 'wpmovielibrary' ), [ 'status' => 409 ] );
					break;
				}
				if ( ! current_user_can( 'publish_post', $post_id ) ) {
					$result = new WP_Error( 'wpmoly_cannot_publish', __( 'You are not allowed to publish this movie.', 'wpmovielibrary' ), [ 'status' => 403 ] );
					break;
				}
				$result = wp_update_post( [
					'ID'            => $post_id,
					'post_status'   => 'publish',
					'post_date'     => current_time( 'mysql' ),
					'post_date_gmt' => current_time( 'mysql', true ),
					'menu_order'    => 0,
					// Rebuilt from the title: drafts got theirs from the search.
					'post_name'     => '',
				], true );
				break;
		}

		$this->resume();

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return [
			'step'    => $step,
			'skipped' => $skipped,
			'item'    => $this->item( $post_id ),
		];
	}

	/**
	 * Get a movie in one of the import statuses.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int      $post_id  Movie post ID.
	 * @param string[] $statuses Allowed statuses.
	 *
	 * @return \WP_Post|WP_Error
	 */
	private function post( int $post_id, array $statuses = [ self::DRAFT, self::QUEUED ] ) {

		$post = get_post( $post_id );
		if ( ! $post || 'movie' !== $post->post_type || ! in_array( $post->post_status, $statuses, true ) ) {
			return new WP_Error( 'wpmoly_invalid_import_item', __( 'This movie is not in the importer.', 'wpmovielibrary' ), [ 'status' => 404 ] );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'wpmoly_cannot_edit', __( 'You cannot edit this movie.', 'wpmovielibrary' ), [ 'status' => 403 ] );
		}

		return $post;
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
