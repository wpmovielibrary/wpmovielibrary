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
use WPMovieLibrary\Admin\Permalinks;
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
	 * Template engine instance.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var Template
	 */
	private Template $template_engine;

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
		} elseif ( 'edit.php' === $hook_suffix ) {
			wp_enqueue_style( 'wpmovielibrary-index' );
		} elseif ( 'wpmovielibrary-settings' === $page ) {
			wp_enqueue_style( 'wpmovielibrary-settings' );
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
		wp_register_style( 'wpmovielibrary-index', WPMOLY_URL . 'admin/assets/css/index.css',         [ 'wpmovielibrary-common' ], $this->version );
		wp_register_style( 'wpmovielibrary-settings', WPMOLY_URL . 'admin/assets/css/settings.css',   [ 'wpmovielibrary-common' ], $this->version );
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
		wp_register_script( 'wpmovielibrary-dashboard', WPMOLY_URL . 'admin/assets/js/dashboard.js', [ 'wp-api-fetch' ], $this->version, true );
		wp_register_script( 'wpmovielibrary-importer', WPMOLY_URL . 'admin/assets/js/importer.js', [ 'wp-api-fetch', 'wp-i18n' ], $this->version, true );
		wp_set_script_translations( 'wpmovielibrary-importer', 'wpmovielibrary', WPMOLY_PATH . 'languages' );
		wp_register_script( 'wpmovielibrary-settings', WPMOLY_URL . 'admin/assets/js/settings.js', [], $this->version, true );
	}

	/**
	 * Register the plugin dashboard page.
	 *
	 * @since 3.0.0
	 * 
	 * @access public
	 */
	public function menu() {

		// Hook suffixes depend on the translated menu title: keep the
		// ones WordPress returns, by page slug, and compare against them.
		$this->pages = array_filter( [
			'wpmovielibrary'          => add_menu_page( __( 'My Movie Library', 'wpmovielibrary' ), __( 'My Movie Library', 'wpmovielibrary' ), 'manage_options', 'wpmovielibrary', [ $this, 'dashboard' ], 'dashicons-video-alt3', 30 ),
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
	 * Plugin post indexes.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function indexes() {

		global $post_type;

		$mode = sanitize_key( $_GET['mode'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view switch, no write.
		if ( 'classic' === $mode ) {
			return;
		}

		$current_screen = get_current_screen();
		$post_type_object = get_post_type_object( $post_type );

		if ( 'edit' === $current_screen->base && 'wpmovielibrary' === $current_screen->parent_base && in_array( $current_screen->post_type, [ 'movie' ] ) ) {

			$posts_per_page = get_user_meta( get_current_user_id(), 'edit_movie_per_page', true );
			if ( empty( $posts_per_page ) ) {
				$posts_per_page = 20;
			}

			// Escaped inside the template ({{ }}).
			$html = $this->template()->render( 'index', [
				'plugin_page' => 'wpmovielibrary-index',
				'hook_suffix' => get_current_screen()->id,
				'post_type' => $post_type,
				'post_type_label' => $post_type_object->label,
				'post_type_labels' => $post_type_object->labels,
				'posts_per_page' => $posts_per_page,
			] );
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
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

	/**
	 * Get the template engine instance.
	 * 
	 * Render an index view injected into a native WordPress list screen
	 * (e.g. /wp-admin/edit.php?post_type=movie) via the all_admin_notices hook.
	 * Unlike dashboard/settings/importer, this is not a standalone admin page —
	 * it overrides an existing WP screen and must stay in Backstage rather than
	 * admin/pages/.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return Template
	 */
	private function template() {

		if ( isset( $this->template_engine ) ) {
			return $this->template_engine;
		}

		require_once WPMOLY_PATH . 'includes/support/class-template.php';

		$this->template_engine = new Template(
			template_dir: WPMOLY_PATH . 'admin/templates',
			cache_dir: wp_upload_dir()['basedir'] . '/wpmovielibrary/cache/' . sanitize_file_name( WPMOLY_VERSION ),
			cache: ! ( defined( 'WP_DEBUG' ) && WP_DEBUG )
		);

		return $this->template_engine;
	}
}
