<?php
/**
 * Define the TMDb data mapper class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\TMDb;

use WPMovieLibrary\Settings;

/**
 * Translate raw TMDb responses into the plugin's data model.
 *
 * Pure transformation, no side effects: the same normalized shape is returned
 * by the REST details route (preview) and written by `Movie_Importer`
 * (import), so both always agree.
 *
 * @since 6.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Mapper {

	/**
	 * TMDb release type for theatrical releases.
	 *
	 * @since 6.0.0
	 *
	 * @var int
	 */
	const RELEASE_TYPE_THEATRICAL = 3;

	/**
	 * Static instance.
	 *
	 * @since 6.0.0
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
	 * @since 6.0.0
	 *
	 * @access private
	 */
	private function __construct() {}

	/**
	 * Get the instance of this class, instantiating it if it doesn't exist
	 * yet.
	 *
	 * @since 6.0.0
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
	 * @since 6.0.0
	 *
	 * @access private
	 */
	private function init() {}

	/**
	 * Normalize a TMDb search response.
	 *
	 * @since 6.0.0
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
	 * Directors populate both the `director` crew taxonomy and the
	 * `collection` taxonomy, which groups movies by director.
	 *
	 * @since 6.0.0
	 *
	 * @access public
	 *
	 * @param array $movie Raw `/movie/{id}` response, with `credits` and
	 *                     `release_dates` appended.
	 *
	 * @return array {
	 *     @type array $meta  Meta values indexed by unprefixed meta key.
	 *     @type array $terms Term names indexed by unprefixed taxonomy key.
	 * }
	 */
	public function movie( array $movie ) : array {

		$release_date = (string) ( $movie['release_date'] ?? '' );
		$release      = $this->local_release( (array) ( $movie['release_dates']['results'] ?? [] ) );
		$cast         = $this->cast( (array) ( $movie['credits']['cast'] ?? [] ) );
		$directors    = $this->crew_names( (array) ( $movie['credits']['crew'] ?? [] ), 'Director' );
		$genres       = array_values( array_filter( array_map(
			fn( $genre ) => (string) ( $genre['name'] ?? '' ),
			(array) ( $movie['genres'] ?? [] )
		) ) );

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
				'poster_path'        => (string) ( $movie['poster_path'] ?? '' ),
				'backdrop_path'      => (string) ( $movie['backdrop_path'] ?? '' ),
				'director'           => implode( ', ', $directors ),
				'cast'               => $cast,
			],
			'terms' => [
				'genre'      => $genres,
				'actor'      => array_column( $cast, 'name' ),
				'director'   => $directors,
				'collection' => $directors,
			],
		];
	}

	/**
	 * Extract the release year from a TMDb date.
	 *
	 * @since 6.0.0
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
	 * @since 6.0.0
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
	 * Get the unique names of the crew members holding a given job.
	 *
	 * @since 6.0.0
	 *
	 * @access private
	 *
	 * @param array  $crew Raw `credits.crew` list.
	 * @param string $job  TMDb job name, e.g. `Director`.
	 *
	 * @return string[]
	 */
	private function crew_names( array $crew, string $job ) : array {

		$names = [];
		foreach ( $crew as $person ) {
			if ( $job === ( $person['job'] ?? '' ) && '' !== trim( (string) ( $person['name'] ?? '' ) ) ) {
				$names[] = trim( $person['name'] );
			}
		}

		return array_values( array_unique( $names ) );
	}

	/**
	 * Find the release date and certification for the TMDb country setting.
	 *
	 * Prefers the theatrical release; otherwise falls back to the first
	 * release carrying a certification, then to the first release at all.
	 *
	 * @since 6.0.0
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

		$country  = strtoupper( (string) Settings::get_instance()->get( 'tmdb.country', 'US' ) );
		$releases = [];
		foreach ( $countries as $entry ) {
			if ( $country === ( $entry['iso_3166_1'] ?? '' ) ) {
				$releases = (array) ( $entry['release_dates'] ?? [] );
				break;
			}
		}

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
}
