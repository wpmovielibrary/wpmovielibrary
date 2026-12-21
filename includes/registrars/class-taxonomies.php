<?php
/**
 * Define the custom taxonomies plugin class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Registrars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Settings;

use function WPMovieLibrary\Support\Helpers\config;

/**
 * Register the plugin's custom taxonomies.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Taxonomies {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Taxonomies
	 */
	private static $_instance = null;

	/**
	 * Taxonomy name prefix.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const PREFIX = 'wpmoly_';

	/**
	 * Taxonomies parameters.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var array
	 */
	private array $taxonomies = [];

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function __construct() {}

	/**
	 * Get the instance of this class, insantiating it if it doesn't exist
	 * yet.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @return Taxonomies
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

		add_action( 'init', [ $this, 'register' ] );
		add_filter( 'rest_request_before_callbacks', [ $this, 'protect_private_terms' ], 10, 3 );
	}

	/**
	 * Keep the terms of private taxonomies (status) out of anonymous REST.
	 *
	 * They are in REST for the movie editor only; core serves the term
	 * endpoints of any taxonomy in REST to everyone.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param mixed            $response Response so far, or an error.
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 *
	 * @return mixed
	 */
	public function protect_private_terms( $response, $handler, $request ) {

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$route = (string) $request->get_route();
		foreach ( self::names() as $name ) {
			$taxonomy = get_taxonomy( $name );
			if ( ! $taxonomy || ! $taxonomy->show_in_rest || is_taxonomy_viewable( $taxonomy ) ) {
				continue;
			}
			$base = '/' . ( $taxonomy->rest_namespace ?: 'wp/v2' ) . '/' . ( $taxonomy->rest_base ?: $name );
			if ( $route !== $base && ! str_starts_with( $route, $base . '/' ) ) {
				continue;
			}
			$type = get_post_type_object( 'movie' );
			if ( ! $type || ! current_user_can( $type->cap->edit_posts ) ) {
				return new \WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'wpmovielibrary' ), [ 'status' => rest_authorization_required_code() ] );
			}
		}

		return $response;
	}

	/**
	 * Taxonomy name for a key.
	 *
	 * Never hardcode a taxonomy name: ask for it here.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @param string $key Taxonomy key, e.g. `genre`.
	 *
	 * @return string Taxonomy name, e.g. `wpmoly_genre`.
	 */
	public static function name( string $key ) : string {

		return self::PREFIX . $key;
	}

	/**
	 * Taxonomy keys, optionally limited to a group.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @param string $group Group (`general`, `details`), or empty for all.
	 *
	 * @return string[]
	 */
	public static function keys( string $group = '' ) : array {

		$config = config( 'taxonomies', [] );
		if ( '' !== $group ) {
			return array_keys( (array) ( $config[ $group ] ?? [] ) );
		}

		$keys = [];
		foreach ( $config as $taxonomies ) {
			$keys = array_merge( $keys, array_keys( $taxonomies ) );
		}

		return $keys;
	}

	/**
	 * Taxonomy names, optionally limited to a group.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @param string $group Group (`general`, `details`), or empty for all.
	 *
	 * @return string[]
	 */
	public static function names( string $group = '' ) : array {

		return array_map( [ self::class, 'name' ], self::keys( $group ) );
	}

	/**
	 * Register custom taxonomies.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register() {

		$settings   = Settings::get_instance();
		$movie_base = $settings->get( 'permalinks.movie' );

		$this->taxonomies = config( 'taxonomies', [] );
		foreach ( $this->taxonomies as $group => $taxonomies ) {
			foreach ( $taxonomies as $key => $args ) {

				$object_type = (array) ( $args['object_type'] ?? [ 'movie' ] );
				unset( $args['object_type'] );

				if ( ! isset( $args['rewrite'] ) && ! empty( $args['publicly_queryable'] ) ) {
					$slug = 'details' === $group ? "{$movie_base}/{$key}" : $settings->get( "permalinks.{$key}", $key );
					// Same URLs as 2.1, which kept the permalink front.
					$args['rewrite'] = [ 'slug' => $slug ];
				}

				/**
				 * Filter the post types a taxonomy is attached to.
				 *
				 * 2.1 could attach its taxonomies to posts and pages; 3.0
				 * attaches them to movies only.
				 *
				 * @since 3.0.0
				 *
				 * @param string[] $object_type Post types.
				 * @param string   $key         Taxonomy key, e.g. `genre`.
				 */
				$object_type = (array) apply_filters( 'wpmovielibrary/taxonomies/object_types', $object_type, $key );

				register_taxonomy( self::name( $key ), $object_type, $args );
			}
		}
	}
}
