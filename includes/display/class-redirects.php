<?php
/**
 * Define the 2.1 URL redirects.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Display;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Registrars\Taxonomies;
use WPMovieLibrary\Settings;

/**
 * Redirects for the 2.1 URLs 3.0 does not serve itself: a key held by a
 * taxonomy under the movie base (`/movies/genres/drama/`) leads to the
 * term's archive (301); what `Legacy_Archives` cannot read either leads
 * to the movie archive (302). Filtered and sorted archives, under the
 * movie base or the archive pages, are served by `Legacy_Archives`.
 *
 * Only requests that would end in a 404 are redirected: what 3.0 serves
 * itself (`/movies/media/dvd/` details archives) is left alone.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Redirects {

	/**
	 * 2.1 keys holding a taxonomy: key → 3.0 taxonomy key.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const TAXONOMIES = [
		'director'   => 'director',
		'cast'       => 'actor',
		'actors'     => 'actor',
		'actor'      => 'actor',
		'genres'     => 'genre',
		'genre'      => 'genre',
		'collection' => 'collection',
		'status'     => 'status',
		'media'      => 'media',
		'format'     => 'format',
		'language'   => 'language',
		'subtitles'  => 'subtitles',
	];

	/**
	 * Whether the last target found is the exact 3.0 equivalent of the
	 * 2.1 URL (301), not a fallback to the movie archive (302).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var bool
	 */
	private bool $permanent = false;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Redirects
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
	 * @return Redirects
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

		add_action( 'template_redirect', [ $this, 'redirect' ], 5 );
	}

	/**
	 * Redirect a 404 that is a 2.1 URL.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function redirect() {

		if ( ! is_404() ) {
			return;
		}

		$path   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by sanitize_url()
		$target = $this->target( $path );
		if ( '' === $target ) {
			return;
		}

		// 301 only where the 2.1 URL has an exact 3.0 equivalent: the
		// movie archive standing in for a meta URL may change meaning later.
		wp_safe_redirect( $target, $this->permanent ? 301 : 302, 'wpMovieLibrary' );
		exit;
	}

	/**
	 * Where a 2.1 URL leads in 3.0.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $path Request path.
	 *
	 * @return string URL, empty when the path is not a 2.1 URL.
	 */
	public function target( string $path ) : string {

		$this->permanent = false;

		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = trim( rawurldecode( $path ), '/' );
		if ( '' !== trim( $home, '/' ) && str_starts_with( $path, trim( $home, '/' ) . '/' ) ) {
			$path = substr( $path, strlen( trim( $home, '/' ) ) + 1 );
		}

		$parts = array_values( array_filter( explode( '/', strtolower( $path ) ), 'strlen' ) );
		if ( count( $parts ) < 2 ) {
			return '';
		}

		$archive = (string) get_post_type_archive_link( 'movie' );
		$bases   = array_unique( array_filter( [ (string) Settings::get_instance()->get( 'permalinks.movie' ), 'movies' ] ) );
		$pages   = $this->archive_pages();

		if ( ! in_array( $parts[0], $bases, true ) && ! in_array( $parts[0], $pages, true ) ) {
			return '';
		}

		$rest = array_slice( $parts, 1 );

		// Grid views of the archive: /movies/grid/…, /movies/list/…
		if ( in_array( $rest[0], [ 'grid', 'archives', 'list', $this->translated( 'grid' ), $this->translated( 'archives' ), $this->translated( 'list' ) ], true ) ) {
			$this->permanent = true;
			return $archive;
		}

		if ( count( $rest ) < 2 ) {
			return '';
		}

		$map   = $this->l10n();
		$key   = $map[ $rest[0] ] ?? str_replace( '-', '_', $rest[0] );
		$value = $map[ $rest[1] ] ?? $rest[1];

		// Only 2.1 keys: anything else under the movie base stays a 404.
		if ( ! isset( $map[ $rest[0] ] ) && ! isset( self::TAXONOMIES[ $key ] ) && ! Formatter::get_instance()->supports( $key ) && ! in_array( $key, [ 'rating', 'adult' ], true ) ) {
			return '';
		}

		if ( isset( self::TAXONOMIES[ $key ] ) ) {
			$taxonomy = Taxonomies::name( self::TAXONOMIES[ $key ] );
			$term     = get_term_by( 'slug', sanitize_title( $value ), $taxonomy );
			if ( ! $term && 'director' === $key ) {
				// 2.1 collections were filled with directors.
				$term = get_term_by( 'slug', sanitize_title( $value ), Taxonomies::name( 'collection' ) );
			}
			// A private detail (status) has no archive: the movies instead.
			if ( $term && is_taxonomy_viewable( $term->taxonomy ) ) {
				$link = get_term_link( $term );
				if ( ! is_wp_error( $link ) ) {
					$this->permanent = true;
					return $link;
				}
			}
		}

		return $archive;
	}

	/**
	 * 2.1's map of URL slugs (translated keys and values) to keys and
	 * values.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string[]
	 */
	private function l10n() : array {

		$map = get_option( 'wpmoly_l10n_rewrite', [] );

		return is_array( $map ) ? array_change_key_case( array_map( 'strval', $map ) ) : [];
	}

	/**
	 * A 2.1 view slug as 2.1 translated it.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $view View slug.
	 *
	 * @return string
	 */
	private function translated( string $view ) : string {

		$labels = [
			'grid'     => __( 'grid', 'wpmovielibrary' ),
			'archives' => __( 'archives', 'wpmovielibrary' ),
			'list'     => __( 'list', 'wpmovielibrary' ),
		];

		return sanitize_title( $labels[ $view ] ?? $view );
	}

	/**
	 * Slugs of the 2.1 archive pages, whose meta URLs
	 * (`/{page}/{key}/{value}/`) 3.0 no longer serves.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string[]
	 */
	private function archive_pages() : array {

		$slugs = [];
		foreach ( [ 'movie-archives', 'collection-archives', 'genre-archives', 'actor-archives' ] as $setting ) {
			$page = (int) Legacy::get_instance()->setting( $setting );
			if ( $page && get_post( $page ) ) {
				$slugs[] = get_post_field( 'post_name', $page );
			}
		}

		return array_filter( $slugs );
	}
}
