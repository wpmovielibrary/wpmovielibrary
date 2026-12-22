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

use WPMovieLibrary\Display\Movie_Field;
use WPMovieLibrary\Settings;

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
	const BLOCKS = [ 'movie', 'movies', 'movie-field' ];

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

		// After the taxonomies, whose REST bases the editor needs.
		add_action( 'init', [ $this, 'register' ], 20 );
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
			if ( ! file_exists( "{$path}/block.json" ) ) {
				continue;
			}
			$type = register_block_type( $path );
			// Core already loads language packs (block.json `textdomain`);
			// the path adds the translations shipped in `languages/`.
			foreach ( $type ? $type->editor_script_handles : [] as $handle ) {
				wp_set_script_translations( $handle, 'wpmovielibrary', WPMOLY_PATH . 'languages' );
			}
			if ( ! $type ) {
				continue;
			}
			$settings = match ( $block ) {
				'movie'       => 'window.wpmovielibraryMovieEditor = ' . wp_json_encode( $this->editor_settings() ),
				'movies'      => 'window.wpmovielibraryMovieGrid = ' . wp_json_encode( $this->grid_settings() ),
				'movie-field' => 'window.wpmovielibraryMovieField = ' . wp_json_encode( Movie_Field::get_instance()->choices() ),
			};
			foreach ( $type->editor_script_handles as $handle ) {
				wp_add_inline_script( $handle, $settings . ';', 'before' );
			}
		}
	}

	/**
	 * Settings of the movie grid block: the taxonomies it filters on, in
	 * the order of its controls.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array {
	 *     @type array[] $taxonomies `key` (attribute key, unprefixed),
	 *                               `name`, `label`, and whether it is
	 *                               one of the first shown (`main`).
	 * }
	 */
	public function grid_settings() : array {

		$first      = [ 'genre', 'collection', 'director', 'actor', 'status', 'media' ];
		$taxonomies = [];
		foreach ( array_unique( [ ...$first, ...Taxonomies::keys() ] ) as $key ) {
			$taxonomy = get_taxonomy( Taxonomies::name( $key ) );
			if ( $taxonomy && $taxonomy->show_in_rest && is_object_in_taxonomy( 'movie', $taxonomy->name ) ) {
				$taxonomies[] = [
					'key'   => $key,
					'name'  => $taxonomy->name,
					'label' => $taxonomy->labels->name,
					'main'  => in_array( $key, $first, true ),
				];
			}
		}

		return [ 'taxonomies' => $taxonomies ];
	}

	/**
	 * Settings of the movie editor: the names it must not hardcode. Also
	 * printed for the classic editor's meta box (`Admin\Metabox`).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array {
	 *     @type string $metaPrefix Prefix of the movie meta keys.
	 *     @type string $country    Country setting (ISO 3166-1), of the local
	 *                              release date and certification.
	 *     @type array  $taxonomies Taxonomies by unprefixed key: `name`, REST
	 *                              base (`rest`), labels (`label`, `singular`),
	 *                              whether it is one of the user's details
	 *                              (`details`) or a field of the movie editor
	 *                              (`field`), and whether the user can assign
	 *                              its terms (`assign`).
	 * }
	 */
	public function editor_settings() : array {

		$taxonomies = [];
		$details    = Taxonomies::keys( 'details' );
		$fields     = [ 'director', 'genre', ...Taxonomies::keys( 'production' ) ];
		foreach ( [ 'actor', ...$fields, ...$details ] as $key ) {
			$taxonomy = get_taxonomy( Taxonomies::name( $key ) );
			if ( $taxonomy && $taxonomy->show_in_rest && is_object_in_taxonomy( 'movie', $taxonomy->name ) ) {
				$taxonomies[ $key ] = [
					'name'     => $taxonomy->name,
					'rest'     => $taxonomy->rest_base ?: $taxonomy->name,
					'label'    => $taxonomy->labels->name,
					'singular' => $taxonomy->labels->singular_name,
					'details'  => in_array( $key, $details, true ),
					'field'    => in_array( $key, $fields, true ),
					'assign'   => current_user_can( $taxonomy->cap->assign_terms ),
				];
			}
		}

		return [
			'metaPrefix' => Post_Meta::PREFIX,
			'country'    => strtoupper( (string) Settings::get_instance()->get( 'tmdb.country' ) ),
			'taxonomies' => $taxonomies,
		];
	}
}
