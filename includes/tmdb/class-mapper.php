<?php
/**
 * Define the TMDb data mapper class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\TMDb;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Display\Formatter;
use WPMovieLibrary\Settings;

/**
 * Translate raw TMDb responses into the plugin's data model.
 *
 * Pure transformation, no side effects: the same normalized shape is returned
 * by the REST details route (preview) and written by `Movie_Importer`
 * (import), so both always agree.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Mapper {

	/**
	 * TMDb release type for theatrical releases.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const RELEASE_TYPE_THEATRICAL = 3;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Mapper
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
	 * @return Mapper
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
	 * Normalize a TMDb search response.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $response Raw `/search/movie` response.
	 *
	 * @return array {
	 *     @type int   $page          Current page.
	 *     @type int   $total_pages   Number of pages.
	 *     @type int   $total_results Number of results.
	 *     @type array $results       Results, each with `tmdb_id`, `title`,
	 *                                `original_title`, `year`, `release_date`,
	 *                                `overview`, `poster_path`, `backdrop_path`
	 *                                and `tmdb_rating`.
	 * }
	 */
	public function search_results( array $response ) : array {

		$results = [];
		foreach ( (array) ( $response['results'] ?? [] ) as $movie ) {
			$release_date = (string) ( $movie['release_date'] ?? '' );
			$results[] = [
				'tmdb_id'        => (int) ( $movie['id'] ?? 0 ),
				'title'          => (string) ( $movie['title'] ?? '' ),
				'original_title' => (string) ( $movie['original_title'] ?? '' ),
				'year'           => $this->year( $release_date ),
				'release_date'   => $release_date,
				'overview'       => (string) ( $movie['overview'] ?? '' ),
				'poster_path'    => (string) ( $movie['poster_path'] ?? '' ),
				'backdrop_path'  => (string) ( $movie['backdrop_path'] ?? '' ),
				'tmdb_rating'    => (float) ( $movie['vote_average'] ?? 0 ),
			];
		}

		return [
			'page'          => (int) ( $response['page'] ?? 1 ),
			'total_pages'   => (int) ( $response['total_pages'] ?? 0 ),
			'total_results' => (int) ( $response['total_results'] ?? 0 ),
			'results'       => $results,
		];
	}

	/**
	 * Normalize a TMDb movie details response.
	 *
	 * Meta keys are unprefixed, matching `config/post-meta.php`; taxonomy keys
	 * are unprefixed, matching `config/taxonomies.php`.
	 *
	 * Collections are the user's own and are never filled from TMDb
	 * (`docs/data-model-3.0.md`, 3.4).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * Actors are limited to the first 20 in billing order; the
	 * `wpmovielibrary/import/actor_limit` filter changes that (0 = no limit).
	 *
	 * @param array $movie Raw `/movie/{id}` response, with `credits` and
	 *                     `release_dates` appended (a snapshot).
	 *
	 * @return array {
	 *     @type array $meta   Meta values indexed by unprefixed meta key.
	 *     @type array $terms  Terms indexed by unprefixed taxonomy key, each a
	 *                         list of `name` and `tmdb_id` (0 when unknown),
	 *                         in order; countries have a `slug`. No `keyword`
	 *                         when the snapshot has none.
	 *     @type array $images TMDb paths of the `poster` and `backdrop`.
	 * }
	 */
	public function movie( array $movie ) : array {

		$release_date = (string) ( $movie['release_date'] ?? '' );
		$release      = $this->local_release( (array) ( $movie['release_dates']['results'] ?? [] ) );
		$cast         = $this->cast( (array) ( $movie['credits']['cast'] ?? [] ) );
		$directors    = $this->crew( (array) ( $movie['credits']['crew'] ?? [] ), 'Director' );
		$genres       = $this->terms( (array) ( $movie['genres'] ?? [] ) );

		/**
		 * Filter the number of actors written on import, in billing order.
		 *
		 * 2.1 had no limit; 0 removes it.
		 *
		 * @since 3.0.0
		 *
		 * @param int $limit Number of actors. Default 20.
		 */
		$actor_limit = (int) apply_filters( 'wpmovielibrary/import/actor_limit', 20 );
		if ( 0 < $actor_limit ) {
			$cast = array_slice( $cast, 0, $actor_limit );
		}

		$terms = [
			'genre'              => $genres,
			'actor'              => $this->terms( $cast ),
			'director'           => $directors,
			'production_company' => $this->terms( (array) ( $movie['production_companies'] ?? [] ) ),
			'production_country' => $this->countries( (array) ( $movie['production_countries'] ?? [] ) ),
		];
		// Snapshots taken before keywords were asked for say nothing about
		// them, not that there are none.
		if ( isset( $movie['keywords']['keywords'] ) ) {
			$terms['keyword'] = $this->terms( (array) $movie['keywords']['keywords'] );
		}

		return [
			'meta' => [
				'tmdb_id'            => (int) ( $movie['id'] ?? 0 ),
				'imdb_id'            => (string) ( $movie['imdb_id'] ?? '' ),
				'title'              => (string) ( $movie['title'] ?? '' ),
				'original_title'     => (string) ( $movie['original_title'] ?? '' ),
				'tagline'            => (string) ( $movie['tagline'] ?? '' ),
				'overview'           => (string) ( $movie['overview'] ?? '' ),
				'release_date'       => $release_date,
				'local_release_date' => $release['date'],
				'year'               => $this->year( $release_date ),
				'runtime'            => (int) ( $movie['runtime'] ?? 0 ),
				'certification'      => $release['certification'],
				'tmdb_rating'        => (float) ( $movie['vote_average'] ?? 0 ),
				'budget'             => (int) ( $movie['budget'] ?? 0 ),
				'revenue'            => (int) ( $movie['revenue'] ?? 0 ),
				'homepage'           => (string) ( $movie['homepage'] ?? '' ),
				'original_language'  => (string) ( $movie['original_language'] ?? '' ),
			],
			'terms' => $terms,
			'images' => [
				'poster'   => (string) ( $movie['poster_path'] ?? '' ),
				'backdrop' => (string) ( $movie['backdrop_path'] ?? '' ),
			],
		];
	}

	/**
	 * Production countries as terms: named in the site language, whatever
	 * the language of the user, with the ISO code as slug, by which they are
	 * matched.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $countries TMDb `production_countries`.
	 *
	 * @return array[] `name`, `tmdb_id` (0: countries have none), `slug`.
	 */
	private function countries( array $countries ) : array {

		$switched = switch_to_locale( get_locale() );

		$terms = [];
		foreach ( $countries as $country ) {
			$code = strtoupper( (string) ( $country['iso_3166_1'] ?? '' ) );
			if ( ! preg_match( '/^[A-Z]{2}$/', $code ) ) {
				continue;
			}
			$name           = Formatter::get_instance()->country( $code );
			$terms[ $code ] = [
				'name'    => $code === $name && ! empty( $country['name'] ) ? (string) $country['name'] : $name,
				'tmdb_id' => 0,
				'slug'    => strtolower( $code ),
			];
		}

		if ( $switched ) {
			restore_previous_locale();
		}

		return array_values( $terms );
	}

	/**
	 * Extract the release year from a TMDb date.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $date Date, formatted `Y-m-d`.
	 *
	 * @return int Year, or 0 when the date is empty or malformed.
	 */
	private function year( string $date ) : int {

		return preg_match( '/^(\d{4})-/', $date, $matches ) ? (int) $matches[1] : 0;
	}

	/**
	 * Normalize the cast, in billing order.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $cast Raw `credits.cast` list.
	 *
	 * @return array List of `id`, `name`, `character`, `order`, `profile_path`.
	 */
	private function cast( array $cast ) : array {

		usort( $cast, fn( $a, $b ) => ( $a['order'] ?? 0 ) <=> ( $b['order'] ?? 0 ) );

		$normalized = [];
		foreach ( $cast as $person ) {
			$name = trim( (string) ( $person['name'] ?? '' ) );
			if ( '' === $name ) {
				continue;
			}

			$normalized[] = [
				'id'           => (int) ( $person['id'] ?? 0 ),
				'name'         => $name,
				'character'    => (string) ( $person['character'] ?? '' ),
				'order'        => (int) ( $person['order'] ?? 0 ),
				'profile_path' => (string) ( $person['profile_path'] ?? '' ),
			];
		}

		return $normalized;
	}

	/**
	 * Normalize a TMDb list (genres, people) to term names and TMDb ids.
	 *
	 * Entries without a name are dropped, duplicates (same name) removed,
	 * order kept.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $items Raw TMDb items, each with `id` and `name`.
	 *
	 * @return array List of `name` and `tmdb_id`.
	 */
	private function terms( array $items ) : array {

		$terms = [];
		foreach ( $items as $item ) {
			$name = trim( (string) ( $item['name'] ?? '' ) );
			if ( '' === $name || isset( $terms[ $name ] ) ) {
				continue;
			}
			$terms[ $name ] = [
				'name'    => $name,
				'tmdb_id' => (int) ( $item['id'] ?? 0 ),
			];
		}

		return array_values( $terms );
	}

	/**
	 * Get the crew members holding a given job, as terms.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array  $crew Raw `credits.crew` list.
	 * @param string $job  TMDb job name, e.g. `Director`.
	 *
	 * @return array List of `name` and `tmdb_id`.
	 */
	private function crew( array $crew, string $job ) : array {

		return $this->terms( array_filter( $crew, fn( $person ) => $job === ( $person['job'] ?? '' ) ) );
	}

	/**
	 * Find the release date and certification for the TMDb country setting.
	 *
	 * Prefers the theatrical release; otherwise falls back to the first
	 * release carrying a certification, then to the first release at all.
	 * When the country has no release, the US release is used instead
	 * (`wpmovielibrary/tmdb/fallback_country`; an empty string disables
	 * the fallback).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array $countries Raw `release_dates.results` list.
	 *
	 * @return array {
	 *     @type string $date          Release date (`Y-m-d`), or empty.
	 *     @type string $certification Certification, or empty.
	 * }
	 */
	private function local_release( array $countries ) : array {

		$releases = $this->country_releases( $countries, $this->release_country( $countries ) );

		if ( empty( $releases ) ) {
			return [ 'date' => '', 'certification' => '' ];
		}

		$release = null;
		foreach ( $releases as $candidate ) {
			if ( self::RELEASE_TYPE_THEATRICAL === (int) ( $candidate['type'] ?? 0 ) ) {
				$release = $candidate;
				break;
			}
		}

		if ( null === $release ) {
			foreach ( $releases as $candidate ) {
				if ( '' !== (string) ( $candidate['certification'] ?? '' ) ) {
					$release = $candidate;
					break;
				}
			}
		}

		$release = $release ?? reset( $releases );

		return [
			'date'          => substr( (string) ( $release['release_date'] ?? '' ), 0, 10 ),
			'certification' => (string) ( $release['certification'] ?? '' ),
		];
	}

	/**
	 * The country whose release gives the local release date and the
	 * certification: the country setting, else the fallback country.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array  $countries TMDb `release_dates.results`.
	 * @param string $country   Country asked for, ISO 3166-1. Default: the setting.
	 *
	 * @return string ISO 3166-1 code; empty when neither has a release.
	 */
	public function release_country( array $countries, string $country = '' ) : string {

		$country = strtoupper( $country ?: (string) Settings::get_instance()->get( 'tmdb.country' ) );

		/**
		 * Filter the country whose release is used when the country setting
		 * has none.
		 *
		 * @since 3.0.0
		 *
		 * @param string $country ISO 3166-1 code; empty for no fallback. Default `US`.
		 */
		$fallback = strtoupper( (string) apply_filters( 'wpmovielibrary/tmdb/fallback_country', 'US' ) );

		foreach ( [ $country, $fallback ] as $code ) {
			if ( '' !== $code && $this->country_releases( $countries, $code ) ) {
				return $code;
			}
		}

		return '';
	}

	/**
	 * Get the releases of one country from a `release_dates.results` list.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param array  $countries Raw `release_dates.results` list.
	 * @param string $country   ISO 3166-1 code.
	 *
	 * @return array Raw release entries, empty when the country has none.
	 */
	private function country_releases( array $countries, string $country ) : array {

		foreach ( $countries as $entry ) {
			if ( $country === ( $entry['iso_3166_1'] ?? '' ) ) {
				return (array) ( $entry['release_dates'] ?? [] );
			}
		}

		return [];
	}
}
