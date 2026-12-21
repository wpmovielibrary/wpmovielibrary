<?php
/**
 * Define the admin plugin class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Admin\Dashboard;
use WPMovieLibrary\Admin\Settings as SettingsPage;
use WPMovieLibrary\Admin\Importer;
use WPMovieLibrary\Admin\Movies as MoviesPage;
use WPMovieLibrary\Admin\Permalinks;
use WPMovieLibrary\Query\Movies as MovieQuery;
use WPMovieLibrary\Support\Template;

/**
 * Load the plugin's admin features.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Backstage {

	/**
	 * Plugin version.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string
	 */
	private string $version = WPMOLY_VERSION;

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Backstage
	 */
	private static $_instance = null;

	/**
	 * Registered admin pages.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array
	 */
	private array $pages = [];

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
	 * @return Backstage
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

		$this->load_dependencies();

		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_styles' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );

		add_action( 'admin_menu',             [ $this, 'menu' ] );
		add_filter( 'dashboard_glance_items', [ $this, 'dashboard_glance_items' ] );
		add_filter( 'admin_body_class',       [ $this, 'body_class' ] );
		add_action( 'all_admin_notices',      [ $this, 'indexes' ], 9999 );
		add_action( 'load-options-permalink.php', [ $this, 'permalinks' ] );
	}

	/**
	 * Load plugin's public requirements.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function load_dependencies() {

		require_once WPMOLY_PATH . 'admin/traits/trait-renderable.php';
		require_once WPMOLY_PATH . 'admin/pages/class-dashboard.php';
		require_once WPMOLY_PATH . 'admin/pages/class-settings.php';
		require_once WPMOLY_PATH . 'admin/pages/class-importer.php';
		require_once WPMOLY_PATH . 'admin/pages/class-movies.php';
		require_once WPMOLY_PATH . 'admin/pages/class-permalinks.php';
	}

	/**
	 * Enqueue admin-side styles.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_styles( $hook_suffix ) {

		$this->register_styles();

		$page = $this->page( $hook_suffix );

		if ( 'wpmovielibrary' === $page ) {
			wp_enqueue_style( 'wpmovielibrary-common' );
			wp_enqueue_style( 'wpmovielibrary-dashboard' );
		} elseif ( 'wpmovielibrary-importer' === $page ) {
			wp_enqueue_style( 'wpmovielibrary-importer' );
		} elseif ( 'wpmovielibrary-settings' === $page ) {
			wp_enqueue_style( 'wpmovielibrary-settings' );
		} elseif ( 'edit.php' === $hook_suffix && $this->is_movie_list() ) {
			wp_enqueue_style( $this->is_classic_list() ? 'wpmovielibrary-common' : 'wpmovielibrary-movies' );
		}
	}

	/**
	 * Enqueue admin-side scripts.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_scripts( $hook_suffix ) {

		$this->register_scripts();

		$page = $this->page( $hook_suffix );

		if ( 'wpmovielibrary' === $page ) {
			wp_enqueue_script( 'wpmovielibrary-common' );
			wp_enqueue_script( 'wpmovielibrary-dashboard' );
			wp_enqueue_script( 'wpmovielibrary-alpine' );
		} elseif ( 'wpmovielibrary-importer' === $page ) {
			wp_enqueue_script( 'wpmovielibrary-importer' );
			wp_enqueue_script( 'wpmovielibrary-alpine' );
		} elseif ( 'wpmovielibrary-settings' === $page ) {
			wp_enqueue_script( 'wpmovielibrary-settings' );
			wp_enqueue_script( 'wpmovielibrary-alpine' );
		} elseif ( in_array( $hook_suffix, [ 'edit-tags.php', 'term.php' ], true ) && str_starts_with( (string) ( get_current_screen()->taxonomy ?? '' ), 'wpmoly_' ) ) {
			// Keeps the plugin menu open on its taxonomy screens.
			wp_enqueue_script( 'wpmovielibrary-common' );
		} elseif ( 'edit.php' === $hook_suffix && $this->is_movie_list() && ! $this->is_classic_list() ) {
			wp_enqueue_script( 'wpmovielibrary-movies' );
			wp_enqueue_script( 'wpmovielibrary-alpine' );
		}
	}

	/**
	 * Register admin-side styles.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function register_styles() {

		wp_register_style( 'wpmovielibrary-common', WPMOLY_URL . 'admin/assets/css/common.css', [], $this->version );
		wp_register_style( 'wpmovielibrary-dashboard', WPMOLY_URL . 'admin/assets/css/dashboard.css', [ 'wpmovielibrary-common' ], $this->version );
		wp_register_style( 'wpmovielibrary-importer', WPMOLY_URL . 'admin/assets/css/importer.css',   [ 'wpmovielibrary-common' ], $this->version );
		wp_register_style( 'wpmovielibrary-settings', WPMOLY_URL . 'admin/assets/css/settings.css',   [ 'wpmovielibrary-common' ], $this->version );
		wp_register_style( 'wpmovielibrary-movies', WPMOLY_URL . 'admin/assets/css/movies.css',       [ 'wpmovielibrary-common' ], $this->version );
	}

	/**
	 * Register admin-side scripts.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function register_scripts() {

		// Alpine.js, shipped with the plugin (WordPress.org forbids CDN
		// scripts). Deferred: page scripts register their components on
		// `alpine:init` before it starts. The unminified build is used with
		// SCRIPT_DEBUG.
		$alpine = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? 'alpine.js' : 'alpine.min.js';
		wp_register_script( 'wpmovielibrary-alpine', WPMOLY_URL . 'admin/assets/js/vendor/alpinejs/' . $alpine, [], '3.17.6', [ 'in_footer' => true, 'strategy' => 'defer' ] );

		wp_register_script( 'wpmovielibrary-common', WPMOLY_URL . 'admin/assets/js/common.js', [], $this->version, true );
		wp_register_script( 'wpmovielibrary-dashboard', WPMOLY_URL . 'admin/assets/js/dashboard.js', [ 'wp-api-fetch', 'wp-i18n' ], $this->version, true );
		wp_register_script( 'wpmovielibrary-importer', WPMOLY_URL . 'admin/assets/js/importer.js', [ 'wp-api-fetch', 'wp-i18n' ], $this->version, true );
		wp_set_script_translations( 'wpmovielibrary-importer', 'wpmovielibrary', WPMOLY_PATH . 'languages' );
		wp_register_script( 'wpmovielibrary-settings', WPMOLY_URL . 'admin/assets/js/settings.js', [], $this->version, true );
		wp_register_script( 'wpmovielibrary-movies', WPMOLY_URL . 'admin/assets/js/movies.js', [ 'wp-api-fetch', 'wp-i18n', 'wp-url' ], $this->version, true );
		wp_set_script_translations( 'wpmovielibrary-movies', 'wpmovielibrary', WPMOLY_PATH . 'languages' );
	}

	/**
	 * Register the plugin dashboard page.
	 *
	 * @since 3.0.0
	 * 
	 * @access public
	 */
	public function menu() {

		// Menu icon: the logo mark, black, as a data URI that WordPress
		// recolours to match the admin colour scheme.
		$icon = 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( WPMOLY_PATH . 'admin/assets/images/menu-icon.svg' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

		// Hook suffixes depend on the translated menu title: keep the
		// ones WordPress returns, by page slug, and compare against them.
		$this->pages = array_filter( [
			'wpmovielibrary'          => add_menu_page( __( 'My Movie Library', 'wpmovielibrary' ), __( 'My Movie Library', 'wpmovielibrary' ), 'manage_options', 'wpmovielibrary', [ $this, 'dashboard' ], $icon, 30 ),
			'wpmovielibrary-importer' => add_submenu_page( 'wpmovielibrary', __( 'Import Movies', 'wpmovielibrary' ), __( 'Import Movies', 'wpmovielibrary' ), 'manage_options', 'wpmovielibrary-importer', [ $this, 'importer' ], 50 ),
			'wpmovielibrary-settings' => add_submenu_page( 'wpmovielibrary', __( 'Settings', 'wpmovielibrary' ), __( 'Settings', 'wpmovielibrary' ), 'manage_options', 'wpmovielibrary-settings', [ $this, 'settings' ], 100 ),
		] );

		// First submenu entry: the dashboard, under a shorter label.
		add_submenu_page( 'wpmovielibrary', __( 'My Movie Library', 'wpmovielibrary' ), __( 'Dashboard', 'wpmovielibrary' ), 'manage_options', 'wpmovielibrary', [ $this, 'dashboard' ], 0 );
	}

	/**
	 * Slug of the plugin page matching a hook suffix.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $hook_suffix Admin page hook suffix.
	 *
	 * @return string Page slug, or an empty string for other screens.
	 */
	private function page( $hook_suffix ) : string {

		return (string) array_search( $hook_suffix, $this->pages, true );
	}

	/**
	 * Plugin dashboard page callback.
	 *
	 * @since 3.0.0
	 * 
	 * @access public
	 */
	public function dashboard() {

		( new Dashboard )();
	}

	/**
	 * Plugin importer page callback.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function importer() {

		( new Importer )();
	}

	/**
	 * Settings → Permalinks screen callback: the plugin's URL bases.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function permalinks() {

		( new Permalinks )();
	}

	/**
	 * Plugin settings page callback.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function settings() {

		( new SettingsPage )();
	}

	/**
	 * Whether the current screen is the movie list (core list table of
	 * movies).
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return bool
	 */
	private function is_movie_list() : bool {

		$screen = get_current_screen();

		return $screen && 'edit' === $screen->base && 'movie' === $screen->post_type;
	}

	/**
	 * Whether the core movie list was asked for (`mode=classic`), or a
	 * filter only it can show.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return bool
	 */
	private function is_classic_list() : bool {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- view switch, no write.
		if ( 'classic' === sanitize_key( wp_unslash( $_GET['mode'] ?? '' ) ) ) {
			return true;
		}

		// Filters of the core list the plugin's list cannot show: the core
		// list answers links made for it (author, month, trash and the
		// other statuses the plugin's list leaves out).
		$status  = sanitize_key( wp_unslash( $_GET['post_status'] ?? '' ) );
		$classic = ! empty( $_GET['author'] ) || ! empty( $_GET['m'] ) || ( '' !== $status && ! in_array( $status, MovieQuery::get_instance()->statuses(), true ) );
		// phpcs:enable

		return $classic;
	}

	/**
	 * Movie list screen: the plugin's movie list over the core list table,
	 * or the plugin header alone above it with `mode=classic`.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function indexes() {

		if ( ! $this->is_movie_list() ) {
			return;
		}

		if ( ! $this->is_classic_list() ) {
			( new MoviesPage )();
			return;
		}

		require_once WPMOLY_PATH . 'includes/support/class-template.php';

		$engine = new Template( WPMOLY_PATH . 'admin/templates' );
		// Escaped inside the template.
		echo $engine->render( 'layout', [ 'hook_suffix' => 'edit-movie', 'post_type' => 'movie' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Add custom body classes.
	 *
	 * @since 3.0.0
	 * 
	 * @access public
	 *
	 * @param string $classes
	 *
	 * @return string
	 */
	public function body_class( $classes ) {
		
		foreach ( $this->pages as $page ) {
			if ( ! is_string( $page ) || '' === $page ) {
				continue;
			}

			if ( false !== stripos( get_current_screen()->id, $page ) ) {
				$classes .= ' wpmovielibrary-dashboard';
				return $classes;
			}
		}

		// The core list keeps its Screen Options (columns, items per page).
		if ( $this->is_movie_list() && $this->is_classic_list() ) {
			$classes .= ' wpmovielibrary-classic-list';
		}

		return $classes;
	}

	/**
	 * Add a new item to the Right Now Dashboard Widget
	 *
	 * @since 3.0.0
	 * 
	 * @access public
	 *
	 * @param array $items
	 *
	 * @return array
	 */
	public function dashboard_glance_items( $items = [] ) {

		$movies = wp_count_posts( 'movie' );

		$items[] = sprintf(
			'<a class="movie-count" href="%s">%s</a>',
			esc_url( admin_url( 'edit.php?post_type=movie' ) ),
			/* translators: %s: number of published movies */
			esc_html( sprintf( _n( '%s movie', '%s movies', $movies->publish, 'wpmovielibrary' ), number_format_i18n( $movies->publish ) ) )
		);

		return $items;
	}
}
