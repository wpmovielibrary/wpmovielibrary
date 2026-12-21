<?php
/**
 * wpMovieLibrary - A WordPress Plugin to manage a personal library of movies.
 *
 * @package   WPMovieLibrary
 * @author    Charlie MERLAND <charlie@caercam.org>
 * @license   GPL-3.0
 * @link      https://www.caercam.org/
 * @copyright 2013-2026 Charlie MERLAND
 *
 * @wordpress-plugin
 * Plugin Name: wpMovieLibrary
 * Plugin URI:  https://wplibraries.com
 * Description: A WordPress Plugin to manage a personal library of movies.
 * Version:     3.0.0
 * Requires at least: 6.7
 * Requires PHP: 8.1
 * Author:      Charlie MERLAND
 * Author URI:  https://www.caercam.org/
 * Text Domain: wpmovielibrary
 * License:     GPL-3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Domain Path: /languages
 * GitHub Plugin URI: https://github.com/wpmovielibrary/wpmovielibrary
 */

namespace WPMovieLibrary;

// Make sure we don't expose any info if called directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A copy made by hand (FTP, a backup) skips the update checks of WordPress:
// on an older PHP or WordPress, say so instead of a fatal error. This file
// must stay readable by PHP 5.6.
if ( version_compare( PHP_VERSION, '8.1', '<' ) || version_compare( $GLOBALS['wp_version'], '6.7', '<' ) ) {
	add_action( 'admin_notices', function () {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: 1: PHP version, 2: WordPress version */
				__( 'wpMovieLibrary 3.0 needs PHP 8.1 and WordPress 6.7 or later; this site runs PHP %1$s and WordPress %2$s. The plugin is not running: update them, or reinstall wpMovieLibrary 2.1.5.', 'wpmovielibrary' ),
				PHP_VERSION,
				$GLOBALS['wp_version']
			) )
		);
	} );
	return;
}

define( 'WPMOLY_VERSION', '3.0.0' );
define( 'WPMOLY_PATH',    trailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'WPMOLY_URL',     trailingslashit( plugin_dir_url( __FILE__ ) ) );

require_once WPMOLY_PATH . 'includes/class-library.php';
require_once WPMOLY_PATH . 'includes/support/class-activator.php';

register_activation_hook( __FILE__, [ 'WPMovieLibrary\Support\Activator', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'WPMovieLibrary\Support\Activator', 'deactivate' ] );

Library::get_instance();
