<?php
/**
 * Define the custom post types plugin class.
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
 * Register the plugin's custom post types.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Post_Types {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Post_Types
	 */
	private static $_instance = null;

	/**
	 * Post Types parameters.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var array
	 */
	private array $post_types = [];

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
	 * @return Post_Types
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
	}

	/**
	 * Register custom Post Types.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register() {

		$this->post_types = config( 'post-types', [] );
		$settings = Settings::get_instance();
		foreach ( $this->post_types as $slug => $args ) {
			if ( $settings->has( "permalinks.{$slug}" ) ) {
				// Same URLs as 2.1, which kept the permalink front.
				$args['rewrite'] = [ 'slug' => $settings->get( "permalinks.{$slug}" ) ];
			}
			if ( 'movie' === $slug ) {
				/**
				 * Filters the taxonomies attached to movies besides the
				 * plugin's own, such as categories and tags (none by
				 * default).
				 *
				 * @since 3.0.0
				 *
				 * @param string[] $taxonomies Taxonomy names.
				 */
				$args['taxonomies'] = (array) apply_filters( 'wpmovielibrary/movie/taxonomies', (array) ( $args['taxonomies'] ?? [] ) );
			}
			register_post_type( $slug, $args );
		}
	}
}
