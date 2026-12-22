<?php
/**
 * The file that defines the core plugin class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Define the main plugin class.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Library {

	/**
	 * Plugin instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Library
	 */
	private static $_instance = null;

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
	 * Front stage instance.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var Frontstage
	 */
	private ?Frontstage $frontstage = null;

	/**
	 * Back stage instance.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var Backstage
	 */
	private ?Backstage $backstage = null;

	/**
	 * Settings instance.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var Settings
	 */
	private ?Settings $settings = null;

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
	 * @return Library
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

		// Actions.
		add_action( 'plugins_loaded', [ $this, 'run' ] );
		add_action( 'init', [ $this, 'load_textdomain' ], 0 );

		add_action( 'wpmovielibrary/run', [ $this, 'rehearsal' ] );
		add_action( 'wpmovielibrary/run', [ $this, 'background' ] );
		add_action( 'wpmovielibrary/run', [ $this, 'foreground' ] );
		add_action( 'wpmovielibrary/run', [ $this, 'admin_bar' ] );
		add_action( 'wpmovielibrary/run', [ $this, 'legacy' ] );
	}

	/**
	 * Load the translations.
	 *
	 * A language pack from translate.wordpress.org comes first; the
	 * translations shipped in `languages/` fill in what it lacks, or stand in
	 * for it when there is none. Runs before the version check (`init` 1),
	 * whose notices are translated.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function load_textdomain() {

		$locale = determine_locale();
		load_textdomain( 'wpmovielibrary', WP_LANG_DIR . "/plugins/wpmovielibrary-{$locale}.mo", $locale );
		load_textdomain( 'wpmovielibrary', WPMOLY_PATH . "languages/wpmovielibrary-{$locale}.mo", $locale );
	}

	/**
	 * Load features that should be available in both the admin and public
	 * areas of the plugin.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function rehearsal() {

		require_once WPMOLY_PATH . 'includes/support/helpers.php';

		// Settings first: registrars read the permalink settings, and the
		// TMDb client reads its API key from them during REST requests.
		require_once WPMOLY_PATH . 'includes/class-settings.php';

		$this->settings = Settings::get_instance();

		require_once WPMOLY_PATH . 'includes/registrars/class-post-types.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-post-statuses.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-post-meta.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-taxonomies.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-term-meta.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-blocks.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-patterns.php';

		// Taxonomies before post types: rewrite rules follow registration
		// order, and the details archives (`/movies/media/dvd/`) must match
		// before the movie rules, whose attachment rule takes any
		// `/movies/{a}/{b}/`.
		$registrars = [
			Registrars\Taxonomies::class,
			Registrars\Post_Types::class,
			Registrars\Post_Statuses::class,
			Registrars\Post_Meta::class,
			Registrars\Term_Meta::class,
			Registrars\Blocks::class,
			Registrars\Patterns::class,
		];

		foreach ( $registrars as $registrar ) {
			$registrar::get_instance();
		}

		// TMDb layer and REST routes. TMDb calls are made server-side only, so
		// the API key never reaches the client.
		require_once WPMOLY_PATH . 'includes/tmdb/class-client.php';
		require_once WPMOLY_PATH . 'includes/tmdb/class-mapper.php';
		require_once WPMOLY_PATH . 'includes/tmdb/class-movie-importer.php';
		require_once WPMOLY_PATH . 'includes/tmdb/class-images.php';
		require_once WPMOLY_PATH . 'includes/import/class-manager.php';
		require_once WPMOLY_PATH . 'includes/import/class-enrichment.php';
		require_once WPMOLY_PATH . 'includes/import/class-term-backfill.php';
		require_once WPMOLY_PATH . 'includes/query/class-movies.php';
		require_once WPMOLY_PATH . 'includes/rest/class-controller.php';

		REST\Controller::get_instance();
		TMDb\Images::get_instance();
		Import\Term_Backfill::get_instance();

		// Register the dashboard taxonomy statistics cache invalidation. Done
		// here — always, not just in the admin — so movie saves and term changes
		// performed over the REST API (block editor, importer) bust the cache
		// too. The callbacks are static, so the page class is never instantiated
		// just to wire the hooks.
		require_once WPMOLY_PATH . 'admin/traits/trait-renderable.php';
		require_once WPMOLY_PATH . 'admin/pages/class-dashboard.php';

		Admin\Dashboard::register_cache_invalidation();

		// 2.1 → 3.0 migration: the version check runs at `init` priority 1,
		// before the registrars read the settings it seeds.
		require_once WPMOLY_PATH . 'includes/migration/class-legacy.php';
		require_once WPMOLY_PATH . 'includes/migration/class-settings-migrator.php';
		require_once WPMOLY_PATH . 'includes/migration/class-movie-migrator.php';
		require_once WPMOLY_PATH . 'includes/migration/class-migration.php';

		Migration\Legacy::get_instance();
		Migration\Migration::get_instance();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once WPMOLY_PATH . 'includes/cli/class-command.php';

			CLI\Command::get_instance();
		}
	}

	/**
	 * Load admin features.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function background() {

		if ( ! is_admin() ) {
			return false;
		}

		require_once WPMOLY_PATH . 'admin/class-backstage.php';

		$this->backstage = Backstage::get_instance();
	}

	/**
	 * Load public features.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function foreground() {

		require_once WPMOLY_PATH . 'public/class-frontstage.php';

		$this->frontstage = Frontstage::get_instance();
	}

	/**
	 * Load the admin bar menu, on both sides.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function admin_bar() {

		require_once WPMOLY_PATH . 'includes/class-admin-bar.php';

		Admin_Bar::get_instance();
	}

	/**
	 * Define the 2.1 PHP API (functions, `WPMOLY_*` classes, format
	 * filters) for themes written for 2.1: on a site that ran 2.1, while
	 * the `display.legacy_api` setting is on. Runs on `plugins_loaded`,
	 * before themes load.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function legacy() {

		require_once WPMOLY_PATH . 'includes/legacy/class-api.php';

		if ( ! Legacy\API::wanted() ) {
			return;
		}

		require_once WPMOLY_PATH . 'includes/legacy/functions.php';
		require_once WPMOLY_PATH . 'includes/legacy/class-wpmoly-movies.php';
		require_once WPMOLY_PATH . 'includes/legacy/class-wpmoly-utils.php';
		require_once WPMOLY_PATH . 'includes/legacy/class-wpmoly-settings.php';

		Legacy\API::get_instance();
	}

	/**
	 * Handle final aspects of plugin setup, such as adding action hooks.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function run() {

		/**
		 * Let's get this party started.
		 *
		 * @since 3.0.0
		 *
		 * @param object $this Plugin class instance, passed by reference.
		 */
		do_action_ref_array( 'wpmovielibrary/run', [ $this ] );
	}

}
