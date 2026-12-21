<?php
/**
 * Define the 2.1 data reader.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Migration;

use function WPMovieLibrary\Support\Helpers\config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only access to what 2.1 stored.
 *
 * 3.0 never writes a 2.1 key (`docs/data-model-3.0.md`, 5.2): this class only
 * detects 2.1 data, reads 2.1 settings with their 2.1 defaults, and registers
 * the 2.1 taxonomies, hidden, so that their terms stay readable.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Legacy {

	/**
	 * 2.1 settings option.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const SETTINGS = 'wpmoly_settings';

	/**
	 * 2.1 taxonomies, registered under these bare names.
	 *
	 * @since 3.0.0
	 *
	 * @var string[]
	 */
	const TAXONOMIES = [ 'actor', 'collection', 'genre' ];

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Legacy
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
	 * @return Legacy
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

		add_action( 'init', [ $this, 'register_taxonomies' ], 5 );
	}

	/**
	 * Whether the site holds 2.1 data.
	 *
	 * 2.1 is detected by its settings option or by a movie imported by it.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return bool
	 */
	public function detected() : bool {

		global $wpdb;

		if ( false !== get_option( self::SETTINGS ) ) {
			return true;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off existence check of 2.1 data, no API for it.
		return (bool) $wpdb->get_var( $wpdb->prepare(
			"SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT 1",
			'_wpmoly_movie_tmdb_id'
		) );
	}

	/**
	 * Register the 2.1 taxonomies, hidden.
	 *
	 * Only while the site has 2.1 terms: no UI, no URL, no REST; 3.0 reads
	 * them to migrate movies and as display fallback. A taxonomy already
	 * registered (by another plugin using the same name) is left alone.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function register_taxonomies() {

		foreach ( $this->taxonomies() as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			register_taxonomy( $taxonomy, 'movie', [
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => false,
				'show_in_nav_menus'  => false,
				'show_in_rest'       => false,
				'show_tagcloud'      => false,
				'query_var'          => false,
				'rewrite'            => false,
				'sort'               => 'actor' === $taxonomy,
			] );
		}
	}

	/**
	 * 2.1 taxonomies holding terms of movies on this site, none when the
	 * site has no 2.1 data (another plugin may use the same names).
	 *
	 * Cached in an option, refreshed when 2.1 data is removed (a later,
	 * separate action).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string[]
	 */
	public function taxonomies() : array {

		global $wpdb;

		$taxonomies = get_option( 'wpmovielibrary_legacy_taxonomies' );
		if ( is_array( $taxonomies ) ) {
			return $taxonomies;
		}

		// `actor`, `collection` and `genre` are common names: only 2.1's
		// count, on a 2.1 site and with terms on movies.
		$taxonomies = [];
		if ( $this->detected() ) {
			$placeholders = implode( ', ', array_fill( 0, count( self::TAXONOMIES ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- taxonomies not registered yet; result stored in an option.
			$taxonomies   = $wpdb->get_col( $wpdb->prepare(
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- placeholders built above.
				"SELECT DISTINCT tt.taxonomy FROM {$wpdb->term_taxonomy} tt
				INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE tt.taxonomy IN ( {$placeholders} ) AND p.post_type = %s",
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				...[ ...self::TAXONOMIES, 'movie' ]
			) );
		}

		update_option( 'wpmovielibrary_legacy_taxonomies', $taxonomies, true );

		return $taxonomies;
	}

	/**
	 * Read a 2.1 setting.
	 *
	 * 2.1 only stores settings saved at least once; a missing key holds its
	 * 2.1 default (`config/legacy.php`).
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key 2.1 key, without its `wpmoly-` prefix.
	 *
	 * @return mixed
	 */
	public function setting( string $key ) {

		$settings = get_option( self::SETTINGS, [] );

		if ( is_array( $settings ) && array_key_exists( "wpmoly-{$key}", $settings ) ) {
			return $settings[ "wpmoly-{$key}" ];
		}

		return $this->default( $key );
	}

	/**
	 * 2.1 default of a setting.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key 2.1 key, without its `wpmoly-` prefix.
	 *
	 * @return mixed Null when unknown.
	 */
	public function default( string $key ) {

		$defaults = (array) config( 'legacy.defaults', [] );

		return $defaults[ $key ] ?? null;
	}

	/**
	 * Whether a 2.1 setting was changed from its 2.1 default.
	 *
	 * Redux stores switches as `1`/`"1"`/`true` and lists in any order:
	 * scalars are compared as strings, lists as sorted values.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $key 2.1 key, without its `wpmoly-` prefix.
	 *
	 * @return bool
	 */
	public function changed( string $key ) : bool {

		$settings = get_option( self::SETTINGS, [] );
		if ( ! is_array( $settings ) || ! array_key_exists( "wpmoly-{$key}", $settings ) ) {
			return false;
		}

		$value   = $settings[ "wpmoly-{$key}" ];
		$default = $this->default( $key );

		if ( is_array( $value ) || is_array( $default ) ) {
			$value   = array_map( 'strval', array_values( (array) $value ) );
			$default = array_map( 'strval', array_values( (array) $default ) );
			sort( $value );
			sort( $default );
			return $value !== $default;
		}

		if ( is_bool( $value ) ) {
			$value = (int) $value;
		}

		$translated = (array) config( 'legacy.translated', [] );
		if ( isset( $translated[ $key ] ) && 1 === preg_match( $translated[ $key ], (string) $value ) ) {
			return false;
		}

		return (string) $value !== (string) $default;
	}
}
