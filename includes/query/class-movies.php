<?php
/**
 * Define the movie query class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Post;
use WP_Query;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\TMDb\Movie_Importer;

/**
 * Search, filter, sort and page the library's movies.
 *
 * One set of arguments for every list of movies that can be filtered: the
 * admin movie list (`query()`, `GET /wpmovielibrary/v1/movies`) and the
 * lists of the site (`published()`, the movie grid block). Arguments:
 *
 * - `search`: words in the title or the original title;
 * - one argument per taxonomy key (`genre`, `director`, `actor`,
 *   `collection`, `media`…): term IDs, a movie matches any of them; several
 *   taxonomies all have to match;
 * - `year`, `runtime`, `rating`: `min-max` (`1990-1999`, `-1980`, `3-`),
 *   or `[ min, max ]`, either end optional;
 *   `unrated` keeps only the movies without a personal rating;
 * - `tmdb`: `synced` (TMDb snapshot), `pending` (TMDb id, no snapshot) or
 *   `none` (no TMDb id);
 * - `post_status`: post statuses (`status` is the detail taxonomy; import drafts and queued movies are the
 *   importer's, never listed here);
 * - `orderby` (`title`, `year`, `runtime`, `rating`, `date`), `order`,
 *   `page`, `per_page`.
 *
 * Arguments are expected sanitized (the REST schema, `schema()`, does it);
 * `query()` still clamps what reaches the SQL.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Movies {

	/**
	 * Post statuses a list may show.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

	/**
	 * Sort keys: post fields or numeric meta.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const ORDERBY = [ 'title', 'year', 'runtime', 'rating', 'date' ];

	/**
	 * Numeric meta that can be filtered by range.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const RANGES = [ 'year', 'runtime', 'rating' ];

	/**
	 * TMDb states.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const TMDB = [ 'synced', 'pending', 'none' ];

	/**
	 * Most movies a page may hold.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const MAX_PER_PAGE = 100;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Movies
	 */
	private static $_instance = null;

	/**
	 * Numeric meta sort of the running query, for `posts_clauses`: meta key
	 * and `ASC`/`DESC`, or empty.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array
	 */
	private array $sort = [];

	/**
	 * Search words of the running query, for `posts_search`.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string
	 */
	private string $search = '';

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
	 * @return Movies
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
	 * Arguments, as a REST schema.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array
	 */
	public function schema() : array {

		$range = [
			'type'    => 'string',
			'pattern' => '^([0-9]*(\\.[0-9]+)?-[0-9]*(\\.[0-9]+)?)?$',
			'default' => '',
		];

		$schema = [
			'search'   => [
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'year'     => $range,
			'runtime'  => $range,
			'rating'   => $range,
			'unrated'  => [
				'type'    => 'boolean',
				'default' => false,
			],
			'tmdb'     => [
				'type'    => 'string',
				'enum'    => array_merge( [ '' ], self::TMDB ),
				'default' => '',
			],
			'post_status' => [
				'type'    => 'array',
				'items'   => [
					'type' => 'string',
					'enum' => self::STATUSES,
				],
				'default' => [],
			],
			'orderby'  => [
				'type'    => 'string',
				'enum'    => self::ORDERBY,
				'default' => 'date',
			],
			'order'    => [
				'type'    => 'string',
				'enum'    => [ 'asc', 'desc' ],
				'default' => 'desc',
			],
			'page'     => [
				'type'    => 'integer',
				'minimum' => 1,
				'default' => 1,
			],
			'per_page' => [
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => self::MAX_PER_PAGE,
				'default' => 20,
			],
		];

		foreach ( Taxonomies::keys() as $key ) {
			$schema[ $key ] = [
				'type'    => 'array',
				'items'   => [
					'type'    => 'integer',
					'minimum' => 1,
				],
				'default' => [],
			];
		}

		return $schema;
	}

	/**
	 * Statuses the current user may list.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string[]
	 */
	public function statuses() : array {

		$type = get_post_type_object( 'movie' );
		if ( $type && ! current_user_can( $type->cap->read_private_posts ) ) {
			return array_values( array_diff( self::STATUSES, [ 'private' ] ) );
		}

		return self::STATUSES;
	}

	/**
	 * Run a query.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $args Arguments, see the class description.
	 *
	 * @return array {
	 *     @type array[] $items   Movies, see `item()`.
	 *     @type int     $total   Movies found.
	 *     @type int     $pages   Pages.
	 *     @type object  $filters Filtered terms, `[ 'id', 'name' ]` by
	 *                            taxonomy key, to label the filters.
	 * }
	 */
	public function query( array $args ) : array {

		$query = $this->run( $args );

		update_post_thumbnail_cache( $query );

		return [
			'items'   => array_map( [ $this, 'item' ], $query->posts ),
			'total'   => (int) $query->found_posts,
			'pages'   => (int) $query->max_num_pages,
			'filters' => (object) $this->filtered_terms( $args ),
		];
	}

	/**
	 * The published movies matching the arguments, for the lists of the
	 * site: whoever looks at the page, never a draft or a private movie.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $args Arguments, see the class description;
	 *                    `post_status` is ignored.
	 *
	 * @return WP_Query
	 */
	public function published( array $args ) : WP_Query {

		return $this->run( array_merge( $args, [ 'post_status' => [ 'publish' ] ] ) );
	}

	/**
	 * Run the WP_Query of the arguments, with this class' own search and
	 * sort clauses.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $args Arguments, see the class description.
	 *
	 * @return WP_Query
	 */
	private function run( array $args ) : WP_Query {

		$this->search = trim( (string) ( $args['search'] ?? '' ) );

		$query_args = $this->query_args( $args );

		add_filter( 'posts_search', [ $this, 'search_clause' ], 10, 2 );
		add_filter( 'posts_clauses', [ $this, 'sort_clauses' ], 10, 2 );
		$query = new WP_Query( $query_args );
		remove_filter( 'posts_search', [ $this, 'search_clause' ], 10 );
		remove_filter( 'posts_clauses', [ $this, 'sort_clauses' ], 10 );

		$this->search = '';
		$this->sort   = [];

		return $query;
	}

	/**
	 * WP_Query arguments.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $args Arguments, see the class description.
	 *
	 * @return array
	 */
	private function query_args( array $args ) : array {

		$statuses = array_intersect( (array) ( $args['post_status'] ?? [] ), $this->statuses() ) ?: $this->statuses();

		$query_args = [
			'post_type'              => 'movie',
			'post_status'            => array_values( $statuses ),
			'posts_per_page'         => max( 1, min( self::MAX_PER_PAGE, (int) ( $args['per_page'] ?? 20 ) ) ),
			'paged'                  => max( 1, (int) ( $args['page'] ?? 1 ) ),
			'wpmovielibrary_search'  => '' !== $this->search,
			'ignore_sticky_posts'    => true,
		];

		// Taxonomies: any of the terms of one, every taxonomy given.
		$tax_query = [];
		foreach ( Taxonomies::keys() as $key ) {
			$terms = array_filter( array_map( 'absint', (array) ( $args[ $key ] ?? [] ) ) );
			if ( $terms ) {
				$tax_query[] = [
					'taxonomy' => Taxonomies::name( $key ),
					'field'    => 'term_id',
					'terms'    => array_values( $terms ),
				];
			}
		}
		if ( $tax_query ) {
			$query_args['tax_query'] = array_merge( [ 'relation' => 'AND' ], $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- filtering by terms is the point.
		}

		$meta_query = [];

		foreach ( self::RANGES as $key ) {
			$range = $args[ $key ] ?? [];
			$range = is_string( $range ) ? explode( '-', $range, 2 ) : array_values( (array) $range );
			$min = isset( $range[0] ) && is_numeric( $range[0] ) ? (float) $range[0] : null;
			$max = isset( $range[1] ) && is_numeric( $range[1] ) ? (float) $range[1] : null;
			if ( null !== $min && null !== $max ) {
				$meta_query[] = [ 'key' => Post_Meta::key( $key ), 'value' => [ min( $min, $max ), max( $min, $max ) ], 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,1)' ];
			} elseif ( null !== $min ) {
				$meta_query[] = [ 'key' => Post_Meta::key( $key ), 'value' => $min, 'compare' => '>=', 'type' => 'DECIMAL(10,1)' ];
			} elseif ( null !== $max ) {
				$meta_query[] = [ 'key' => Post_Meta::key( $key ), 'value' => $max, 'compare' => '<=', 'type' => 'DECIMAL(10,1)' ];
			}
		}

		if ( ! empty( $args['unrated'] ) ) {
			// Absent means not rated; 0 is the same, as 2.1 stored it.
			$meta_query[] = [
				'relation' => 'OR',
				[ 'key' => Post_Meta::key( 'rating' ), 'compare' => 'NOT EXISTS' ],
				[ 'key' => Post_Meta::key( 'rating' ), 'value' => [ '', '0' ], 'compare' => 'IN' ],
			];
		}

		$tmdb_id  = Post_Meta::key( 'tmdb_id' );
		$snapshot = Post_Meta::key( 'snapshot' );
		switch ( $args['tmdb'] ?? '' ) {
			case 'synced':
				$meta_query[] = [ 'key' => $snapshot, 'compare' => 'EXISTS' ];
				break;
			case 'pending':
				$meta_query[] = [ 'key' => $tmdb_id, 'value' => 0, 'compare' => '>', 'type' => 'UNSIGNED' ];
				$meta_query[] = [ 'key' => $snapshot, 'compare' => 'NOT EXISTS' ];
				break;
			case 'none':
				$meta_query[] = [
					'relation' => 'OR',
					[ 'key' => $tmdb_id, 'compare' => 'NOT EXISTS' ],
					[ 'key' => $tmdb_id, 'value' => [ '', '0' ], 'compare' => 'IN' ],
				];
				break;
		}

		$orderby = in_array( $args['orderby'] ?? '', self::ORDERBY, true ) ? $args['orderby'] : 'date';
		$order   = 'asc' === strtolower( (string) ( $args['order'] ?? 'desc' ) ) ? 'ASC' : 'DESC';

		$this->sort = [];
		if ( in_array( $orderby, self::RANGES, true ) ) {
			// Sorted by `sort_clauses()`: a meta_key sort would drop the
			// movies without the value.
			$this->sort                          = [ Post_Meta::key( $orderby ), $order ];
			$query_args['wpmovielibrary_sort'] = true;
		} elseif ( 'title' === $orderby ) {
			$query_args['orderby'] = [ 'title' => $order, 'ID' => $order ];
		} else {
			$query_args['orderby'] = [ 'date' => $order, 'ID' => $order ];
		}

		if ( $meta_query ) {
			$query_args['meta_query'] = array_merge( [ 'relation' => 'AND' ], $meta_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtering and sorting by meta is the point.
		}

		return $query_args;
	}

	/**
	 * Sort by a numeric meta, movies without it (or with 0) last whatever the
	 * order, then by title.
	 *
	 * Hooked on `posts_clauses` for the queries of this class only.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string[] $clauses Query clauses.
	 * @param WP_Query $query   Query.
	 *
	 * @return string[]
	 */
	public function sort_clauses( $clauses, $query ) {

		if ( ! $this->sort || ! $query->get( 'wpmovielibrary_sort' ) ) {
			return $clauses;
		}

		global $wpdb;

		[ $key, $order ] = $this->sort;
		$order           = 'ASC' === $order ? 'ASC' : 'DESC';
		$value           = 'CAST( wpmovielibrary_sort.meta_value AS DECIMAL(10,1) )';

		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS wpmovielibrary_sort ON ( wpmovielibrary_sort.post_id = {$wpdb->posts}.ID AND wpmovielibrary_sort.meta_key = %s )", $key );
		$clauses['orderby'] = "COALESCE( {$value}, 0 ) = 0, {$value} {$order}, {$wpdb->posts}.post_title ASC, {$wpdb->posts}.ID ASC";

		return $clauses;
	}

	/**
	 * Search the title and the original title.
	 *
	 * Hooked on `posts_search` for the queries of this class only.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string   $search Search SQL.
	 * @param WP_Query $query  Query.
	 *
	 * @return string
	 */
	public function search_clause( $search, $query ) {

		if ( '' === $this->search || ! $query->get( 'wpmovielibrary_search' ) ) {
			return $search;
		}

		global $wpdb;

		$like = '%' . $wpdb->esc_like( $this->search ) . '%';

		return $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s ) )",
			$like,
			Post_Meta::key( 'original_title' ),
			$like
		);
	}

	/**
	 * One movie, as lists show it.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Post|int $post Movie.
	 *
	 * @return array
	 */
	public function item( $post ) : array {

		$post = get_post( $post );
		$id   = (int) $post->ID;
		$meta = fn( $key ) => get_post_meta( $id, Post_Meta::key( $key ), true );

		// The snapshot is decoded only for a movie without a poster of its own.
		$synced = '' !== (string) $meta( 'snapshot' );
		$poster = (string) get_the_post_thumbnail_url( $id, 'thumbnail' );
		if ( ! $poster && $synced ) {
			$snapshot = Movie_Importer::get_instance()->snapshot( $id );
			if ( ! empty( $snapshot['poster_path'] ) ) {
				$poster = 'https://image.tmdb.org/t/p/w92' . $snapshot['poster_path'];
			}
		}

		if ( $synced ) {
			$tmdb = 'synced';
		} elseif ( (int) $meta( 'tmdb_id' ) ) {
			$tmdb = 'pending';
		} else {
			$tmdb = 'none';
		}

		$terms = [];
		foreach ( Taxonomies::keys() as $key ) {
			$list          = get_the_terms( $id, Taxonomies::name( $key ) );
			$terms[ $key ] = is_array( $list ) ? array_values( array_map( fn( $term ) => [ 'id' => (int) $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) ], $list ) ) : [];
		}

		$rating = (float) $meta( 'rating' );
		$status = get_post_status_object( $post->post_status );

		return [
			'id'             => $id,
			'title'          => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'original_title' => html_entity_decode( (string) $meta( 'original_title' ), ENT_QUOTES, 'UTF-8' ),
			'year'           => (int) $meta( 'year' ) ?: null,
			'runtime'        => (int) $meta( 'runtime' ) ?: null,
			'rating'         => $rating ?: null,
			'tmdb'           => $tmdb,
			'status'         => $post->post_status,
			'status_label'   => $status ? $status->label : $post->post_status,
			'date'           => mysql2date( get_option( 'date_format' ), $post->post_date ),
			'poster'         => $poster,
			'terms'          => $terms,
			'edit_link'      => current_user_can( 'edit_post', $id ) ? (string) get_edit_post_link( $id, 'raw' ) : '',
			'link'           => 'publish' === $post->post_status ? (string) get_permalink( $id ) : '',
			'can_delete'     => current_user_can( 'delete_post', $id ),
		];
	}

	/**
	 * Terms of the taxonomy filters, to label them.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $args Arguments.
	 *
	 * @return array
	 */
	private function filtered_terms( array $args ) : array {

		$filters = [];
		foreach ( Taxonomies::keys() as $key ) {
			$ids = array_filter( array_map( 'absint', (array) ( $args[ $key ] ?? [] ) ) );
			if ( ! $ids ) {
				continue;
			}
			$terms = get_terms( [
				'taxonomy'   => Taxonomies::name( $key ),
				'include'    => array_values( $ids ),
				'hide_empty' => false,
			] );
			if ( is_array( $terms ) ) {
				$filters[ $key ] = array_values( array_map( fn( $term ) => [ 'id' => (int) $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) ], $terms ) );
			}
		}

		return $filters;
	}

	/**
	 * Movie count by status, for the statuses the current user may list.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return int[] By status, plus `all`.
	 */
	public function counts() : array {

		$counts = wp_count_posts( 'movie', 'readable' );
		$result = [ 'all' => 0 ];
		foreach ( $this->statuses() as $status ) {
			$result[ $status ] = (int) ( $counts->$status ?? 0 );
			$result['all']    += $result[ $status ];
		}

		return $result;
	}

	/**
	 * Lowest and highest value of a numeric meta among the listed movies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key One of `RANGES`.
	 *
	 * @return array `[ min, max ]`, null ends when no movie has the value.
	 */
	public function bounds( string $key ) : array {

		if ( ! in_array( $key, self::RANGES, true ) ) {
			return [ null, null ];
		}

		$bounds = [];
		foreach ( [ 'ASC', 'DESC' ] as $order ) {
			$ids = get_posts( [
				'post_type'              => 'movie',
				'post_status'            => $this->statuses(),
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'meta_key'               => Post_Meta::key( $key ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one row, for the filter bounds.
				'orderby'                => 'meta_value_num',
				'order'                  => $order,
				'update_post_term_cache' => false,
			] );
			$bounds[] = $ids ? (float) get_post_meta( $ids[0], Post_Meta::key( $key ), true ) : null;
		}

		return $bounds;
	}
}
