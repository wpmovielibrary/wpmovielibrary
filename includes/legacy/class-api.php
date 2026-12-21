<?php
/**
 * Define the 2.1 PHP API class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Legacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Query;
use WPMovieLibrary\Display\Formatter;
use WPMovieLibrary\Display\Legacy_Archives;
use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\Settings;

/**
 * What 2.1 offered themes, answered from 3.0 data.
 *
 * Themes and child themes written for 2.1 call its functions
 * (`wpmoly_get_movie_meta()`, `wpmoly_o()`…), its classes
 * (`WPMOLY_Movies::get_movie_meta()`) and apply its format filters
 * (`apply_filters( 'wpmoly_format_movie_director', $director )`). On a site
 * that ran 2.1, and while the `display.legacy_api` setting is on (the
 * default), `includes/legacy/` defines them again, as thin shims over this
 * class: values come in the shape 2.1 gave them (comma strings, detail
 * slugs, ratings as `"3.5"`), read from what 3.0 shows (effective meta,
 * terms, snapshot), so a movie edited in 3.0 shows its new values.
 *
 * Nothing is written: the 2.1 API was read-only for themes, and 3.0 never
 * writes a 2.1 key.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class API {

	/**
	 * 2.1 meta keys (`WPMOLY_Settings::get_supported_movie_meta()`).
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const META = [ 'tmdb_id', 'title', 'original_title', 'tagline', 'overview', 'release_date', 'local_release_date', 'runtime', 'production_companies', 'production_countries', 'spoken_languages', 'genres', 'director', 'producer', 'cast', 'photography', 'composer', 'author', 'writer', 'certification', 'budget', 'revenue', 'imdb_id', 'adult', 'homepage' ];

	/**
	 * 2.1 detail keys; those stored as lists.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const DETAILS = [ 'status', 'media', 'rating', 'language', 'subtitles', 'format' ];

	/**
	 * 2.1 details stored as lists (the others are single values).
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const LISTS = [ 'media', 'language', 'subtitles', 'format' ];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var API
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
	 * @return API
	 */
	public static function get_instance() {

		if ( ! is_object( self::$_instance ) ) {
			self::$_instance = new self;
			self::$_instance->init();
		}

		return self::$_instance;
	}

	/**
	 * Hook the 2.1 format filters.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function init() {

		$keys = array_merge( self::META, self::DETAILS, [ 'field', 'year', 'date', 'actors', 'languages', 'countries', 'production', 'editor' ] );
		foreach ( array_unique( $keys ) as $key ) {
			add_filter( "wpmoly_format_movie_{$key}", fn( $data, $format = null ) => $this->format( $key, $data, $format ), 10, 2 );
		}

		add_filter( 'wpmoly_movie_rating_stars', [ $this, 'stars' ], 10, 4 );
		add_filter( 'wpmoly_movie_meta_link', [ $this, 'meta_link' ], 10, 1 );
	}

	/**
	 * Whether the 2.1 API should be defined: on a site that ran 2.1, with
	 * the setting on.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @return bool
	 */
	public static function wanted() : bool {

		return false !== get_option( Legacy::SETTINGS ) && (bool) Settings::get_instance()->get( 'display.legacy_api' );
	}

	/**
	 * A movie's meta, as `WPMOLY_Movies::get_movie_meta()` returned it.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int|null $post_id Movie ID, the current post by default.
	 * @param string   $meta    A 2.1 meta or detail key, `data` (or `meta`)
	 *                          for every meta, `details` for every detail.
	 *
	 * @return mixed Strings for meta and single details, arrays of slugs
	 *               for list details, arrays of those for `data` and
	 *               `details`; false when the post is not a movie.
	 */
	public function meta( $post_id = null, $meta = 'data' ) {

		$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
		if ( ! $post_id || 'movie' !== get_post_type( $post_id ) ) {
			return false;
		}

		$meta = (string) $meta;
		if ( 'data' === $meta || 'meta' === $meta ) {
			$values = [
				'tmdb_id' => $this->value( $post_id, 'tmdb_id' ),
				'poster'  => (string) get_the_post_thumbnail_url( $post_id, 'full' ),
			];
			foreach ( self::META as $key ) {
				$values[ $key ] = $this->value( $post_id, $key );
			}
			return $values;
		}

		if ( 'details' === $meta ) {
			$values = [];
			foreach ( self::DETAILS as $key ) {
				$values[ $key ] = $this->value( $post_id, $key );
			}
			return $values;
		}

		return $this->value( $post_id, $meta );
	}

	/**
	 * One value, in its 2.1 shape.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie ID.
	 * @param string $key     2.1 key.
	 *
	 * @return string|string[]
	 */
	private function value( int $post_id, string $key ) {

		if ( 'rating' === $key ) {
			// 2.1 gave '' outside a movie and "0.0" for an unrated movie.
			if ( 'movie' !== get_post_type( $post_id ) ) {
				return '';
			}
			return number_format( (float) get_post_meta( $post_id, Post_Meta::key( 'rating' ), true ), 1, '.', '' );
		}

		if ( in_array( $key, self::DETAILS, true ) ) {
			$terms = get_the_terms( $post_id, Taxonomies::name( $key ) );
			$slugs = is_array( $terms ) ? wp_list_pluck( $terms, 'slug' ) : [];
			return in_array( $key, self::LISTS, true ) ? array_values( $slugs ) : (string) ( $slugs[0] ?? '' );
		}

		$formatter = Formatter::get_instance();
		if ( ! $formatter->supports( $key ) ) {
			// What 3.0 does not keep (adult): the 2.1 value, still there.
			return (string) get_post_meta( $post_id, "_wpmoly_movie_{$key}", true );
		}

		$names = array_map( 'strval', array_column( $formatter->items( $post_id, $key ), 'name' ) );
		if ( 'production_countries' === $key ) {
			$names = array_map( [ $formatter, 'country' ], $names );
		} elseif ( 'spoken_languages' === $key ) {
			$names = array_map( [ $formatter, 'language' ], $names );
		}

		return implode( ', ', $names );
	}

	/**
	 * Movies, as `WPMOLY_Movies::get_movies()` queried them: `number`,
	 * `offset`, `orderby`, `order`, `include`, `exclude`, `post_status`,
	 * `collection`, `genre`, `actor` (slugs), a detail key or `meta` with
	 * `meta_value`, and any WP_Query argument.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array|string|null $args Arguments.
	 *
	 * @return \WP_Post[]
	 */
	public function movies( $args = null ) : array {

		$args = wp_parse_args( $args, [
			'number'      => 5,
			'offset'      => 0,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'include'     => [],
			'exclude'     => [],
			'meta'        => null,
			'meta_value'  => null, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- the 2.1 argument name.
			'post_status' => 'publish',
		] );

		$query = [
			'post_type'           => 'movie',
			'post_status'         => $args['post_status'],
			'posts_per_page'      => (int) ( $args['numberposts'] ?? $args['number'] ),
			'offset'              => (int) $args['offset'],
			'orderby'             => $args['orderby'],
			'order'               => $args['order'],
			'ignore_sticky_posts' => true,
		];
		if ( ! empty( $args['include'] ) ) {
			$query['post__in'] = wp_parse_id_list( $args['include'] );
		}
		if ( ! empty( $args['exclude'] ) ) {
			$query['post__not_in'] = wp_parse_id_list( $args['exclude'] ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- the 2.1 argument.
		}

		$tax_query = [];
		foreach ( [ 'collection', 'genre', 'actor' ] as $key ) {
			if ( ! empty( $args[ $key ] ) ) {
				$tax_query[] = [ 'taxonomy' => Taxonomies::name( $key ), 'field' => 'slug', 'terms' => wp_parse_slug_list( $args[ $key ] ) ];
			}
		}
		if ( $tax_query ) {
			$query['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- the 2.1 arguments.
		}

		// 2.1 took `meta_value` with a detail key set, or with `meta`.
		if ( null !== $args['meta_value'] ) {
			$key = null;
			foreach ( self::DETAILS as $detail ) {
				if ( isset( $args[ $detail ] ) ) {
					$key = $detail;
				}
			}
			$key = $key ?? ( is_string( $args['meta'] ) ? $args['meta'] : null );
			if ( null !== $key ) {
				$query = array_merge_recursive( $query, Legacy_Archives::get_instance()->filter( $key, (string) $args['meta_value'] ) );
			}
		}

		foreach ( [ 'number', 'numberposts', 'include', 'exclude', 'meta', 'meta_value', 'collection', 'genre', 'actor' ] as $name ) {
			unset( $args[ $name ] );
		}
		foreach ( self::DETAILS as $detail ) {
			unset( $args[ $detail ] );
		}

		return ( new WP_Query() )->query( array_merge( $args, $query ) );
	}

	/**
	 * Movies by one meta or detail value, as `wpmoly_get_movies_by_meta()`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key   2.1 key.
	 * @param string $value Value.
	 *
	 * @return \WP_Post[]
	 */
	public function movies_by( $key, $value ) : array {

		return $this->movies( [ 'meta' => (string) $key, 'meta_value' => (string) $value ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- the 2.1 argument name.
	}

	/**
	 * A movie by its title, as `wpmoly_get_movie_by_title()`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $title  Title.
	 * @param string $output OBJECT, ARRAY_A or ARRAY_N.
	 *
	 * @return mixed The movie, null when none.
	 */
	public function movie_by_title( $title, $output = OBJECT ) {

		$movies = get_posts( [
			'post_type'      => 'movie',
			'title'          => (string) $title,
			'post_status'    => 'all',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'orderby'        => 'post_date ID',
			'order'          => 'ASC',
		] );

		return $movies ? get_post( $movies[0], $output ) : null;
	}

	/**
	 * A 2.1 setting, as `wpmoly_o()`: the stored value or 2.1's default.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $name    Setting, with or without its `wpmoly-` prefix.
	 * @param mixed  $default Value when 2.1 had none.
	 *
	 * @return mixed
	 */
	public function option( $name, $default = null ) {

		$name  = preg_replace( '/^wpmoly-/', '', (string) $name );
		$value = Legacy::get_instance()->setting( $name );

		return null === $value ? $default : $value;
	}

	/**
	 * A 2.1 value formatted as the 2.1 format filters returned it
	 * (`wpmoly_format_movie_{key}`): terms linked, dates, runtimes and
	 * amounts formatted, details named, empty values as a dash.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key    2.1 key, or an alias (`year`, `actors`…).
	 * @param mixed  $data   2.1 value: string, comma string or list.
	 * @param mixed  $format Date or time format, `raw`/`html` for details.
	 *
	 * @return string
	 */
	public function format( string $key, $data, $format = null ) : string {

		$aliases = [
			'actors'     => 'cast',
			'date'       => 'release_date',
			'languages'  => 'spoken_languages',
			'countries'  => 'production_countries',
			'production' => 'production_companies',
		];
		$key       = $aliases[ $key ] ?? $key;
		$formatter = Formatter::get_instance();

		if ( 'field' === $key ) {
			return $this->field( is_scalar( $data ) ? (string) $data : '' );
		}

		if ( 'rating' === $key ) {
			if ( ! is_scalar( $data ) || '' === (string) $data || 'raw' === $format ) {
				return is_scalar( $data ) ? esc_html( (string) $data ) : '';
			}
			return '<div class="wpmoly detail rating">' . $this->stars( $data ) . '</div>';
		}

		if ( in_array( $key, self::DETAILS, true ) ) {
			$names = [];
			foreach ( array_filter( array_map( 'strval', (array) $data ) ) as $slug ) {
				$term    = get_term_by( 'slug', $slug, Taxonomies::name( $key ) );
				$names[] = $term ? $term->name : $slug;
			}
			return $this->field( esc_html( implode( ', ', $names ) ) );
		}

		$value = is_array( $data ) ? implode( ', ', array_map( 'strval', $data ) ) : (string) $data;
		if ( '' === trim( $value ) ) {
			return $this->field( '' );
		}

		switch ( $key ) {
			case 'year':
				return esc_html( substr( $value, 0, 4 ) );
			case 'release_date':
			case 'local_release_date':
				return esc_html( $formatter->date( $value, is_string( $format ) ? $format : '' ) );
			case 'runtime':
				return esc_html( $formatter->runtime( (int) $value ) );
			case 'budget':
			case 'revenue':
				return 'raw' === $format ? esc_html( $value ) : esc_html( $formatter->money( (int) $value ) );
			case 'homepage':
				return sprintf( '<a href="%1$s" rel="noopener">%1$s</a>', esc_url( $value ) );
			case 'director':
				return $this->terms( $value, [ 'director', 'collection' ] );
			case 'genres':
				return $this->terms( $value, [ 'genre' ] );
			case 'cast':
				return $this->terms( $value, [ 'actor' ] );
		}

		return esc_html( $value );
	}

	/**
	 * A value, or 2.1's dash for an empty one.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $html Escaped HTML.
	 *
	 * @return string
	 */
	private function field( string $html ) : string {

		return '' === trim( $html ) ? '&mdash;' : $html;
	}

	/**
	 * Names linked to their terms, as 2.1 linked directors, genres and
	 * actors.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string   $value Comma string of names.
	 * @param string[] $keys  Taxonomy keys to look the names up in, in order.
	 *
	 * @return string
	 */
	private function terms( string $value, array $keys ) : string {

		$parts = [];
		foreach ( array_filter( array_map( 'trim', explode( ',', $value ) ) ) as $name ) {
			$link = '';
			foreach ( $keys as $key ) {
				$term = get_term_by( 'name', $name, Taxonomies::name( $key ) );
				$url  = $term ? get_term_link( $term ) : '';
				if ( $url && ! is_wp_error( $url ) ) {
					$link = $url;
					break;
				}
			}
			$parts[] = '' === $link ? esc_html( $name ) : sprintf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $name ) );
		}

		return implode( ', ', $parts );
	}

	/**
	 * Rating stars, as the `wpmoly_movie_rating_stars` filter returned
	 * them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param mixed $rating        Rating, 0–5.
	 * @param mixed $post_id       Unused (2.1 put it in an id attribute).
	 * @param mixed $base          Unused (the site's scale applies).
	 * @param mixed $include_empty Stars for a movie without rating.
	 *
	 * @return string
	 */
	public function stars( $rating, $post_id = null, $base = null, $include_empty = false ) : string {

		$rating = (float) $rating;
		if ( 0.0 === $rating && true !== $include_empty ) {
			return '<div class="not-rated"><small><em>' . esc_html__( 'Not rated yet!', 'wpmovielibrary' ) . '</em></small></div>';
		}

		return Formatter::get_instance()->stars( $rating );
	}

	/**
	 * A meta value linked to its 2.1 filtered archive, as the
	 * `wpmoly_movie_meta_link` filter returned it.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $args `key`, `value`, `text`, `title`.
	 *
	 * @return string
	 */
	public function meta_link( $args ) : string {

		$args = wp_parse_args( (array) $args, [ 'key' => null, 'value' => null, 'text' => null, 'title' => null ] );
		$text = (string) ( $args['text'] ?? $args['value'] ?? '' );
		if ( null === $args['key'] || '' === (string) $args['value'] ) {
			return esc_html( $text );
		}

		$links = [];
		foreach ( array_map( 'trim', explode( ',', (string) $args['value'] ) ) as $value ) {
			$url     = Legacy_Archives::get_instance()->url( [ 'key' => (string) $args['key'], 'value' => $value ] );
			$links[] = sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( null === $args['text'] ? $value : $text ) );
		}

		return implode( ', ', $links );
	}

	/**
	 * 2.1 meta or details with their labels, as
	 * `WPMOLY_Settings::get_supported_movie_meta()` and `…_details()`
	 * listed them (`title` only).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $group `meta` or `details`.
	 *
	 * @return array[] Key → [ `title` ].
	 */
	public function supported( string $group ) : array {

		$formatter = Formatter::get_instance();
		$keys      = 'details' === $group ? self::DETAILS : self::META;
		$supported = [];
		foreach ( $keys as $key ) {
			$supported[ $key ] = [ 'title' => $formatter->label( $key ) ];
		}

		return $supported;
	}

	/**
	 * The values of a 2.1 detail, slug → name, as
	 * `WPMOLY_Settings::get_available_movie_{detail}()` listed them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $detail Detail key.
	 *
	 * @return string[]
	 */
	public function available( string $detail ) : array {

		if ( 'rating' === $detail ) {
			return Formatter::get_instance()->rating_labels();
		}

		if ( ! in_array( $detail, self::DETAILS, true ) ) {
			return [];
		}

		$terms = get_terms( [ 'taxonomy' => Taxonomies::name( $detail ), 'hide_empty' => false ] );

		return is_array( $terms ) ? wp_list_pluck( $terms, 'name', 'slug' ) : [];
	}
}
