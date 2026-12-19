<?php
/**
 * Define the plugin activator class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Registrars;

use function WPMovieLibrary\Support\Helpers\config;

/**
 * Run the plugin activation tasks.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Activator {

	/**
	 * Run the activation tasks.
	 *
	 * Explicitly register post types and taxonomies so that
	 * flush_rewrite_rules() can catch permalinks properly, and seed the
	 * default terms of the details taxonomies.
	 *
	 * The plugin version is not recorded here: updates do not run the
	 * activation hook, so the migration checks the version at boot (lot 3).
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 */
	public static function activate() {

		require_once WPMOLY_PATH . 'includes/support/helpers.php';
		require_once WPMOLY_PATH . 'includes/class-settings.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-post-types.php';
		require_once WPMOLY_PATH . 'includes/registrars/class-taxonomies.php';

		// Same order as at runtime (see Library::rehearsal()).
		Registrars\Taxonomies::get_instance()->register();
		Registrars\Post_Types::get_instance()->register();

		self::seed_default_terms();

		flush_rewrite_rules();
	}

	/**
	 * Create the default terms of the details taxonomies.
	 *
	 * Idempotent: an existing term (matched by slug) is left as it is, so a
	 * term the user renamed keeps its name. A deleted term comes back on the
	 * next activation.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 */
	public static function seed_default_terms() {

		foreach ( (array) config( 'defaults', [] ) as $key => $terms ) {
			$taxonomy = Registrars\Taxonomies::name( $key );
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			foreach ( $terms as $slug => $name ) {
				if ( ! term_exists( (string) $slug, $taxonomy ) ) {
					wp_insert_term( $name, $taxonomy, [ 'slug' => (string) $slug ] );
				}
			}
		}
	}

	/**
	 * Run the deactivation tasks: stop the scheduled migration.
	 *
	 * Data stays; the version check resumes the migration on the next
	 * activation.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 */
	public static function deactivate() {

		wp_clear_scheduled_hook( 'wpmovielibrary_migrate' );

		// Rebuilt on the next request, without the plugin's rules.
		delete_option( 'rewrite_rules' );
	}
}
