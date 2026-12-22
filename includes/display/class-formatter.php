<?php
/**
 * Define the movie formatter.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Post;
use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Migration\Migration;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\TMDb\Movie_Importer;

use function WPMovieLibrary\Support\Helpers\config;

/**
 * Movie values for display, by 2.1 meta key.
 *
 * Every key 2.1 shortcodes and widgets know (`title`, `runtime`, `genres`,
 * `cast`, `production_countries`, `media`…) resolves here, from where 3.0
 * keeps it: effective meta, taxonomies (genres, directors, actors,
 * collections, details) or the TMDb snapshot (companies, countries,
 * languages, crew). A movie without a snapshot (migrated, not enriched)
 * falls back to its 2.1 list meta, which the migration leaves in place.
 *
 * `items()` returns the raw values as a list of `name` (+ `url`); `html()`
 * and `text()` format them: dates in the site format, runtime as "2 h
 * 28 min", money in dollars (TMDb's currency), countries and languages in
 * the site language, the personal rating as stars.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Formatter {

	/**
	 * Keys read from effective meta.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const META = [ 'tmdb_id', 'imdb_id', 'title', 'original_title', 'tagline', 'overview', 'release_date', 'local_release_date', 'year', 'runtime', 'certification', 'budget', 'revenue', 'homepage', 'original_language', 'tmdb_rating', 'rating' ];

	/**
	 * Keys read from taxonomies: 2.1 key => 3.0 taxonomy key.
	 *
	 * @since 3.0.0
	 *
	 * @var array
	 */
	const TERMS = [
		'genres'     => 'genre',
		'genre'      => 'genre',
		'director'   => 'director',
		'directors'  => 'director',
		'cast'       => 'actor',
		'actors'     => 'actor',
		'collection' => 'collection',
		'status'     => 'status',
		'media'      => 'media',
		'format'     => 'format',
		'language'   => 'language',
		'subtitles'  => 'subtitles',
		'keywords'   => 'keyword',
	];

	/**
	 * Crew lists read from the snapshot: 2.1 key, then the 3.0 ones => TMDb
	 * jobs (those the snapshot keeps, `Movie_Importer::trim()`).
	 *
	 * @since 3.0.0
	 *
	 * @var array
	 */
	const CREW = [
		'producer'           => [ 'Producer' ],
		'photography'        => [ 'Director of Photography' ],
		'composer'           => [ 'Original Music Composer' ],
		'author'             => [ 'Novel', 'Story', 'Characters', 'Author' ],
		'writer'             => [ 'Screenplay', 'Writer' ],
		'executive_producer' => [ 'Executive Producer' ],
		'editor'             => [ 'Editor' ],
		'production_design'  => [ 'Production Design' ],
		'art_direction'      => [ 'Art Direction' ],
		'costume_design'     => [ 'Costume Design' ],
		// Not `casting`, 2.1's name for the actors.
		'casting_director'   => [ 'Casting' ],
	];

	/**
	 * Lists held as taxonomies, read from the snapshot (or the 2.1 meta) of
	 * movies whose terms were not filled yet.
	 *
	 * @since 3.0.0
	 *
	 * @var array
	 */
	const PRODUCTION = [
		'production_companies' => 'production_company',
		'production_countries' => 'production_country',
		'spoken_languages'     => 'spoken_language',
	];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Formatter
	 */
	private static $_instance = null;

	/**
	 * Snapshots already read, by post ID.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array
	 */
	private array $snapshots = [];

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
	 * @return Formatter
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
	 * The movie to display, as 2.1 shortcodes found it: by ID, else by
	 * title, else the current post. An unmigrated movie is migrated first,
	 * so the site never shows an empty card; in lists, only a few a request
	 * (`Migration::migrate_post()`), the others show their 2.1 lists until
	 * a batch reaches them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param mixed $id    Movie ID, or null.
	 * @param mixed $title Movie title, or null.
	 *
	 * @return WP_Post|null Null when there is no such movie, when the
	 *                      visitor cannot read it, or when it is
	 *                      password-protected and the password was not given.
	 */
	public function movie( $id = null, $title = null ) : ?WP_Post {

		$post = null;
		if ( is_numeric( $id ) && 0 < (int) $id ) {
			$post = get_post( (int) $id );
		} elseif ( is_string( $title ) && '' !== trim( $title ) ) {
			$found = get_posts( [
				'post_type'      => 'movie',
				'post_status'    => 'publish',
				'title'          => trim( $title ),
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			] );
			$post  = $found[0] ?? null;
		} else {
			$post = get_post();
		}

		if ( ! $post instanceof WP_Post || 'movie' !== $post->post_type ) {
			return null;
		}

		// Do not disclose unpublished movies.
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post->ID ) ) {
			return null;
		}

		// Nor password-protected ones until the password is given: the card
		// and the shortcodes would print what the content form hides.
		if ( post_password_required( $post ) ) {
			return null;
		}

		Migration::get_instance()->migrate_post( $post );

		return $post;
	}

	/**
	 * Whether a key is known.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key Key (2.1 meta key, detail or 3.0 meta key).
	 *
	 * @return bool
	 */
	public function supports( string $key ) : bool {

		return isset( $this->labels()[ $this->normalize( $key ) ] );
	}

	/**
	 * Label of a key, as 2.1 worded it.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key Key.
	 *
	 * @return string
	 */
	public function label( string $key ) : string {

		return $this->labels()[ $this->normalize( $key ) ] ?? $key;
	}

	/**
	 * Raw values of a key: a list of `name` and, for terms, `url`.
	 *
	 * Scalars are a one-item list (empty when the value is empty).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $key     Key.
	 *
	 * @return array[]
	 */
	public function items( int $post_id, string $key ) : array {

		$key = $this->normalize( $key );

		if ( in_array( $key, self::META, true ) ) {
			$value = get_post_meta( $post_id, Post_Meta::key( $key ), true );
			// 2.1 stored the overview and title in meta only; the post title
			// is the reference for the title.
			if ( 'title' === $key && '' === (string) $value ) {
				$value = get_the_title( $post_id );
			}
			return '' === (string) $value ? [] : [ [ 'name' => (string) $value ] ];
		}

		if ( isset( self::TERMS[ $key ] ) ) {
			return $this->terms( $post_id, self::TERMS[ $key ] );
		}

		if ( isset( self::PRODUCTION[ $key ] ) ) {
			$taxonomy = self::PRODUCTION[ $key ];
			$terms    = $this->terms( $post_id, $taxonomy );
			if ( $terms || isset( $this->snapshot( $post_id )['_fetched']['values']['terms'][ $taxonomy ] ) ) {
				return $terms;
			}
		}

		if ( isset( self::CREW[ $key ] ) || isset( self::PRODUCTION[ $key ] ) ) {
			return $this->snapshot_list( $post_id, $key );
		}

		return [];
	}

	/**
	 * A key formatted as escaped HTML.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $key     Key.
	 * @param array  $args {
	 *     @type bool   $links Link terms to their archives. Default true.
	 *     @type int    $count Most list items, 0 = all. Default 0.
	 *     @type string $date_format Date format, default the site's.
	 * }
	 *
	 * @return string Empty when the movie has no value.
	 */
	public function html( int $post_id, string $key, array $args = [] ) : string {

		$key   = $this->normalize( $key );
		$args  = wp_parse_args( $args, [ 'links' => true, 'count' => 0, 'date_format' => '' ] );
		$items = $this->items( $post_id, $key );
		if ( ! $items ) {
			return '';
		}

		if ( 0 < (int) $args['count'] ) {
			$items = array_slice( $items, 0, (int) $args['count'] );
		}

		$value = (string) $items[0]['name'];
		$link  = $args['links'] && $this->meta_links();

		switch ( $key ) {
			case 'release_date':
			case 'local_release_date':
				$date = esc_html( $this->date( $value, (string) $args['date_format'] ) );
				// 2.1 linked a year to the year, a date to the day.
				return $link ? $this->meta_link( $key, preg_match( '/^[0-9]{4}$/', wp_strip_all_tags( $date ) ) ? substr( $value, 0, 4 ) : $value, $date ) : $date;
			case 'certification':
				return $link ? $this->meta_link( $key, $value, esc_html( $value ) ) : esc_html( $value );
			case 'runtime':
				return esc_html( $this->runtime( (int) $value ) );
			case 'budget':
			case 'revenue':
				return esc_html( $this->money( (int) $value ) );
			case 'original_language':
				return esc_html( $this->language( $value ) );
			case 'tmdb_rating':
				/* translators: %s: TMDb rating out of 10 */
				return esc_html( sprintf( __( '%s/10', 'wpmovielibrary' ), number_format_i18n( (float) $value, 1 ) ) );
			case 'rating':
				return $this->stars( (float) $value );
			case 'imdb_id':
				return sprintf( '<a href="%s" rel="noopener">%s</a>', esc_url( 'https://www.imdb.com/title/' . rawurlencode( $value ) . '/' ), esc_html( $value ) );
			case 'homepage':
				return sprintf( '<a href="%s" rel="noopener">%s</a>', esc_url( $value ), esc_html( wp_parse_url( $value, PHP_URL_HOST ) ?: $value ) );
			case 'overview':
				return wp_kses_post( wpautop( $value ) );
		}

		$codes = array_column( $items, 'name' );
		if ( 'production_countries' === $key ) {
			$items = array_map( fn( $item ) => [ 'name' => $this->country( $item['name'] ) ] + $item, $items );
		} elseif ( 'spoken_languages' === $key ) {
			$items = array_map( fn( $item ) => [ 'name' => $this->language( $item['name'] ) ] + $item, $items );
		}

		// 2.1 linked these lists to their filtered archives.
		$linked = $link && in_array( $key, [ 'production_countries', 'spoken_languages', 'production_companies', 'producer', 'composer', 'author', 'photography' ], true );

		$parts = [];
		foreach ( $items as $i => $item ) {
			$name = esc_html( $item['name'] );
			if ( $args['links'] && ! empty( $item['url'] ) ) {
				$parts[] = sprintf( '<a href="%s">%s</a>', esc_url( $item['url'] ), $name );
			} elseif ( $linked ) {
				$parts[] = $this->meta_link( $key, (string) ( $codes[ $i ] ?? $item['name'] ), $name );
			} else {
				$parts[] = $name;
			}
		}

		return implode( esc_html_x( ', ', 'list separator', 'wpmovielibrary' ), $parts );
	}

	/**
	 * Whether meta link to their 2.1 filtered archives here: on a 2.1
	 * site, as its `meta-links` setting said (everywhere, single movies
	 * only — the 2.1 default — or nowhere).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return bool
	 */
	private function meta_links() : bool {

		if ( ! Legacy_Archives::get_instance()->enabled() ) {
			return false;
		}

		$setting = (string) Legacy::get_instance()->setting( 'meta-links' );

		/**
		 * Filters whether movie meta link to their 2.1 filtered archives
		 * (2.1 sites only).
		 *
		 * @since 3.0.0
		 *
		 * @param bool   $links   Link them.
		 * @param string $setting The 2.1 setting: `everywhere`, `posts_only` or `nowhere`.
		 */
		return (bool) apply_filters( 'wpmovielibrary/display/meta_links', 'everywhere' === $setting || ( 'posts_only' === $setting && is_single() ), $setting );
	}

	/**
	 * A meta value linked to its 2.1 filtered archive.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   Key.
	 * @param string $value Raw value (ISO code, name, date).
	 * @param string $html  Escaped text of the link.
	 *
	 * @return string
	 */
	private function meta_link( string $key, string $value, string $html ) : string {

		$url = Legacy_Archives::get_instance()->url( [ 'key' => $key, 'value' => $value ] );

		return sprintf( '<a href="%s">%s</a>', esc_url( $url ), $html );
	}

	/**
	 * A key formatted as plain text.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $key     Key.
	 * @param array  $args    See html().
	 *
	 * @return string
	 */
	public function text( int $post_id, string $key, array $args = [] ) : string {

		$key = $this->normalize( $key );
		if ( 'rating' === $key ) {
			$rating = (float) get_post_meta( $post_id, Post_Meta::key( 'rating' ), true );
			if ( $rating && 10 === $this->rating_scale() ) {
				/* translators: %s: TMDb rating out of 10 */
				return sprintf( __( '%s/10', 'wpmovielibrary' ), number_format_i18n( $rating * 2 ) );
			}
			/* translators: %s: rating out of 5 */
			return $rating ? sprintf( __( '%s/5', 'wpmovielibrary' ), number_format_i18n( $rating, 1 ) ) : '';
		}

		return trim( html_entity_decode( wp_strip_all_tags( $this->html( $post_id, $key, [ 'links' => false ] + $args ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * A date in the site's format.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $date   Y-m-d date.
	 * @param string $format PHP date format, default the site's.
	 *
	 * @return string
	 */
	public function date( string $date, string $format = '' ) : string {

		$timestamp = strtotime( $date . ' 12:00:00' );
		$formatted = $timestamp ? date_i18n( $format ?: get_option( 'date_format' ), $timestamp ) : $date;

		/**
		 * Filters a formatted release date.
		 *
		 * @since 3.0.0
		 *
		 * @param string $formatted Formatted date.
		 * @param string $date      Y-m-d date.
		 */
		return (string) apply_filters( 'wpmovielibrary/format/release_date', $formatted, $date );
	}

	/**
	 * A runtime as "2 h 28 min".
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $minutes Runtime in minutes.
	 *
	 * @return string
	 */
	public function runtime( int $minutes ) : string {

		$formatted = 60 <= $minutes
			/* translators: 1: hours, 2: minutes */
			? sprintf( __( '%1$d h %2$02d min', 'wpmovielibrary' ), intdiv( $minutes, 60 ), $minutes % 60 )
			/* translators: %d: minutes */
			: sprintf( __( '%d min', 'wpmovielibrary' ), $minutes );

		/**
		 * Filters a formatted runtime.
		 *
		 * @since 3.0.0
		 *
		 * @param string $formatted Formatted runtime.
		 * @param int    $minutes   Runtime in minutes.
		 */
		return (string) apply_filters( 'wpmovielibrary/format/runtime', $formatted, $minutes );
	}

	/**
	 * An amount in US dollars, TMDb's currency.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $amount Amount.
	 *
	 * @return string
	 */
	public function money( int $amount ) : string {

		/* translators: %s: amount of US dollars */
		return sprintf( __( '$%s', 'wpmovielibrary' ), number_format_i18n( $amount ) );
	}

	/**
	 * A language name in the site language, from an ISO 639-1 code (or a
	 * 2.1 name, returned as is).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $code Language code.
	 *
	 * @return string
	 */
	public function language( string $code ) : string {

		$name = $code;
		if ( preg_match( '/^[a-z]{2,3}$/', $code ) ) {
			$l10n = (array) config( 'l10n', [] );
			$name = $l10n['languages']['supported'][ $code ] ?? '';
			if ( '' === $name && class_exists( 'Locale' ) ) {
				$name = (string) \Locale::getDisplayLanguage( $code, determine_locale() );
			}
			$name = $name ?: ( $l10n['languages']['standard'][ $code ] ?? $code );
		}

		/**
		 * Filters a language name.
		 *
		 * @since 3.0.0
		 *
		 * @param string $name Language name.
		 * @param string $code Language code.
		 */
		return (string) apply_filters( 'wpmovielibrary/format/language', $name, $code );
	}

	/**
	 * A country name in the site language, from an ISO 3166-1 code (or a
	 * 2.1 name, returned as is).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $code Country code.
	 *
	 * @return string
	 */
	public function country( string $code ) : string {

		$name = $code;
		if ( preg_match( '/^[A-Z]{2}$/', $code ) ) {
			$l10n = (array) config( 'l10n', [] );
			$name = $l10n['countries']['supported'][ $code ] ?? '';
			if ( '' === $name && class_exists( 'Locale' ) ) {
				$name = (string) \Locale::getDisplayRegion( '-' . $code, determine_locale() );
			}
			$name = $name ?: ( $l10n['countries']['standard'][ $code ] ?? $code );
		}

		/**
		 * Filters a country name.
		 *
		 * @since 3.0.0
		 *
		 * @param string $name Country name.
		 * @param string $code Country code.
		 */
		return (string) apply_filters( 'wpmovielibrary/format/country', $name, $code );
	}

	/**
	 * The 2.1 rating labels, by rating (2.1 wordings, so its translations
	 * apply).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string[]
	 */
	public function rating_labels() : array {

		return [
			'0.0' => __( 'Not rated', 'wpmovielibrary' ),
			'0.5' => __( 'Junk', 'wpmovielibrary' ),
			'1.0' => __( 'Very bad', 'wpmovielibrary' ),
			'1.5' => __( 'Bad', 'wpmovielibrary' ),
			'2.0' => __( 'Not that bad', 'wpmovielibrary' ),
			'2.5' => __( 'Average', 'wpmovielibrary' ),
			'3.0' => __( 'Not bad', 'wpmovielibrary' ),
			'3.5' => __( 'Good', 'wpmovielibrary' ),
			'4.0' => __( 'Very good', 'wpmovielibrary' ),
			'4.5' => __( 'Excellent', 'wpmovielibrary' ),
			'5.0' => __( 'Masterpiece', 'wpmovielibrary' ),
		];
	}

	/**
	 * The scale personal ratings are shown on: 5, or 10 on a 2.1 site
	 * that showed them out of 10 (2.1 `format-rating`). Ratings are
	 * stored out of 5 either way.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return int 5 or 10.
	 */
	public function rating_scale() : int {

		$scale = 10 === (int) Legacy::get_instance()->setting( 'format-rating' ) && false !== get_option( Legacy::SETTINGS ) ? 10 : 5;

		/**
		 * Filters the scale personal ratings are shown on.
		 *
		 * @since 3.0.0
		 *
		 * @param int $scale 5 or 10.
		 */
		return 10 === (int) apply_filters( 'wpmovielibrary/format/rating_scale', $scale ) ? 10 : 5;
	}

	/**
	 * The personal rating as five stars (halves included), with its value
	 * for screen readers.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param float $rating Rating, 0–5.
	 *
	 * @return string HTML.
	 */
	public function stars( float $rating ) : string {

		$rating = max( 0, min( 5, round( $rating * 2 ) / 2 ) );
		$stars  = '';
		if ( 10 === $this->rating_scale() ) {
			// As 2.1 out of 10: ten whole stars.
			for ( $i = 1; $i <= 10; $i++ ) {
				$stars .= '<span class="wpmovielibrary-star is-' . ( $rating * 2 >= $i ? 'full' : 'empty' ) . '" aria-hidden="true"></span>';
			}
			/* translators: %s: rating out of 10 */
			$label = sprintf( __( 'Rated %s out of 10', 'wpmovielibrary' ), number_format_i18n( $rating * 2 ) );
		} else {
			for ( $i = 1; $i <= 5; $i++ ) {
				$state  = $rating >= $i ? 'full' : ( $rating >= $i - 0.5 ? 'half' : 'empty' );
				$stars .= '<span class="wpmovielibrary-star is-' . $state . '" aria-hidden="true"></span>';
			}
			/* translators: %s: rating out of 5 */
			$label = sprintf( __( 'Rated %s out of 5', 'wpmovielibrary' ), number_format_i18n( $rating, 1 ) );
		}

		$formatted = '<span class="wpmovielibrary-stars is-out-of-' . $this->rating_scale() . '" title="' . esc_attr( $label ) . '">' . $stars . '<span class="screen-reader-text">' . esc_html( $label ) . '</span></span>';

		/**
		 * Filters the personal rating HTML.
		 *
		 * @since 3.0.0
		 *
		 * @param string $formatted Stars HTML.
		 * @param float  $rating    Rating, 0–5.
		 */
		return (string) apply_filters( 'wpmovielibrary/format/rating', $formatted, $rating );
	}

	/**
	 * Cast from the snapshot (name, character, actor archive), or the actor
	 * terms of a movie without a snapshot.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 * @param int $count   Most people, 0 = all.
	 *
	 * @return array[] `name`, `character`, `url`.
	 */
	public function cast( int $post_id, int $count = 0 ) : array {

		$terms    = $this->terms( $post_id, 'actor' );
		$snapshot = $this->snapshot( $post_id );
		if ( empty( $snapshot['credits']['cast'] ) ) {
			return $count ? array_slice( $terms, 0, $count ) : $terms;
		}

		// Link the people the movie has as actor terms (by TMDb id, else name).
		$urls = [];
		foreach ( $terms as $term ) {
			$urls[ 'id:' . $term['tmdb_id'] ] = $term['url'];
			$urls[ 'name:' . $term['name'] ]  = $term['url'];
		}

		$cast = [];
		foreach ( (array) $snapshot['credits']['cast'] as $person ) {
			$name   = (string) ( $person['name'] ?? '' );
			$cast[] = [
				'name'      => $name,
				'character' => (string) ( $person['character'] ?? '' ),
				'url'       => $urls[ 'id:' . (int) ( $person['id'] ?? 0 ) ] ?? ( $urls[ 'name:' . $name ] ?? '' ),
			];
		}

		return $count ? array_slice( $cast, 0, $count ) : $cast;
	}

	/**
	 * The movie's snapshot, read once per request.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Movie post ID.
	 *
	 * @return array
	 */
	public function snapshot( int $post_id ) : array {

		if ( ! isset( $this->snapshots[ $post_id ] ) ) {
			$this->snapshots[ $post_id ] = Movie_Importer::get_instance()->snapshot( $post_id );
		}

		return $this->snapshots[ $post_id ];
	}

	/**
	 * Terms of a movie, in their order, with their archive link.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $key     Taxonomy key.
	 *
	 * @return array[] `name`, `url`, `tmdb_id`.
	 */
	private function terms( int $post_id, string $key ) : array {

		// From the object term cache, primed for a whole list by WP_Query;
		// actors keep their billing order (the taxonomy's `args`).
		$taxonomy = Taxonomies::name( $key );
		$terms    = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return [];
		}
		update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );

		$public = is_taxonomy_viewable( $taxonomy );
		$items  = [];
		foreach ( $terms as $term ) {
			$link    = $public ? get_term_link( $term ) : '';
			$items[] = [
				'name'    => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				'url'     => is_wp_error( $link ) ? '' : (string) $link,
				'tmdb_id' => (int) get_term_meta( $term->term_id, Post_Meta::PREFIX . 'tmdb_id', true ),
			];
		}

		return $items;
	}

	/**
	 * A list from the snapshot, or from the 2.1 meta when the movie has no
	 * snapshot.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $key     2.1 key.
	 *
	 * @return array[] `name` (country and language codes from the snapshot).
	 */
	private function snapshot_list( int $post_id, string $key ) : array {

		$snapshot = $this->snapshot( $post_id );
		if ( ! $snapshot ) {
			$legacy = (string) get_post_meta( $post_id, '_wpmoly_movie_' . $key, true );
			$names  = array_filter( array_map( 'trim', explode( ',', html_entity_decode( $legacy, ENT_QUOTES, 'UTF-8' ) ) ) );
			return array_values( array_map( fn( $name ) => [ 'name' => $name ], $names ) );
		}

		$names = [];
		if ( isset( self::CREW[ $key ] ) ) {
			foreach ( (array) ( $snapshot['credits']['crew'] ?? [] ) as $person ) {
				if ( in_array( $person['job'] ?? '', self::CREW[ $key ], true ) ) {
					$names[] = (string) $person['name'];
				}
			}
		} else {
			$field = [ 'production_companies' => 'name', 'production_countries' => 'iso_3166_1', 'spoken_languages' => 'iso_639_1' ][ $key ];
			foreach ( (array) ( $snapshot[ $key ] ?? [] ) as $entry ) {
				$names[] = (string) ( $entry[ $field ] ?? '' );
			}
		}

		return array_values( array_map( fn( $name ) => [ 'name' => $name ], array_unique( array_filter( $names ) ) ) );
	}

	/**
	 * 3.0 spelling of a key: 2.1 aliases and `meta`-less names.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key Key.
	 *
	 * @return string
	 */
	private function normalize( string $key ) : string {

		$key     = strtolower( trim( $key ) );
		$aliases = [
			'date'         => 'release_date',
			'local_date'   => 'local_release_date',
			'companies'    => 'production_companies',
			'production'   => 'production_companies',
			'countries'    => 'production_countries',
			'country'      => 'production_countries',
			'languages'    => 'spoken_languages',
			'casting'      => 'cast',
			'keyword'      => 'keywords',
			'directors'    => 'director',
			'genre'        => 'genres',
			'actors'       => 'cast',
			'writers'      => 'writer',
			'producers'    => 'producer',
			'composers'    => 'composer',
			'musician'     => 'composer',
			'resume'       => 'overview',
			'lang'         => 'spoken_languages',
		];

		return $aliases[ $key ] ?? $key;
	}

	/**
	 * Labels by key, 2.1 wordings.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return array
	 */
	private function labels() : array {

		return [
			'tmdb_id'              => __( 'TMDb ID', 'wpmovielibrary' ),
			'imdb_id'              => __( 'IMDb Id', 'wpmovielibrary' ),
			'title'                => __( 'Title', 'wpmovielibrary' ),
			'original_title'       => __( 'Original Title', 'wpmovielibrary' ),
			'tagline'              => __( 'Tagline', 'wpmovielibrary' ),
			'overview'             => __( 'Overview', 'wpmovielibrary' ),
			'release_date'         => __( 'Release Date', 'wpmovielibrary' ),
			'local_release_date'   => __( 'Local Release Date', 'wpmovielibrary' ),
			'year'                 => __( 'Year', 'wpmovielibrary' ),
			'runtime'              => __( 'Runtime', 'wpmovielibrary' ),
			'certification'        => __( 'Certification', 'wpmovielibrary' ),
			'budget'               => __( 'Budget', 'wpmovielibrary' ),
			'revenue'              => __( 'Revenue', 'wpmovielibrary' ),
			'homepage'             => __( 'Homepage', 'wpmovielibrary' ),
			'original_language'    => __( 'Original Language', 'wpmovielibrary' ),
			'tmdb_rating'          => __( 'TMDb Rating', 'wpmovielibrary' ),
			'rating'               => __( 'Rating', 'wpmovielibrary' ),
			'genres'               => __( 'Genres', 'wpmovielibrary' ),
			'director'             => __( 'Director', 'wpmovielibrary' ),
			'cast'                 => __( 'Actors', 'wpmovielibrary' ),
			'collection'           => __( 'Collections', 'wpmovielibrary' ),
			'status'               => __( 'Status', 'wpmovielibrary' ),
			'media'                => __( 'Media', 'wpmovielibrary' ),
			'format'               => __( 'Format', 'wpmovielibrary' ),
			'language'             => __( 'Language', 'wpmovielibrary' ),
			'subtitles'            => __( 'Subtitles', 'wpmovielibrary' ),
			'producer'             => __( 'Producer', 'wpmovielibrary' ),
			'photography'          => __( 'Director of Photography', 'wpmovielibrary' ),
			'composer'             => __( 'Original Music Composer', 'wpmovielibrary' ),
			'author'               => __( 'Author', 'wpmovielibrary' ),
			'writer'               => __( 'Writer', 'wpmovielibrary' ),
			'executive_producer'   => __( 'Executive producer', 'wpmovielibrary' ),
			'editor'               => __( 'Editor', 'wpmovielibrary' ),
			'production_design'    => __( 'Production design', 'wpmovielibrary' ),
			'art_direction'        => __( 'Art direction', 'wpmovielibrary' ),
			'costume_design'       => __( 'Costume design', 'wpmovielibrary' ),
			'casting_director'     => __( 'Casting', 'wpmovielibrary' ),
			'production_companies' => __( 'Production', 'wpmovielibrary' ),
			'production_countries' => __( 'Country', 'wpmovielibrary' ),
			'spoken_languages'     => __( 'Languages', 'wpmovielibrary' ),
			'keywords'             => __( 'Keywords', 'wpmovielibrary' ),
		];
	}
}
