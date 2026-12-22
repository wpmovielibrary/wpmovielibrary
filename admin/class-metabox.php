<?php
/**
 * Define the classic editor meta box class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Post;
use WP_REST_Post_Meta_Fields;
use WPMovieLibrary\Registrars\Blocks;
use WPMovieLibrary\Registrars\Post_Meta;
use WPMovieLibrary\Registrars\Taxonomies;

/**
 * The movie editor and the user's details in meta boxes, for movies edited without the block editor
 * (Classic Editor plugin, or a site that turned the block editor off for
 * movies). Nothing is loaded when the block editor is used.
 *
 * The editor is the movie block's (`blocks/movie/editor/`), mounted by
 * `blocks/movie/metabox.js`; its changes are sent with the classic form.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Metabox {

	/**
	 * Script and style handle.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const HANDLE = 'wpmovielibrary-movie-metabox';

	/**
	 * Nonce action, followed by the movie id.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const NONCE = 'wpmovielibrary-movie-metabox-';

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Metabox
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
	 * @return Metabox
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

		add_action( 'add_meta_boxes_movie', [ $this, 'register' ] );
		// After the migration of the saved movie (priority 5).
		add_action( 'save_post_movie', [ $this, 'save' ] );
	}

	/**
	 * Add the meta box and load the editor, unless the movie opens in the
	 * block editor.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Post $post Edited movie.
	 */
	public function register( $post ) {

		// Covers the Classic Editor plugin, its choice by movie included, and
		// every way to turn the block editor off for the post type.
		if ( ! $post instanceof WP_Post || use_block_editor_for_post( $post ) ) {
			return;
		}

		$asset = WPMOLY_PATH . 'build/movie/metabox.asset.php';
		if ( ! file_exists( $asset ) ) {
			return;
		}

		add_meta_box( 'wpmovielibrary-movie', __( 'Movie', 'wpmovielibrary' ), [ $this, 'render' ], 'movie', 'normal', 'high' );

		if ( ! $this->has_rest( $post ) ) {
			return;
		}

		$this->register_details();

		$asset = require $asset;

		wp_enqueue_script( self::HANDLE, WPMOLY_URL . 'build/movie/metabox.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'wpmovielibrary', WPMOLY_PATH . 'languages' );
		wp_add_inline_script( self::HANDLE, 'window.wpmovielibraryMovieEditor = ' . wp_json_encode( Blocks::get_instance()->editor_settings() ) . ';', 'before' );

		wp_enqueue_style( self::HANDLE, WPMOLY_URL . 'build/movie/metabox.css', [ 'wp-components' ], $asset['version'] );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
	}

	/**
	 * Add the box of the user's details below the "Publish" box, in place of
	 * core's boxes for their taxonomies, and remove the boxes of those the
	 * movie editor has fields for.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function register_details() {

		global $wp_meta_boxes;

		foreach ( Blocks::get_instance()->editor_settings()['taxonomies'] as $taxonomy ) {
			if ( $taxonomy['details'] || $taxonomy['field'] ) {
				remove_meta_box( "tagsdiv-{$taxonomy['name']}", 'movie', 'side' );
			}
		}

		add_meta_box( 'wpmovielibrary-details', __( 'My details', 'wpmovielibrary' ), [ $this, 'render_details' ], 'movie', 'side', 'core' );

		// Core has no way to choose a place: move it up from the end.
		$boxes = $wp_meta_boxes['movie']['side']['core'] ?? [];
		if ( isset( $boxes['submitdiv'], $boxes['wpmovielibrary-details'] ) ) {
			$first = array_intersect_key( $boxes, [ 'submitdiv' => true ] ) + array_intersect_key( $boxes, [ 'wpmovielibrary-details' => true ] );
			$wp_meta_boxes['movie']['side']['core'] = $first + $boxes; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	/**
	 * Render the box of the user's details: its container.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function render_details() {

		echo '<div id="wpmovielibrary-details-metabox"></div>';
	}

	/**
	 * Render the meta box: the editor's container.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param WP_Post $post Edited movie.
	 */
	public function render( $post ) {

		if ( ! $this->has_rest( $post ) ) {
			printf(
				'<p>%s</p>',
				esc_html__( 'The movie editor needs the REST API, which is turned off for movies on this site (show_in_rest). To use the classic editor and keep the REST API, use the Classic Editor plugin or the use_block_editor_for_post_type filter.', 'wpmovielibrary' )
			);
			return;
		}

		wp_nonce_field( self::NONCE . $post->ID, 'wpmovielibrary_movie_nonce', false );
		printf(
			'<div id="wpmovielibrary-movie-metabox" data-post-id="%d"><p class="hide-if-js">%s</p></div>',
			(int) $post->ID,
			esc_html__( 'The movie editor needs JavaScript.', 'wpmovielibrary' )
		);
	}

	/**
	 * Save the editor's changes, sent with the classic form as JSON: `meta`
	 * by meta key, `terms` (term ids) by unprefixed taxonomy key. Only what
	 * changed is sent; the title and the poster are fields of the form.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param int $post_id Saved movie.
	 */
	public function save( $post_id ) {

		$post_id = (int) $post_id;
		$nonce   = isset( $_POST['wpmovielibrary_movie_nonce'] ) ? sanitize_key( $_POST['wpmovielibrary_movie_nonce'] ) : '';
		if ( ! isset( $_POST['wpmovielibrary_movie'] ) || ! wp_verify_nonce( $nonce, self::NONCE . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, each value is validated and sanitized below.
		$data = json_decode( wp_unslash( $_POST['wpmovielibrary_movie'] ), true );
		if ( ! is_array( $data ) ) {
			return;
		}

		$this->save_meta( $post_id, (array) ( $data['meta'] ?? [] ) );
		$this->save_terms( $post_id, (array) ( $data['terms'] ?? [] ) );
	}

	/**
	 * Save meta as the REST API does: the plugin's registered meta only,
	 * validated and sanitized by their schema, null deletes. An invalid
	 * value is left out, the others are saved.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int   $post_id Movie id.
	 * @param array $values  Values by meta key.
	 */
	private function save_meta( int $post_id, array $values ) {

		$fields = new WP_REST_Post_Meta_Fields( 'movie' );
		$schema = $fields->get_field_schema()['properties'];

		foreach ( $values as $key => $value ) {
			if ( ! isset( $schema[ $key ] ) || ! str_starts_with( $key, Post_Meta::PREFIX ) ) {
				continue;
			}
			if ( null !== $value ) {
				if ( is_wp_error( rest_validate_value_from_schema( $value, $schema[ $key ], $key ) ) ) {
					continue;
				}
				$value = rest_sanitize_value_from_schema( $value, $schema[ $key ], $key );
				if ( is_wp_error( $value ) ) {
					continue;
				}
			}
			$fields->update_value( [ $key => $value ], $post_id );
		}
	}

	/**
	 * Save the terms the editor changed, in order.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param int   $post_id Movie id.
	 * @param array $terms   Term ids by unprefixed taxonomy key.
	 */
	private function save_terms( int $post_id, array $terms ) {

		foreach ( Taxonomies::keys() as $key ) {
			$taxonomy = get_taxonomy( Taxonomies::name( $key ) );
			if ( ! $taxonomy || ! isset( $terms[ $key ] ) || ! is_array( $terms[ $key ] ) || ! current_user_can( $taxonomy->cap->assign_terms ) ) {
				continue;
			}
			$ids = array_filter( wp_parse_id_list( $terms[ $key ] ), fn( $id ) => (bool) term_exists( $id, $taxonomy->name ) );
			wp_set_object_terms( $post_id, array_values( $ids ), $taxonomy->name );
		}
	}

	/**
	 * Whether the movie is available in the REST API, which the editor
	 * works with. A site can turn the block editor off by turning it off.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param WP_Post $post Edited movie.
	 *
	 * @return bool
	 */
	private function has_rest( WP_Post $post ) : bool {

		$post_type = get_post_type_object( $post->post_type );

		return $post_type && $post_type->show_in_rest;
	}
}
