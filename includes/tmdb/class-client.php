<?php
/**
 * Define the TMDb API client class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\TMDb;

use WP_Error;
use WPMovieLibrary\Settings;

/**
 * Thin, server-side client for the TMDb API v3.
 *
 * Authenticates with the key stored in the plugin settings — either a v3 API
 * key (sent as the `api_key` query arg) or a v4 read access token (sent as a
 * Bearer header) — and never exposes it to the client. Successful responses
 * are cached in transients for a day.
 *
 * @since 6.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Client {

	/**
	 * TMDb API base URL.
	 *
	 * @since 6.0.0
	 *
	 * @var string
	 */
	const API_URL = 'https://api.themoviedb.org/3';

	/**
	 * Lifetime of cached responses, in seconds.
	 *
	 * @since 6.0.0
	 *
	 * @var int
	 */
	const CACHE_TTL = DAY_IN_SECONDS;

	/**
	 * Static instance.
	 *
	 * @since 6.0.0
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
	 * @since 6.0.0
	 *
	 * @access private
	 */
	private function init() {}

	/**
	 * Search movies by title.
	 *
	 * @since 6.0.0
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
	 * Get a movie's full details, including credits and release dates.
	 *
	 * @since 6.0.0
	 *
	 * @access public
	 *
	 * @param int $tmdb_id TMDb movie ID.
	 *
	 * @return array|WP_Error Raw TMDb response, or an error.
	 */
	public function get_movie( int $tmdb_id ) {

		return $this->get( "/movie/{$tmdb_id}", [
			'append_to_response' => 'credits,release_dates',
		] );
	}

	/**
	 * Perform a cached GET request against the TMDb API.
	 *
	 * The language setting is added to every request. Only successful
	 * responses are cached.
	 *
	 * @since 6.0.0
	 *
	 * @access private
	 *
	 * @param string $path API path, with leading slash.
	 * @param array  $args Query args.
	 *
	 * @return array|WP_Error Decoded response body, or an error.
	 */
	private function get( string $path, array $args = [] ) {

		$api_key = (string) Settings::get_instance()->get( 'tmdb.api_key', '' );
		if ( '' === $api_key ) {
			return new WP_Error(
				'wpmoly_tmdb_missing_api_key',
				__( 'No TMDb API key is set.', 'wpmovielibrary' ),
				[ 'status' => 503 ]
			);
		}

		$args['language'] = (string) Settings::get_instance()->get( 'tmdb.language', 'en' );
		ksort( $args );

		$cache_key = 'wpmoly_tmdb_' . md5( $path . '?' . http_build_query( $args ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$headers = [ 'Accept' => 'application/json' ];
		if ( $this->is_access_token( $api_key ) ) {
			$headers['Authorization'] = 'Bearer ' . $api_key;
		} else {
			$args['api_key'] = $api_key;
		}

		$response = wp_remote_get( add_query_arg( rawurlencode_deep( $args ), self::API_URL . $path ), [
			'timeout' => 10,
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
			return $this->error( $code, is_array( $body ) ? ( $body['status_message'] ?? '' ) : '' );
		}

		if ( ! is_array( $body ) ) {
			return new WP_Error(
				'wpmoly_tmdb_invalid_response',
				__( 'TMDb returned an invalid response.', 'wpmovielibrary' ),
				[ 'status' => 502 ]
			);
		}

		set_transient( $cache_key, $body, self::CACHE_TTL );

		return $body;
	}

	/**
	 * Whether the stored credential is a v4 read access token rather than a
	 * v3 API key.
	 *
	 * v3 keys are 32-character hexadecimal strings; v4 tokens are JWTs.
	 *
	 * @since 6.0.0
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
	 * 404, 429); any other failure is reported as a bad gateway.
	 *
	 * @since 6.0.0
	 *
	 * @access private
	 *
	 * @param int    $code    HTTP status returned by TMDb.
	 * @param string $message TMDb status message, if any.
	 *
	 * @return WP_Error
	 */
	private function error( int $code, string $message ) : WP_Error {

		switch ( $code ) {
			case 401:
				return new WP_Error( 'wpmoly_tmdb_unauthorized', __( 'TMDb rejected the API key.', 'wpmovielibrary' ), [ 'status' => 401 ] );
			case 404:
				return new WP_Error( 'wpmoly_tmdb_not_found', __( 'This movie could not be found on TMDb.', 'wpmovielibrary' ), [ 'status' => 404 ] );
			case 429:
				return new WP_Error( 'wpmoly_tmdb_rate_limited', __( 'Too many requests to TMDb, try again in a few seconds.', 'wpmovielibrary' ), [ 'status' => 429 ] );
		}

		return new WP_Error(
			'wpmoly_tmdb_error',
			/* translators: 1: HTTP status code, 2: TMDb error message */
			sprintf( __( 'TMDb request failed (%1$d): %2$s', 'wpmovielibrary' ), $code, $message ),
			[ 'status' => 502 ]
		);
	}
}
