<?php
/**
 * Define the custom post meta plugin class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Registrars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use function WPMovieLibrary\Support\Helpers\config;

/**
 * Register the plugin's custom post meta.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Post_Meta {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Post_Meta
	 */
	private static $_instance = null;

	/**
	 * Meta key prefix.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const PREFIX = '_wpmovielibrary_';

	/**
	 * Post Meta parameters.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var array
	 */
	private array $post_meta = [];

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
	 * @return Post_Meta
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
	 * Meta key for a key.
	 *
	 * Never hardcode a meta key: ask for it here.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @param string $key Meta key without prefix, e.g. `rating`.
	 *
	 * @return string Meta key, e.g. `_wpmovielibrary_rating`.
	 */
	public static function key( string $key ) : string {

		return self::PREFIX . $key;
	}

	/**
	 * Keys declared for a post type, without prefix.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @param string $post_type Post type.
	 *
	 * @return string[]
	 */
	public static function keys( string $post_type = 'movie' ) : array {

		return array_keys( (array) config( "post-meta.{$post_type}", [] ) );
	}

	/**
	 * Register post meta.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register() {

		$this->post_meta = config( 'post-meta', [] );
		foreach ( $this->post_meta as $post_type => $metas ) {
			foreach ( $metas as $key => $args ) {
				$meta_key = self::key( $key );
				$args['single'] = true;
				// Underscore-prefixed meta are protected: without an explicit
				// auth callback WordPress refuses to edit them over REST.
				$args['auth_callback'] = $args['auth_callback'] ?? [ $this, 'can_edit_meta' ];
				register_post_meta( $post_type, $meta_key, $args );
			}
		}
	}

	/**
	 * Default authorization callback for the plugin's post meta.
	 *
	 * Grants access to users allowed to edit the post the meta belongs to.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param bool   $allowed   Whether the user can add the meta. Default false.
	 * @param string $meta_key  The meta key.
	 * @param int    $object_id Post ID.
	 *
	 * @return bool
	 */
	public function can_edit_meta( bool $allowed, string $meta_key, int $object_id ) : bool {

		return current_user_can( 'edit_post', $object_id );
	}
}
