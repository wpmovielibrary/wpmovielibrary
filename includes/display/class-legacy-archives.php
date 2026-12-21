<?php
/**
 * Define the 2.1 archive URLs class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP;
use WP_Query;
use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\Settings;

/**
 * The 2.1 archive URLs, served as 2.1 served them.
 *
 * 2.1 filtered its movie archive by any meta or detail and sorted it from
 * the URL: `/movies/{key}/{value}/`, `/movies/{view}/{sorting}/` and both,
 * under the movie base or under its archive pages (`/{page}/note/3.5/`,
 * `/{page}/grille/A/8:12/title/ASC/page/2`), with keys and values
 * translated through the maps it stored (`wpmoly_l10n_rewrite`). Sites
 * have linked and been indexed through these URLs for years: 3.0 serves
 * them instead of redirecting them (decided 2026-12-21).
 *
 * The request is matched before the query (`parse_request`), only on
 * sites that ran 2.1 and only for 2.1 keys and views: what 3.0 serves
 * itself is left alone, and a key that is a taxonomy, under the movie base
 * and without sorting, keeps its permanent redirect to the term
 * (`Redirects`).
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Legacy_Archives {

	/**
	 * 2.1 meta keys and the URL slugs 2.1 gave them untranslated.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const META = [
		'tmdb_id'              => 'tmdb',
		'title'                => 'title',
		'original_title'       => 'originaltitle',
		'tagline'              => 'tagline',
		'overview'             => 'overview',
		'release_date'         => 'date',
		'local_release_date'   => 'localdate',
		'runtime'              => 'runtime',
		'production_companies' => 'production',
		'production_countries' => 'country',
		'spoken_languages'     => 'language',
		'genres'               => 'genres',
		'director'             => 'director',
		'producer'             => 'producer',
		'cast'                 => 'actor',
		'photography'          => 'photography',
		'composer'             => 'composer',
		'author'               => 'author',
		'writer'               => 'writer',
		'certification'        => 'certification',
		'budget'               => 'budget',
		'revenue'              => 'revenue',
		'imdb_id'              => 'imdb',
		'adult'                => 'adult',
	];

	/**
	 * 2.1 detail keys and their untranslated URL slugs.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const DETAILS = [
		'status'    => 'status',
		'media'     => 'media',
		'rating'    => 'rating',
		'language'  => 'lang',
		'subtitles' => 'subtitles',
		'format'    => 'format',
	];

	/**
	 * 2.1 keys held by a 3.0 taxonomy: 2.1 key → taxonomy key.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const TAXONOMIES = [
		'genres'    => 'genre',
		'cast'      => 'actor',
		'director'  => 'director',
		'status'    => 'status',
		'media'     => 'media',
		'format'    => 'format',
		'language'  => 'language',
		'subtitles' => 'subtitles',
	];

	/**
	 * The 2.1 archive views.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const VIEWS = [ 'grid', 'archives', 'list' ];

	/**
	 * The 2.1 archive URL of the current request, parsed; null when the
	 * request is not one.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array|null
	 */
	private ?array $route = null;

	/**
	 * 2.1's map of URL slugs, by slug.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string[]|null
	 */
	private ?array $map = null;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Legacy_Archives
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
	 * @return Legacy_Archives
	 */
	public static function get_instance() {

		if ( ! is_object( self::$_instance ) ) {
			self::$_instance = new self;
			self::$_instance->init();
		}

		return self::$_instance;
	}

	/**
	 * Hook the routing, the main query, the titles.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function init() {

		add_action( 'parse_request', [ $this, 'parse' ] );
		// After Frontstage's archive order: the URL's sort wins.
		add_action( 'pre_get_posts', [ $this, 'main_query' ], 20 );
		add_filter( 'posts_where', [ $this, 'letter_where' ], 10, 2 );
		add_filter( 'redirect_canonical', [ $this, 'redirect_canonical' ] );
		add_filter( 'get_the_archive_title', [ $this, 'archive_title' ] );
		add_filter( 'document_title_parts', [ $this, 'document_title' ] );
		add_filter( 'the_title', [ $this, 'page_title' ], 10, 2 );
	}

	/**
	 * Whether the site ran 2.1 (its settings are still there): no other
	 * site has 2.1 URLs to serve.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function enabled() : bool {

		return false !== get_option( Legacy::SETTINGS );
	}

	/**
	 * The 2.1 archive URL of the current request, parsed.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array|null {
	 *     @type string $type    `movie` (movie archive or page) or a taxonomy
	 *                           key (`collection`, `genre`, `actor`).
	 *     @type int    $page    Archive page ID, 0 for the movie archive.
	 *     @type string $key     2.1 meta or detail key, or ''.
	 *     @type string $value   2.1 value (untranslated), or ''.
	 *     @type string $view    `grid`, `archives` or `list`, or ''.
	 *     @type string $letter  First letter, or ''.
	 *     @type int    $columns Grid columns, 0 when not set.
	 *     @type int    $rows    Grid rows, 0 when not set.
	 *     @type int    $number  Terms per page, 0 when not set.
	 *     @type string $orderby Sort, or ''.
	 *     @type string $order   `ASC`, `DESC` or ''.
	 *     @type int    $paged   Page, 1 or more.
	 * }
	 */
	public function route() : ?array {

		return $this->route;
	}

	/**
	 * Match the request against the 2.1 archive URLs and turn it into the
	 * query 2.1 ran: the archive page, or the movie archive.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP $wp Current WordPress environment.
	 */
	public function parse( $wp ) {

		$this->route = null;
		if ( is_admin() || ! $wp instanceof WP || ! $this->enabled() ) {
			return;
		}

		$route = get_option( 'permalink_structure' ) ? $this->match( (string) $wp->request ) : $this->match_query( $wp->query_vars );
		if ( ! $route || $this->is_term( $wp, $route ) ) {
			return;
		}

		$this->route = $route;
		if ( $route['page'] ) {
			$wp->query_vars = [ 'page_id' => $route['page'] ];
		} else {
			$wp->query_vars = [ 'post_type' => 'movie' ];
			if ( 1 < $route['paged'] ) {
				$wp->query_vars['paged'] = $route['paged'];
			}
		}
	}

	/**
	 * Whether WordPress matched the request to an existing term of a 3.0
	 * taxonomy, without 2.1 view or sort: the term archive serves it
	 * (the language detail lives at `/movies/language/fr/`, where 2.1
	 * filtered spoken languages).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param WP    $wp    Current WordPress environment.
	 * @param array $route Route.
	 *
	 * @return bool
	 */
	private function is_term( WP $wp, array $route ) : bool {

		if ( '' !== $route['view'] || 1 < $route['paged'] ) {
			return false;
		}

		foreach ( Taxonomies::names() as $taxonomy ) {
			$object = get_taxonomy( $taxonomy );
			$var    = $object && $object->query_var ? $object->query_var : '';
			if ( '' !== $var && ! empty( $wp->query_vars[ $var ] ) && is_string( $wp->query_vars[ $var ] ) && get_term_by( 'slug', $wp->query_vars[ $var ], $taxonomy ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Parse a request path as a 2.1 archive URL.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $path Request path, relative to the home URL.
	 *
	 * @return array|null Route (see `route()`), null when the path is not
	 *                    a 2.1 archive URL.
	 */
	public function match( string $path ) : ?array {

		$parts = array_values( array_filter( explode( '/', trim( rawurldecode( $path ), '/' ) ), 'strlen' ) );
		if ( ! $parts ) {
			return null;
		}

		$pages = Archive_Pages::get_instance()->pages();
		$movie = (int) array_search( 'movie', $pages, true );

		// The prefix: an archive page (one or two levels, as 2.1), the
		// movie base, or a taxonomy base standing for its archive page.
		$route = null;
		$rest  = [];
		foreach ( $pages as $id => $type ) {
			$uri = explode( '/', (string) get_page_uri( $id ) );
			if ( $uri && array_slice( $parts, 0, count( $uri ) ) === $uri ) {
				$route = $this->blank( $type, (int) $id );
				$rest  = array_slice( $parts, count( $uri ) );
				break;
			}
		}

		if ( ! $route && in_array( strtolower( $parts[0] ), $this->bases(), true ) ) {
			$route = $this->blank( 'movie', $movie );
			$rest  = array_slice( $parts, 1 );
		}

		if ( ! $route && 1 === count( $parts ) ) {
			foreach ( $pages as $id => $type ) {
				if ( 'movie' !== $type && in_array( strtolower( $parts[0] ), $this->bases( $type ), true ) ) {
					return $this->blank( $type, (int) $id );
				}
			}
		}

		if ( ! $route ) {
			return null;
		}

		// The page itself is WordPress's; the movie base is the archive
		// page when 2.1 had one.
		if ( ! $rest ) {
			return $route['page'] && 'movie' === $route['type'] && in_array( strtolower( $parts[0] ), $this->bases(), true ) ? $route : null;
		}

		// `/page/N` alone: WordPress pages the movie archive itself.
		if ( 'page' === $rest[0] && isset( $rest[1] ) && ctype_digit( $rest[1] ) && 2 === count( $rest ) ) {
			if ( ! $route['page'] ) {
				return null;
			}
			$route['paged'] = max( 1, (int) $rest[1] );
			return $route;
		}

		// A filter: `{key}/{value}`, movies only.
		if ( 'movie' === $route['type'] && isset( $rest[1] ) ) {
			$key = $this->key( $rest[0] );
			if ( '' !== $key ) {
				$route['key']   = $key;
				$route['value'] = $this->value( $rest[1] );
				$rest           = array_slice( $rest, 2 );

				if ( $rest && 'page' === $rest[0] && isset( $rest[1] ) && ctype_digit( $rest[1] ) ) {
					$route['paged'] = max( 1, (int) $rest[1] );
					$rest           = array_slice( $rest, 2 );
				}
			}
		}

		// A view and its sorting: `{view}/{letter}/{columns:rows}/{orderby}/{order}/page/{n}`.
		if ( $rest ) {
			$view = $this->view( $rest[0] );
			if ( '' === $view ) {
				return null;
			}
			$route['view'] = $view;
			$route         = array_merge( $route, $this->sorting( implode( '/', array_slice( $rest, 1 ) ), 'movie' !== $route['type'] ) );
		}

		if ( '' === $route['key'] && '' === $route['view'] ) {
			return null;
		}

		// A taxonomy key on the movie archive, unsorted: the term archive
		// is the same list (`Redirects` sends it there).
		if ( ! $route['page'] && '' === $route['view'] && isset( self::TAXONOMIES[ $route['key'] ] ) && 'status' !== $route['key'] ) {
			return null;
		}

		return $route;
	}

	/**
	 * Parse the query string of a site without pretty permalinks, as 2.1
	 * built it there (`?page_id=…&meta=rating&value=3.5&letter=A`).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $vars Query vars WordPress found.
	 *
	 * @return array|null
	 */
	private function match_query( array $vars ) : ?array {

		$id    = (int) ( $vars['page_id'] ?? 0 );
		$pages = Archive_Pages::get_instance()->pages();
		if ( ! isset( $pages[ $id ] ) ) {
			return null;
		}

		return $this->query_route( $pages[ $id ], $id );
	}

	/**
	 * The route of an archive page from the query string: 2.1's arguments
	 * (`?meta=rating&value=3.5&letter=A&orderby=title&order=DESC`), also
	 * how the archive pages of sites that never ran 2.1 link their letters,
	 * sorts and pages. Meta filters on 2.1 sites only.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $type Archive type.
	 * @param int    $page Archive page ID.
	 *
	 * @return array Route (see `route()`).
	 */
	public function query_route( string $type, int $page ) : array {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public archive filters, read only.
		$get   = wp_unslash( $_GET );
		$route = $this->blank( $type, $page );
		$key   = sanitize_key( (string) ( $get['meta'] ?? $get['detail'] ?? '' ) );
		if ( $this->enabled() && 'movie' === $route['type'] && '' !== $key && isset( $get['value'] ) ) {
			$route['key']   = $this->key( $key );
			$route['value'] = '' === $route['key'] ? '' : $this->value( sanitize_text_field( (string) $get['value'] ) );
		}
		$route['view']    = $this->view( sanitize_key( (string) ( $get['view'] ?? '' ) ) );
		$route['letter']  = $this->letter( sanitize_text_field( (string) ( $get['letter'] ?? '' ) ) );
		$route['columns'] = absint( $get['columns'] ?? 0 );
		$route['rows']    = absint( $get['rows'] ?? 0 );
		$route['number']  = absint( $get['number'] ?? 0 );
		$route['orderby'] = sanitize_key( (string) ( $get['orderby'] ?? '' ) );
		$route['order']   = in_array( strtoupper( (string) ( $get['order'] ?? '' ) ), [ 'ASC', 'DESC' ], true ) ? strtoupper( (string) $get['order'] ) : '';
		$route['paged']   = max( 1, absint( $get['paged'] ?? 1 ) );
		// phpcs:enable

		return $route;
	}

	/**
	 * An empty route.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $type Archive type.
	 * @param int    $page Archive page ID, 0 for the movie archive.
	 *
	 * @return array
	 */
	private function blank( string $type, int $page ) : array {

		return [
			'type'    => $type,
			'page'    => $page,
			'key'     => '',
			'value'   => '',
			'view'    => '',
			'letter'  => '',
			'columns' => 0,
			'rows'    => 0,
			'number'  => 0,
			'orderby' => '',
			'order'   => '',
			'paged'   => 1,
		];
	}

	/**
	 * URL bases of an archive: the 3.0 base and the one 2.1 used.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $type `movie`, `collection`, `genre` or `actor`.
	 *
	 * @return string[]
	 */
	private function bases( string $type = 'movie' ) : array {

		$rules = get_option( 'wpmoly_l10n_rewrite_rules' );
		$key   = 'movie' === $type ? 'movies' : $type;
		$bases = [
			(string) Settings::get_instance()->get( "permalinks.{$type}" ),
			is_array( $rules ) ? (string) ( $rules[ $key ] ?? '' ) : '',
			(string) Legacy::get_instance()->setting( "rewrite-{$type}" ),
			$key,
		];

		return array_values( array_unique( array_filter( array_map( 'strtolower', $bases ) ) ) );
	}

	/**
	 * 2.1's map of URL slugs: slug → key, code or value.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string[]
	 */
	private function map() : array {

		if ( null === $this->map ) {
			$map       = get_option( 'wpmoly_l10n_rewrite', [] );
			$this->map = is_array( $map ) ? array_change_key_case( array_map( 'strval', $map ) ) : [];
		}

		return $this->map;
	}

	/**
	 * The 2.1 key of a URL slug, translated or not.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $slug URL slug.
	 *
	 * @return string 2.1 meta or detail key, '' when the slug is none.
	 */
	public function key( string $slug ) : string {

		$slug = strtolower( $slug );
		$map  = $this->map();
		$keys = array_merge( array_keys( self::META ), array_keys( self::DETAILS ) );

		// The slugs this site used, then the untranslated ones.
		if ( isset( $map[ $slug ] ) && in_array( $map[ $slug ], $keys, true ) ) {
			return $map[ $slug ];
		}

		$rules = get_option( 'wpmoly_l10n_rewrite_rules' );
		foreach ( [ 'detail', 'meta' ] as $group ) {
			$found = is_array( $rules ) && is_array( $rules[ $group ] ?? null ) ? array_search( $slug, array_map( 'strtolower', $rules[ $group ] ), true ) : false;
			if ( false !== $found ) {
				return (string) $found;
			}
		}

		$found = array_search( $slug, array_merge( self::META, self::DETAILS ), true );

		return false === $found ? '' : (string) $found;
	}

	/**
	 * The 2.1 value of a URL slug: an ISO code for countries and
	 * languages, a detail value, or the slug itself.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $slug URL slug.
	 *
	 * @return string
	 */
	public function value( string $slug ) : string {

		$slug = sanitize_text_field( $slug );
		$map  = $this->map();

		return $map[ strtolower( $slug ) ] ?? $slug;
	}

	/**
	 * The 2.1 view of a URL slug, translated or not.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $slug URL slug.
	 *
	 * @return string `grid`, `archives`, `list`, or '' when none.
	 */
	private function view( string $slug ) : string {

		$slug = strtolower( $slug );
		foreach ( self::VIEWS as $view ) {
			if ( $slug === $view || $slug === $this->view_slug( $view ) ) {
				return $view;
			}
		}

		return '';
	}

	/**
	 * The URL slug of a view, as this site's 2.1 wrote it.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $view View.
	 *
	 * @return string
	 */
	private function view_slug( string $view ) : string {

		$rules = get_option( 'wpmoly_l10n_rewrite_rules' );
		if ( is_array( $rules ) && ! empty( $rules[ $view ] ) ) {
			return sanitize_title( (string) $rules[ $view ] );
		}

		if ( ! Legacy::get_instance()->setting( 'rewrite-enable' ) ) {
			return $view;
		}

		$labels = [
			'grid'     => __( 'grid', 'wpmovielibrary' ),
			'archives' => __( 'archives', 'wpmovielibrary' ),
			'list'     => __( 'list', 'wpmovielibrary' ),
		];

		return sanitize_title( $labels[ $view ] ?? $view );
	}

	/**
	 * A one-character first letter, or ''.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $letter Letter.
	 *
	 * @return string
	 */
	private function letter( string $letter ) : string {

		return 1 === preg_match( '/^[0-9A-Za-z]$/', $letter ) ? strtoupper( $letter ) : '';
	}

	/**
	 * Parse 2.1's sorting segment: `A/8:12/title/ASC/page/2` for movies,
	 * `A/50/count/DESC/page/2` for terms, any part optional.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $sorting Sorting segment.
	 * @param bool   $terms   Terms archive (a number of terms, not a grid).
	 *
	 * @return array `letter`, `columns`, `rows`, `number`, `orderby`,
	 *               `order`, `paged`, those found.
	 */
	public function sorting( string $sorting, bool $terms = false ) : array {

		$params  = [];
		$sorting = '/' . trim( $sorting, '/' ) . '/';

		if ( preg_match( '#/page/([0-9]{1,})/#', $sorting, $matches ) ) {
			$params['paged'] = max( 1, (int) $matches[1] );
			$sorting         = str_replace( $matches[0], '/', $sorting );
		}

		if ( preg_match( '#/([0-9A-Za-z])/#', $sorting, $matches ) ) {
			$params['letter'] = strtoupper( $matches[1] );
		}
		if ( ! $terms && preg_match( '#/([0-9]{1,}):([0-9]{1,})/#', $sorting, $matches ) ) {
			$params['columns'] = (int) $matches[1];
			$params['rows']    = (int) $matches[2];
		}
		if ( $terms && preg_match( '#/([0-9]{2,})/#', $sorting, $matches ) ) {
			$params['number'] = (int) $matches[1];
		}
		if ( preg_match( '#/(asc|desc)/#i', $sorting, $matches ) ) {
			$params['order'] = strtoupper( $matches[1] );
		}
		if ( preg_match( $terms ? '#/(count|title)/#' : '#/(title|year|date|localdate|rating)/#', $sorting, $matches ) ) {
			$params['orderby'] = $matches[1];
		}

		return $params;
	}

	/**
	 * Query arguments that keep the movies a 2.1 filter kept, as
	 * `WPMOLY_Search` matched them: intervals for numbers and years,
	 * exact values for dates, ids and certifications, terms for what 3.0
	 * holds as taxonomies; what 3.0 has no meta for (countries, spoken
	 * languages, companies, crew) is matched in the snapshot or the 2.1
	 * meta.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key   2.1 key.
	 * @param string $value 2.1 value.
	 *
	 * @return array `meta_query` or `tax_query` arguments, empty when the
	 *               key is unknown.
	 */
	public function filter( string $key, string $value ) : array {

		$value = trim( $value );
		if ( '' === $value ) {
			return [];
		}

		if ( isset( self::TAXONOMIES[ $key ] ) ) {
			$slugs = array_unique( [ sanitize_title( $value ), sanitize_title( str_replace( '-', ' ', $value ) ) ] );
			$query = [
				'relation' => 'OR',
				[
					'taxonomy' => Taxonomies::name( self::TAXONOMIES[ $key ] ),
					'field'    => 'slug',
					'terms'    => $slugs,
				],
			];
			// 2.1 collections were filled with directors.
			if ( 'director' === $key ) {
				$query[] = [
					'taxonomy' => Taxonomies::name( 'collection' ),
					'field'    => 'slug',
					'terms'    => $slugs,
				];
			}

			return [ 'tax_query' => $query ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- the 2.1 filtered archive.
		}

		switch ( $key ) {
			case 'rating':
				return [ 'meta_query' => $this->rating( $value ) ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'release_date':
			case 'local_release_date':
				return [ 'meta_query' => $this->date( $key, $value ) ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'runtime':
			case 'budget':
			case 'revenue':
				return [ 'meta_query' => [ $this->interval( Post_Meta::key( $key ), $value ) ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'tmdb_id':
			case 'imdb_id':
			case 'certification':
				return [ 'meta_query' => [ [ 'key' => Post_Meta::key( $key ), 'value' => $value ] ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'title':
			case 'original_title':
			case 'tagline':
			case 'overview':
				return [ 'meta_query' => $this->like( [ Post_Meta::key( $key ), "_wpmoly_movie_{$key}" ], $value ) ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'production_countries':
				return [ 'meta_query' => $this->listed( $key, $value, 'iso_3166_1', 'countries' ) ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'spoken_languages':
				return [ 'meta_query' => $this->listed( $key, $value, 'iso_639_1', 'languages' ) ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'production_companies':
			case 'producer':
			case 'photography':
			case 'composer':
			case 'author':
			case 'writer':
				return [ 'meta_query' => $this->like( [ "_wpmoly_movie_{$key}", Post_Meta::key( 'snapshot' ) ], $value ) ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
			case 'adult':
				return [ 'meta_query' => [ [ 'key' => '_wpmoly_movie_adult', 'value' => $value ] ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the 2.1 filtered archive.
		}

		return [];
	}

	/**
	 * Ratings: one (`3.5`), an interval (`3-4`) or none (`0.0`).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $value 2.1 value.
	 *
	 * @return array Meta query.
	 */
	private function rating( string $value ) : array {

		$key = Post_Meta::key( 'rating' );
		if ( str_contains( $value, '-' ) ) {
			return [ $this->interval( $key, $value, 'DECIMAL(3,1)' ) ];
		}

		$rating = round( (float) $value * 2 ) / 2;
		if ( 0.0 === $rating ) {
			return [
				'relation' => 'OR',
				[ 'key' => $key, 'compare' => 'NOT EXISTS' ],
				[ 'key' => $key, 'value' => 0, 'type' => 'DECIMAL(3,1)' ],
			];
		}

		return [ [ 'key' => $key, 'value' => $rating, 'type' => 'DECIMAL(3,1)' ] ];
	}

	/**
	 * Dates: a year (`2007`), a month (`2007-08`), years (`1990-1999`) or
	 * a day (`2007-08-24`).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   `release_date` or `local_release_date`.
	 * @param string $value 2.1 value.
	 *
	 * @return array Meta query.
	 */
	private function date( string $key, string $value ) : array {

		$meta = Post_Meta::key( $key );
		if ( preg_match( '/^([0-9]{4})-([0-9]{4})$/', $value, $years ) ) {
			return [ [ 'key' => $meta, 'value' => [ "{$years[1]}-01-01", "{$years[2]}-12-31" ], 'compare' => 'BETWEEN' ] ];
		}
		if ( preg_match( '/^[0-9]{4}(-[0-9]{2})?$/', $value ) ) {
			return [ [ 'key' => $meta, 'value' => $value . '-', 'compare' => 'LIKE' ] ];
		}

		return [ [ 'key' => $meta, 'value' => $value ] ];
	}

	/**
	 * A number or an interval (`90-120`).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $meta  Meta key.
	 * @param string $value 2.1 value.
	 * @param string $type  SQL type.
	 *
	 * @return array Meta query clause.
	 */
	private function interval( string $meta, string $value, string $type = 'NUMERIC' ) : array {

		$parts = array_map( 'floatval', explode( '-', $value, 2 ) );
		if ( 2 === count( $parts ) ) {
			return [ 'key' => $meta, 'value' => [ min( $parts ), max( $parts ) ], 'compare' => 'BETWEEN', 'type' => $type ];
		}

		return [ 'key' => $meta, 'value' => $parts[0], 'type' => $type ];
	}

	/**
	 * A text in any of some meta, with its dashes or spaces, as 2.1 matched.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string[] $keys  Meta keys.
	 * @param string   $value 2.1 value.
	 *
	 * @return array Meta query.
	 */
	private function like( array $keys, string $value ) : array {

		$query = [ 'relation' => 'OR' ];
		foreach ( $keys as $key ) {
			foreach ( array_unique( [ $value, str_replace( '-', ' ', $value ) ] ) as $text ) {
				$query[] = [ 'key' => $key, 'value' => $text, 'compare' => 'LIKE' ];
			}
		}

		return $query;
	}

	/**
	 * A country or a spoken language: its ISO code in the snapshot list,
	 * or its English name in the 2.1 meta of a movie not enriched yet.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   `production_countries` or `spoken_languages`.
	 * @param string $value ISO code (2.1 maps names to codes), or a name.
	 * @param string $field Snapshot field holding the code.
	 * @param string $table `countries` or `languages` (`config/l10n.php`).
	 *
	 * @return array Meta query.
	 */
	private function listed( string $key, string $value, string $field, string $table ) : array {

		$code  = 'countries' === $table ? strtoupper( $value ) : strtolower( $value );
		$names = array_unique( [ $value, str_replace( '-', ' ', $value ) ] );
		foreach ( $this->english( $table ) as $list ) {
			if ( isset( $list[ $code ] ) ) {
				$names[] = (string) $list[ $code ];
			}
		}

		// `{"iso_3166_1":"US","name":…}`: the list entry, not a release
		// date or an image that also carries the code.
		$query = [
			'relation' => 'OR',
			[ 'key' => Post_Meta::key( 'snapshot' ), 'value' => sprintf( '"%s":"%s","name"', $field, $code ), 'compare' => 'LIKE' ],
		];
		foreach ( array_unique( $names ) as $name ) {
			$query[] = [ 'key' => "_wpmoly_movie_{$key}", 'value' => $name, 'compare' => 'LIKE' ];
		}

		return $query;
	}

	/**
	 * The English names of the ISO tables (`config/l10n.php`), short and
	 * standard: 2.1 stored TMDb's English names ("United States").
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $table `countries` or `languages`.
	 *
	 * @return array[] Lists of names by code.
	 */
	private function english( string $table ) : array {

		static $tables = null;
		if ( null === $tables ) {
			// The file read untranslated: config() would cache it so.
			$untranslated = static fn( $translation, $text, $domain ) => 'wpmovielibrary' === $domain ? $text : $translation;
			add_filter( 'gettext', $untranslated, PHP_INT_MAX, 3 );
			$tables = (array) require WPMOLY_PATH . 'config/l10n.php';
			remove_filter( 'gettext', $untranslated, PHP_INT_MAX );
		}

		return array_values( array_filter( (array) ( $tables[ $table ] ?? [] ), 'is_array' ) );
	}

	/**
	 * Query arguments of a 2.1 archive: filter, letter and sort.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $route    Route (see `route()`).
	 * @param bool  $defaults Sort as the 2.1 archive page settings say
	 *                        when the URL does not; otherwise the URL's
	 *                        sort only.
	 *
	 * @return array
	 */
	public function query_args( array $route, bool $defaults = true ) : array {

		$args = '' !== $route['key'] ? $this->filter( $route['key'], $route['value'] ) : [];

		if ( '' !== $route['letter'] ) {
			$args['wpmovielibrary_letter'] = $route['letter'];
		}

		if ( ! $defaults && '' === $route['orderby'] && '' === $route['order'] ) {
			return $args;
		}

		$legacy  = Legacy::get_instance();
		$orderby = '' !== $route['orderby'] ? $route['orderby'] : (string) $legacy->setting( 'movie-archives-movies-orderby' );
		$order   = '' !== $route['order'] ? $route['order'] : strtoupper( (string) $legacy->setting( 'movie-archives-movies-order' ) );
		$order   = 'DESC' === $order ? 'DESC' : 'ASC';

		$sorts = [
			'year'      => [ 'release_date', 'text' ],
			'date'      => [ 'release_date', 'text' ],
			'localdate' => [ 'local_release_date', 'text' ],
			'rating'    => [ 'rating', 'numeric' ],
		];
		if ( isset( $sorts[ $orderby ] ) ) {
			$args = Shortcodes::get_instance()->sort_by_meta( $args, $sorts[ $orderby ][0], $sorts[ $orderby ][1] );
		} elseif ( 'post_date' === $orderby ) {
			$args['orderby'] = 'date';
		} else {
			$args['orderby'] = 'title';
		}
		$args['order'] = $order;

		return $args;
	}

	/**
	 * Filter and sort the movie archive of a 2.1 URL without archive page.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Query $query Query.
	 */
	public function main_query( $query ) {

		if ( ! $query instanceof WP_Query || ! $query->is_main_query() || ! $this->route || $this->route['page'] ) {
			return;
		}

		foreach ( $this->query_args( $this->route, false ) as $name => $value ) {
			$query->set( $name, $value );
		}
		$columns = $this->route['columns'];
		$rows    = $this->route['rows'];
		if ( $columns && $rows ) {
			$query->set( 'posts_per_page', min( 8, $columns ) * min( 12, $rows ) );
		}
	}

	/**
	 * Movies whose title starts with a letter (`wpmovielibrary_letter`).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string   $where WHERE clause.
	 * @param WP_Query $query Query.
	 *
	 * @return string
	 */
	public function letter_where( $where, $query ) {

		$letter = $query instanceof WP_Query ? (string) $query->get( 'wpmovielibrary_letter' ) : '';
		if ( '' === $letter ) {
			return $where;
		}

		global $wpdb;

		return $where . $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s", $wpdb->esc_like( $letter ) . '%' );
	}

	/**
	 * Keep the 2.1 URL: WordPress would send an archive page's filtered
	 * URL to the page itself.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string|false $url Redirect URL.
	 *
	 * @return string|false
	 */
	public function redirect_canonical( $url ) {

		return $this->route ? false : $url;
	}

	/**
	 * The title of a filtered list, as 2.1 wrote it: "Movies by Rating:
	 * 3.5", then the letter.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $route Route (see `route()`).
	 *
	 * @return string Empty when the route has neither filter nor letter.
	 */
	public function title( array $route ) : string {

		$title = '';
		if ( '' !== $route['key'] ) {
			$formatter = Formatter::get_instance();
			$label     = $formatter->label( $route['key'] );
			$value     = $this->value_label( $route['key'], $route['value'] );
			/* translators: 1: meta or detail name, 2: meta or detail value */
			$title = sprintf( __( 'Movies by %1$s: %2$s', 'wpmovielibrary' ), $label, $value );
		}

		if ( '' !== $route['letter'] ) {
			/* translators: %s: letter */
			$letter = sprintf( __( 'Letter %s', 'wpmovielibrary' ), $route['letter'] );
			$title  = '' === $title ? $letter : $title . ' − ' . $letter;
		}

		return $title;
	}

	/**
	 * A 2.1 value as people read it: country and language names, term
	 * names, numbers.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   2.1 key.
	 * @param string $value 2.1 value.
	 *
	 * @return string
	 */
	private function value_label( string $key, string $value ) : string {

		$formatter = Formatter::get_instance();
		if ( 'production_countries' === $key && 2 === strlen( $value ) ) {
			return $formatter->country( strtoupper( $value ) );
		}
		if ( 'spoken_languages' === $key && 2 === strlen( $value ) ) {
			return $formatter->language( strtolower( $value ) );
		}
		if ( 'rating' === $key && is_numeric( $value ) ) {
			return number_format_i18n( (float) $value, 1 );
		}
		if ( isset( self::TAXONOMIES[ $key ] ) ) {
			$term = get_term_by( 'slug', sanitize_title( $value ), Taxonomies::name( self::TAXONOMIES[ $key ] ) );
			if ( $term ) {
				return $term->name;
			}
		}

		// Dates, numbers and intervals as they are (`2010-07`, `90-120`);
		// names from their slugs.
		if ( preg_match( '/^[0-9.\-]+$/', $value ) ) {
			return $value;
		}

		return ucwords( str_replace( '-', ' ', $value ) );
	}

	/**
	 * Title of the filtered movie archive.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $title Archive title.
	 *
	 * @return string
	 */
	public function archive_title( $title ) {

		if ( ! $this->route || $this->route['page'] || ! is_post_type_archive( 'movie' ) ) {
			return $title;
		}

		$own = $this->title( $this->route );

		return '' === $own ? $title : esc_html( $own );
	}

	/**
	 * Document title of a 2.1 archive URL.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string[] $parts Title parts.
	 *
	 * @return string[]
	 */
	public function document_title( $parts ) {

		if ( ! $this->route || ! $this->rewrites_title() ) {
			return $parts;
		}

		$own = $this->title( $this->route );
		if ( '' !== $own ) {
			$parts['title'] = $own;
		}
		if ( 1 < $this->route['paged'] ) {
			/* translators: %s: page number */
			$parts['page'] = sprintf( __( 'Page %s', 'wpmovielibrary' ), number_format_i18n( $this->route['paged'] ) );
		}

		return $parts;
	}

	/**
	 * Title of an archive page showing a filtered list, in the loop.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $title   Post title.
	 * @param int    $post_id Post ID.
	 *
	 * @return string
	 */
	public function page_title( $title, $post_id = 0 ) {

		if ( ! $this->route || ! $this->route['page'] || (int) $post_id !== $this->route['page'] || ! in_the_loop() || ! $this->rewrites_title() ) {
			return $title;
		}

		$own = $this->title( $this->route );

		return '' === $own ? $title : esc_html( $own );
	}

	/**
	 * Whether 2.1 rewrote the titles of this archive (`*-archives-title-rewrite`).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return bool
	 */
	private function rewrites_title() : bool {

		if ( ! $this->route['page'] ) {
			return true;
		}

		return (bool) Legacy::get_instance()->setting( 'movie' === $this->route['type'] ? 'movie-archives-title-rewrite' : 'tax-archives-title-rewrite' );
	}

	/**
	 * A 2.1 archive URL, as 2.1 built it (`WPMOLY_Utils::build_meta_permalink()`):
	 * `{base}{key}/{value}/{view}/{letter}/{columns:rows}/{orderby}/{order}/page/{n}`,
	 * or query arguments without pretty permalinks.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $args {
	 *     @type string $base    Base URL (archive page or movie archive).
	 *     @type string $key     2.1 key.
	 *     @type string $value   2.1 value.
	 *     @type string $view    View.
	 *     @type string $letter  Letter.
	 *     @type int    $columns Columns.
	 *     @type int    $rows    Rows.
	 *     @type int    $number  Terms per page.
	 *     @type string $orderby Sort.
	 *     @type string $order   Order.
	 *     @type int    $paged   Page.
	 * }
	 *
	 * @return string
	 */
	public function url( array $args ) : string {

		$args = wp_parse_args( $args, [ 'base' => '', 'key' => '', 'value' => '', 'view' => '', 'letter' => '', 'columns' => 0, 'rows' => 0, 'number' => 0, 'orderby' => '', 'order' => '', 'paged' => 1 ] );
		$base = '' !== $args['base'] ? $args['base'] : (string) get_post_type_archive_link( 'movie' );

		if ( ! get_option( 'permalink_structure' ) ) {
			$query = array_filter( [
				'meta'    => '' !== $args['key'] && '' !== $args['value'] ? $args['key'] : '',
				'value'   => '' !== $args['key'] ? $args['value'] : '',
				'view'    => $args['view'],
				'letter'  => $args['letter'],
				'columns' => $args['columns'],
				'rows'    => $args['rows'],
				'number'  => $args['number'],
				'orderby' => $args['orderby'],
				'order'   => $args['order'],
				'paged'   => 1 < $args['paged'] ? $args['paged'] : '',
			] );

			return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $query ) ), $base );
		}

		$parts = [];
		if ( '' !== $args['key'] && '' !== $args['value'] ) {
			$parts[] = $this->key_slug( $args['key'] );
			$parts[] = $this->value_slug( $args['key'], $args['value'] );
		}

		$sorting = [];
		if ( '' !== $args['letter'] ) {
			$sorting[] = $args['letter'];
		}
		if ( $args['columns'] && $args['rows'] ) {
			$sorting[] = (int) $args['columns'] . ':' . (int) $args['rows'];
		} elseif ( $args['number'] ) {
			$sorting[] = (int) $args['number'];
		}
		if ( '' !== $args['orderby'] ) {
			$sorting[] = $args['orderby'];
		}
		if ( '' !== $args['order'] ) {
			$sorting[] = $args['order'];
		}
		if ( 1 < $args['paged'] ) {
			$sorting[] = 'page/' . (int) $args['paged'];
		}

		if ( $sorting || '' !== $args['view'] ) {
			$parts[] = $this->view_slug( '' !== $args['view'] ? $args['view'] : 'grid' );
			$parts   = array_merge( $parts, $sorting );
		}

		return trailingslashit( $base ) . implode( '/', array_map( 'strval', $parts ) );
	}

	/**
	 * The URL slug of a 2.1 key on this site.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key 2.1 key.
	 *
	 * @return string
	 */
	private function key_slug( string $key ) : string {

		$rules = get_option( 'wpmoly_l10n_rewrite_rules' );
		$group = isset( self::DETAILS[ $key ] ) ? 'detail' : 'meta';
		if ( is_array( $rules ) && ! empty( $rules[ $group ][ $key ] ) ) {
			return (string) $rules[ $group ][ $key ];
		}

		return self::DETAILS[ $key ] ?? self::META[ $key ] ?? $key;
	}

	/**
	 * The URL slug of a 2.1 value on this site (the map, read backwards).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   2.1 key.
	 * @param string $value 2.1 value.
	 *
	 * @return string
	 */
	private function value_slug( string $key, string $value ) : string {

		if ( 'rating' === $key ) {
			return number_format( (float) $value, 1, '.', '' );
		}

		$slug = array_search( $value, $this->map(), true );

		return false === $slug ? sanitize_title( $value ) : (string) $slug;
	}
}
