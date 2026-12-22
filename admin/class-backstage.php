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

use WPMovieLibrary\Admin\About as AboutPage;
use WPMovieLibrary\Admin\Dashboard;
use WPMovieLibrary\Admin\Settings as SettingsPage;
use WPMovieLibrary\Admin\Importer;
use WPMovieLibrary\Admin\Metabox;
use WPMovieLibrary\Admin\Movies as MoviesPage;
use WPMovieLibrary\Admin\Permalinks;
use WPMovieLibrary\Migration\Migration;
use WPMovieLibrary\Query\Movies as MovieQuery;
use WPMovieLibrary\Registrars\Taxonomies;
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
		add_filter( 'parent_file',            [ $this, 'parent_file' ] );
		add_filter( 'dashboard_glance_items', [ $this, 'dashboard_glance_items' ] );
		add_action( 'admin_init',             [ $this, 'about_redirect' ] );
		add_action( 'admin_head',             [ $this, 'hide_about' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( WPMOLY_PATH . 'wpmovielibrary.php' ), [ $this, 'plugin_action_links' ] );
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
		require_once WPMOLY_PATH . 'admin/pages/class-about.php';
		require_once WPMOLY_PATH . 'admin/class-metabox.php';

		Metabox::get_instance();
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
		} elseif ( 'wpmovielibrary-about' === $page ) {
			wp_enqueue_style( 'wpmovielibrary-about' );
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
			wp_enqueue_script( 'wpmovielibrary-dashboard' );
			wp_enqueue_script( 'wpmovielibrary-alpine' );
		} elseif ( 'wpmovielibrary-importer' === $page ) {
			wp_enqueue_script( 'wpmovielibrary-importer' );
			wp_enqueue_script( 'wpmovielibrary-alpine' );
		} elseif ( 'wpmovielibrary-settings' === $page ) {
			wp_enqueue_script( 'wpmovielibrary-settings' );
			wp_enqueue_script( 'wpmovielibrary-alpine' );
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
		wp_register_style( 'wpmovielibrary-about', WPMOLY_URL . 'admin/assets/css/about.css',         [ 'wpmovielibrary-common' ], $this->version );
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
			// Taken out of the menu before it is printed (`hide_about()`),
			// so the page keeps its title and opens the menu: reached from
			// the admin bar, the plugin header, the plugins screen and once
			// after an update.
			'wpmovielibrary-about'    => add_submenu_page( 'wpmovielibrary', __( 'About wpMovieLibrary', 'wpmovielibrary' ), __( 'About wpMovieLibrary', 'wpmovielibrary' ), $this->about_capability(), 'wpmovielibrary-about', [ $this, 'about' ] ),
		] );

		// First submenu entry: the dashboard, under a shorter label.
		add_submenu_page( 'wpmovielibrary', __( 'My Movie Library', 'wpmovielibrary' ), __( 'Dashboard', 'wpmovielibrary' ), 'manage_options', 'wpmovielibrary', [ $this, 'dashboard' ], 0 );

		// The general taxonomies, after the movie list, as in 2.1. WordPress
		// adds them under the post type's own menu only, which the movie
		// type does not have. The slugs are spelled as core spells its own
		// (`&amp;`), so the screen's `$submenu_file` matches them. Collections
		// come first, then genres and people; any other general taxonomy
		// follows in its configuration order.
		$keys     = array_unique( array_merge( [ 'collection', 'genre', 'actor', 'director' ], Taxonomies::keys( 'general' ) ) );
		$keys     = array_intersect( $keys, Taxonomies::keys( 'general' ) );
		$position = 2;
		foreach ( array_map( [ Taxonomies::class, 'name' ], $keys ) as $name ) {
			$taxonomy = get_taxonomy( $name );
			if ( ! $taxonomy || ! $taxonomy->show_ui ) {
				continue;
			}

			add_submenu_page( 'wpmovielibrary', $taxonomy->labels->name, $taxonomy->labels->menu_name, $taxonomy->cap->manage_terms, 'edit-tags.php?taxonomy=' . $name . '&amp;post_type=movie', '', $position++ );
		}
	}

	/**
	 * Open the plugin menu on the plugin's taxonomy screens: core opens the
	 * post type's own menu, which the movie type does not have.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $parent_file Parent menu slug of the current screen.
	 *
	 * @return string
	 */
	public function parent_file( $parent_file ) {

		$screen = get_current_screen();

		if ( $screen && in_array( $screen->base, [ 'edit-tags', 'term' ], true ) && in_array( $screen->taxonomy, Taxonomies::names(), true ) ) {
			return 'wpmovielibrary';
		}

		return $parent_file;
	}

	/**
	 * Capability to see the about page: anyone who can edit movies, as
	 * the admin bar menu.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string
	 */
	private function about_capability() : string {

		$movie = get_post_type_object( 'movie' );

		return $movie ? $movie->cap->edit_posts : 'edit_posts';
	}

	/**
	 * Open the about page once after the plugin was installed or updated
	 * to a new minor version (`Migration::ABOUT`), on the next admin
	 * screen of a user who may see it. Not inside an update screen (its
	 * iframe would show the page) nor after a bulk activation.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function about_redirect() {

		global $pagenow;

		if ( ! get_option( Migration::ABOUT ) || wp_doing_ajax() || is_network_admin() || in_array( $pagenow, [ 'update.php', 'update-core.php' ], true ) || ! current_user_can( $this->about_capability() ) ) {
			return;
		}

		delete_option( Migration::ABOUT );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, set by core after a bulk activation.
		if ( isset( $_GET['activate-multi'] ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=wpmovielibrary-about' ) );
		exit;
	}

	/**
	 * Settings and About links on the plugins screen, before Deactivate.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string[] $links Action links.
	 *
	 * @return string[]
	 */
	public function plugin_action_links( $links ) {

		$own = [];

		if ( current_user_can( 'manage_options' ) ) {
			$own['settings'] = '<a href="' . esc_url( admin_url( 'admin.php?page=wpmovielibrary-settings' ) ) . '">' . esc_html__( 'Settings', 'wpmovielibrary' ) . '</a>';
		}

		if ( current_user_can( $this->about_capability() ) ) {
			$own['about'] = '<a href="' . esc_url( admin_url( 'admin.php?page=wpmovielibrary-about' ) ) . '">' . esc_html__( 'About', 'wpmovielibrary' ) . '</a>';
		}

		return array_merge( $own, (array) $links );
	}

	/**
	 * Take the about page out of the menu: registered in it for its title
	 * and its parent, it is not a menu entry.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function hide_about() {

		remove_submenu_page( 'wpmovielibrary', 'wpmovielibrary-about' );
	}

	/**
	 * About page callback.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function about() {

		( new AboutPage )();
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
