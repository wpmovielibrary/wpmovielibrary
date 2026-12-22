<?php
/**
 * Define the TMDb API client class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\TMDb;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;
use WPMovieLibrary\Settings;

/**
 * Thin, server-side client for the TMDb API v3.
 *
 * Without a personal key, requests go through the wpMovieLibrary relay
 * (`https://api.wplibraries.com/3/`, or `WPMOLY_API_RELAY_URL`), which
 * forwards a whitelisted subset of TMDb v3. With a key — either a v3 API key
 * (sent as the `api_key` query arg) or a v4 read access token (sent as a
 * Bearer header) — requests go straight to TMDb. The key never reaches the
 * browser. Successful responses are cached in transients for a day.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Client {

	/**
	 * TMDb API base URL.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const API_URL = 'https://api.themoviedb.org/3';

	/**
	 * Default relay base URL, used when no personal key is set.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const RELAY_URL = 'https://api.wplibraries.com/3';

	/**
	 * Sub-resources appended to a movie request to build the snapshot. All
	 * of them are whitelisted by the relay.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const SNAPSHOT_APPEND = 'credits,release_dates,external_ids,alternative_titles,images,videos,keywords';

	/**
	 * Lifetime of cached responses, in seconds.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const CACHE_TTL = DAY_IN_SECONDS;

	/**
	 * Lifetime of cached search results, in seconds: searches are typed
	 * as they go and seldom repeated.
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	const SEARCH_CACHE_TTL = 10 * MINUTE_IN_SECONDS;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Client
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
	 * @return Client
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
	 * Search movies by title.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $query Movie title to search for.
	 * @param int    $year  Optional release year to narrow the search. 0 to ignore.
	 * @param int    $page  Result page, starting at 1.
	 *
	 * @return array|WP_Error Raw TMDb response, or an error.
	 */
	public function search_movies( string $query, int $year = 0, int $page = 1 ) {

		$args = [
			'query'         => $query,
			'page'          => max( 1, $page ),
			'include_adult' => 'false',
		];

		if ( 0 < $year ) {
			$args['year'] = $year;
		}

		return $this->get( '/search/movie', $args );
	}

	/**
	 * Find a movie by its IMDb id.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $imdb_id IMDb id, `tt…`.
	 *
	 * @return array|WP_Error Raw TMDb response (`movie_results`), or an error.
	 */
	public function find_imdb( string $imdb_id ) {

		return $this->get( "/find/{$imdb_id}", [ 'external_source' => 'imdb_id' ] );
	}

	/**
	 * Get a movie's full details: the response stored as the snapshot.
	 *
	 * Images are limited to the language setting, English and images
	 * without text, as TMDb otherwise returns every language.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int  $tmdb_id TMDb movie ID.
	 * @param bool $fresh   Skip the cache, for a refresh asked by the user.
	 *
	 * @return array|WP_Error Raw TMDb response, or an error.
	 */
	public function get_movie( int $tmdb_id, bool $fresh = false ) {

		$language = $this->language();

		return $this->get( "/movie/{$tmdb_id}", [
			'append_to_response'     => self::SNAPSHOT_APPEND,
			'include_image_language' => implode( ',', array_unique( array_filter( [ $language, 'en', 'null' ] ) ) ),
		], $fresh );
	}

	/**
	 * Where requests go: `relay` without a personal key, `tmdb` with one.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string
	 */
	public function source() : string {

		return '' === $this->api_key() ? 'relay' : 'tmdb';
	}

	/**
	 * Language sent with every request (ISO 639-1).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string
	 */
	public function language() : string {

		return (string) Settings::get_instance()->get( 'tmdb.language' );
	}

	/**
	 * Perform a cached GET request against the TMDb API.
	 *
	 * The language setting is added to every request. Only successful
	 * responses are cached; the cache key includes the source, so adding or
	 * removing a key never serves the other source's answers.
	 *
	 * The relay identifies sites by the User-Agent WordPress sends (site
	 * URL and WordPress version) and counts plugin versions with the
	 * `X-WPMoly-Version` header; see its privacy policy.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $path  API path, with leading slash.
	 * @param array  $args  Query args.
	 * @param bool   $fresh Skip the cached response, if any.
	 *
	 * @return array|WP_Error Decoded response body, or an error.
	 */
	private function get( string $path, array $args = [], bool $fresh = false ) {

		$api_key = $this->api_key();
		$source  = $this->source();

		$args['language'] = $this->language();
		ksort( $args );

		$cache_key = 'wpmovielibrary_tmdb_' . md5( $source . $path . '?' . http_build_query( $args ) );
		$cached    = $fresh ? false : get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$headers = [ 'Accept' => 'application/json' ];
		if ( 'relay' === $source ) {
			$base = untrailingslashit( defined( 'WPMOLY_API_RELAY_URL' ) ? (string) WPMOLY_API_RELAY_URL : self::RELAY_URL );
			$headers['X-WPMoly-Version'] = WPMOLY_VERSION;
		} else {
			$base = self::API_URL;
			if ( $this->is_access_token( $api_key ) ) {
				$headers['Authorization'] = 'Bearer ' . $api_key;
			} else {
				$args['api_key'] = $api_key;
			}
		}

		$response = wp_remote_get( add_query_arg( rawurlencode_deep( $args ), $base . $path ), [
			'timeout' => 15,
			'headers' => $headers,
		] );

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'wpmoly_tmdb_http_error',
				$response->get_error_message(),
				[ 'status' => 502 ]
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {
			return $this->error(
				$code,
				is_array( $body ) ? (string) ( $body['status_message'] ?? '' ) : '',
				$this->retry_after( (string) wp_remote_retrieve_header( $response, 'retry-after' ) ),
				$source
			);
		}

		if ( ! is_array( $body ) ) {
			return new WP_Error(
				'wpmoly_tmdb_invalid_response',
				__( 'TMDb returned an invalid response.', 'wpmovielibrary' ),
				[ 'status' => 502 ]
			);
		}

		/**
		 * Filters how long TMDb responses are cached, in seconds.
		 *
		 * @since 3.0.0
		 *
		 * @param int    $seconds Cache expiration. Default a day, ten
		 *                        minutes for searches.
		 * @param string $path    API path.
		 */
		$ttl = (int) apply_filters( 'wpmovielibrary/cache/expiration', str_starts_with( $path, '/search/' ) ? self::SEARCH_CACHE_TTL : self::CACHE_TTL, $path );
		if ( 0 < $ttl ) {
			set_transient( $cache_key, $body, $ttl );
		}

		return $body;
	}

	/**
	 * Seconds to wait from a `Retry-After` header, a number of seconds or
	 * an HTTP date.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $header Header value.
	 *
	 * @return int Seconds; 0 when absent or unreadable.
	 */
	private function retry_after( string $header ) : int {

		$header = trim( $header );
		if ( '' === $header ) {
			return 0;
		}
		if ( ctype_digit( $header ) ) {
			return (int) $header;
		}

		$time = strtotime( $header );

		return false === $time ? 0 : max( 0, $time - time() );
	}

	/**
	 * The personal TMDb key from the settings, empty when none is set.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string
	 */
	private function api_key() : string {

		return (string) Settings::get_instance()->get( 'tmdb.api_key' );
	}

	/**
	 * Whether the stored credential is a v4 read access token rather than a
	 * v3 API key.
	 *
	 * v3 keys are 32-character hexadecimal strings; v4 tokens are JWTs.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $api_key Stored credential.
	 *
	 * @return bool
	 */
	private function is_access_token( string $api_key ) : bool {

		return 2 === substr_count( $api_key, '.' );
	}

	/**
	 * Build an error from a non-200 TMDb response.
	 *
	 * The HTTP status is forwarded when meaningful to REST consumers (401,
	 * 404, 429); any other failure is reported as a bad gateway. A 429
	 * carries `retry_after` (seconds) so that the import queue can wait and
	 * requeue.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int    $code        HTTP status returned by TMDb or the relay.
	 * @param string $message     TMDb status message, if any.
	 * @param int    $retry_after Retry-After header, in seconds; 0 if absent.
	 * @param string $source      `relay` or `tmdb`.
	 *
	 * @return WP_Error
	 */
	private function error( int $code, string $message, int $retry_after, string $source ) : WP_Error {

		switch ( $code ) {
			case 401:
				return 'relay' === $source
					? new WP_Error( 'wpmoly_tmdb_relay_refused', __( 'The wpMovieLibrary relay refused the request. You can set your own TMDb API key in the settings.', 'wpmovielibrary' ), [ 'status' => 502 ] )
					: new WP_Error( 'wpmoly_tmdb_unauthorized', __( 'TMDb rejected the API key.', 'wpmovielibrary' ), [ 'status' => 401 ] );
			case 404:
				return new WP_Error( 'wpmoly_tmdb_not_found', __( 'This movie could not be found on TMDb.', 'wpmovielibrary' ), [ 'status' => 404 ] );
			case 429:
				return new WP_Error( 'wpmoly_tmdb_rate_limited', __( 'Too many requests to TMDb, try again in a few seconds.', 'wpmovielibrary' ), [
					'status'      => 429,
					'retry_after' => max( 1, $retry_after ),
				] );
		}

		return new WP_Error(
			'wpmoly_tmdb_error',
			/* translators: 1: HTTP status code, 2: TMDb error message */
			sprintf( __( 'TMDb request failed (%1$d): %2$s', 'wpmovielibrary' ), $code, $message ),
			[
				'status'      => 502,
				'tmdb_status' => $code,
			]
		);
	}
}
