<?php
/**
 * Define the blocks registrar.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Registrars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the plugin's blocks from their build (`build/{block}/block.json`,
 * built from `blocks/` by `npm run build`).
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Blocks {

	/**
	 * Blocks, by build folder name.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const BLOCKS = [ 'movie' ];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Blocks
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
	 * @return Blocks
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
	 * Register the blocks.
	 *
	 * A block whose build is missing (sources checked out without
	 * `npm run build`) is skipped.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register() {

		foreach ( self::BLOCKS as $block ) {
			$path = WPMOLY_PATH . "build/{$block}";
			if ( file_exists( "{$path}/block.json" ) ) {
				register_block_type( $path );
			}
		}
	}
}
