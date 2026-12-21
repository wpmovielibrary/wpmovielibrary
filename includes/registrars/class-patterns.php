<?php
/**
 * Define the block patterns plugin class.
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
 * Register the plugin's block patterns, in their own category.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Patterns {

	/**
	 * Pattern category.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const CATEGORY = 'wpmovielibrary';

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Patterns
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
	 * @return Patterns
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
	 * Register the pattern category and the patterns.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register() {

		register_block_pattern_category( self::CATEGORY, [
			'label'       => __( 'Movie Library', 'wpmovielibrary' ),
			'description' => __( 'Movie lists and library pages.', 'wpmovielibrary' ),
		] );

		foreach ( (array) config( 'patterns', [] ) as $key => $args ) {
			$content = $this->content( (string) $key );
			if ( '' === $content ) {
				continue;
			}

			register_block_pattern( 'wpmovielibrary/' . $key, array_merge( [ 'categories' => [ self::CATEGORY ] ], (array) $args, [ 'content' => $content ] ) );
		}
	}

	/**
	 * The content of a pattern: the output of `public/patterns/{key}.php`.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key Pattern key.
	 *
	 * @return string Empty when the file is missing.
	 */
	private function content( string $key ) : string {

		$file = WPMOLY_PATH . 'public/patterns/' . sanitize_file_name( $key ) . '.php';
		if ( ! is_readable( $file ) ) {
			return '';
		}

		$taxonomies = [];
		foreach ( Taxonomies::keys( 'general' ) as $taxonomy ) {
			$taxonomies[ $taxonomy ] = Taxonomies::name( $taxonomy );
		}

		ob_start();
		( static function ( string $__file, array $taxonomies ) {
			include $__file;
		} )( $file, $taxonomies );

		return trim( (string) ob_get_clean() );
	}
}
