<?php
/**
 * Define the plugin settings class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Display\Composition;
use function WPMovieLibrary\Support\Helpers\config;

/**
 * Manage the plugin's settings.
 *
 * Stores a single nested option (`wpmovielibrary_settings`) and exposes a
 * dot-notation accessor. The available settings, their defaults and their
 * sanitizers are declared in `config/settings.php`; see
 * `docs/settings-3.0.md`. The 2.1 option (`wpmoly_settings`) is never written.
 *
 * Form submissions are handled directly through `admin-post.php` rather than
 * the WordPress Settings API.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Settings {

	/**
	 * Option name in the WordPress options table.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const OPTION = 'wpmovielibrary_settings';

	/**
	 * Action name handled through admin-post.php.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const SAVE_ACTION = 'wpmovielibrary_save_settings';

	/**
	 * Settings schema, from `config/settings.php`, flattened to dot-notation
	 * keys.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array
	 */
	private array $schema = [];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Settings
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
	 * @return Settings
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

		foreach ( (array) config( 'settings', [] ) as $group => $settings ) {
			foreach ( $settings as $key => $definition ) {
				$this->schema[ "{$group}.{$key}" ] = $definition;
			}
		}

		add_action( 'admin_post_' . self::SAVE_ACTION, [ $this, 'save' ] );
	}

	/**
	 * Read a setting using dot notation.
	 *
	 * Returns the stored value, else the default declared in the schema, else
	 * `$default` (for keys the schema does not declare).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key     Dot-notation key, e.g. `tmdb.api_key`.
	 * @param mixed  $default Value returned for an unknown key.
	 *
	 * @return mixed
	 */
	public function get( string $key, mixed $default = null ) {

		$value = get_option( self::OPTION, [] );

		foreach ( explode( '.', $key ) as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return $this->has( $key ) ? $this->default( $key ) : $default;
			}
			$value = $value[ $segment ];
		}

		return $value;
	}

	/**
	 * Whether the schema declares a setting.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key Dot-notation key.
	 *
	 * @return bool
	 */
	public function has( string $key ) : bool {

		return isset( $this->schema[ $key ] );
	}

	/**
	 * Default value of a setting.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key Dot-notation key.
	 *
	 * @return mixed
	 */
	public function default( string $key ) {

		$default = $this->schema[ $key ]['default'] ?? null;

		return $default instanceof \Closure ? $default() : $default;
	}

	/**
	 * The settings schema, flattened to dot-notation keys.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array
	 */
	public function schema() : array {

		return $this->schema;
	}

	/**
	 * Update settings.
	 *
	 * Only declared settings are stored; each value goes through its
	 * sanitizer, and a value that sanitizes to nothing falls back to the
	 * default. Settings absent from `$values` are left as they are.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param array $values Values indexed by dot-notation key.
	 *
	 * @return bool Whether the option was updated.
	 */
	public function update( array $values ) : bool {

		$stored = get_option( self::OPTION, [] );
		if ( ! is_array( $stored ) ) {
			$stored = [];
		}

		foreach ( $values as $key => $value ) {
			if ( ! $this->has( $key ) ) {
				continue;
			}

			$value = $this->sanitize( $key, $value );

			[ $group, $name ] = explode( '.', $key, 2 );
			$stored[ $group ][ $name ] = $value;
		}

		return update_option( self::OPTION, $stored );
	}

	/**
	 * Sanitize a value for a setting.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $key   Dot-notation key.
	 * @param mixed  $value Raw value.
	 *
	 * @return mixed
	 */
	private function sanitize( string $key, $value ) {

		$definition = $this->schema[ $key ];

		if ( 'bool' === ( $definition['type'] ?? 'string' ) ) {
			return (bool) $value;
		}

		if ( ! is_scalar( $value ) ) {
			return $this->default( $key );
		}

		$value = isset( $definition['sanitize'] ) ? call_user_func( $definition['sanitize'], $value ) : sanitize_text_field( (string) $value );

		if ( isset( $definition['choices'] ) && ! in_array( $value, $definition['choices'], true ) ) {
			return $this->default( $key );
		}

		// An empty API key is meaningful (use the relay); anything else
		// empty means the input was not valid.
		if ( '' === $value && '' !== $this->default( $key ) ) {
			return $this->default( $key );
		}

		return $value;
	}

	/**
	 * Create a published page for each archive that has none, and choose
	 * it: "Movies", "Collections", "Genres", "Actors", "Directors".
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function create_archive_pages() {

		if ( ! current_user_can( 'publish_pages' ) ) {
			return;
		}

		$titles = [
			// Not "Movies": its address would be the movie archive's.
			'movie'      => __( 'Movie library', 'wpmovielibrary' ),
			'collection' => __( 'Collections', 'wpmovielibrary' ),
			'genre'      => __( 'Genres', 'wpmovielibrary' ),
			'actor'      => __( 'Actors', 'wpmovielibrary' ),
			'director'   => __( 'Directors', 'wpmovielibrary' ),
		];

		$values = [];
		foreach ( $titles as $key => $title ) {
			$page = (int) $this->get( "archives.{$key}" );
			if ( $page && 'page' === get_post_type( $page ) && 'trash' !== get_post_status( $page ) ) {
				continue;
			}
			$id = wp_insert_post( [
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => $title,
			] );
			if ( $id && ! is_wp_error( $id ) ) {
				$values[ "archives.{$key}" ] = $id;
			}
		}

		if ( $values ) {
			$this->update( $values );
		}
	}

	/**
	 * Handle the settings form submission.
	 *
	 * Verifies nonce and capability, stores the submitted settings and
	 * redirects back to the settings screen.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function save() {

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage settings.', 'wpmovielibrary' ), '', [ 'response' => 403 ] );
		}

		check_admin_referer( self::SAVE_ACTION );

		// Every value is validated against the schema by update(): unknown
		// keys are dropped, each known key goes through its sanitizer.
		$raw = isset( $_POST[ self::OPTION ] ) && is_array( $_POST[ self::OPTION ] ) ? wp_unslash( $_POST[ self::OPTION ] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$values = [];
		foreach ( $raw as $group => $settings ) {
			// Permalinks are saved from Settings → Permalinks, which
			// flushes the rewrite rules.
			if ( 'permalinks' === $group || ! is_array( $settings ) ) {
				continue;
			}
			foreach ( $settings as $name => $value ) {
				$values[ "{$group}.{$name}" ] = $value;
			}
		}

		// The page never shows the TMDb key: an empty field keeps it, the
		// checkbox removes it.
		if ( ! empty( $values['tmdb.api_key_remove'] ) ) {
			$values['tmdb.api_key'] = '';
		} elseif ( '' === trim( (string) ( $values['tmdb.api_key'] ?? '' ) ) ) {
			unset( $values['tmdb.api_key'] );
		}
		unset( $values['tmdb.api_key_remove'] );

		$this->update( $values );

		if ( ! empty( $_POST['wpmovielibrary_create_archives'] ) ) {
			$this->create_archive_pages();
		}

		// To the block editor, on the new composition.
		if ( ! empty( $_POST['wpmovielibrary_create_composition'] ) ) {
			$composition = Composition::get_instance()->create();
			if ( $composition ) {
				wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $composition ) );
				exit;
			}
		}

		wp_safe_redirect( add_query_arg(
			[
				'page'    => 'wpmovielibrary-settings',
				'updated' => 'true',
			],
			admin_url( 'admin.php' )
		) );
		exit;
	}
}
