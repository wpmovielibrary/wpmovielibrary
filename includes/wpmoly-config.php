<?php
/**
 * WPMovieLibrary Default Config
 *
 * @package   WPMovieLibrary
 * @author    Charlie MERLAND <charlie@caercam.org>
 * @license   GPL-3.0
 * @link      https://www.caercam.org/
 * @copyright 2016 Charlie MERLAND
 */

defined( 'ABSPATH' ) || exit;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) )
	wp_die();

/**
 * Build the configuration arrays on first use.
 *
 * The configuration holds translated labels, so it must not be built
 * before WordPress loads translations (init). Every reader calls this
 * first; it is also hooked on init for code that reads the globals.
 *
 * @since    2.1.5
 */
function wpmoly_load_config() {

	static $loaded = false;

	if ( $loaded ) {
		return;
	}
	$loaded = true;

	// The configuration files fill these globals.
	global $wpmoly_config, $wpmoly_countries, $wpmoly_languages,
		$wpmoly_supported_countries, $wpmoly_supported_languages,
		$wpmoly_movie_details, $wpmoly_movie_meta, $wpmoly_movie_meta_aliases,
		$wpmoly_shortcodes, $wpmoly_tags, $wpmoly_admin_bar_menu,
		$wpmoly_admin_menu, $wpmoly_dashboard_widgets;

	require_once WPMOLY_PATH . '/includes/l10n/wpmoly-languages.php';
	require_once WPMOLY_PATH . '/includes/config/wpmoly-settings.php';
	require_once WPMOLY_PATH . '/includes/config/wpmoly-movies.php';
	require_once WPMOLY_PATH . '/includes/config/wpmoly-admin-bar-menu.php';
	require_once WPMOLY_PATH . '/includes/config/wpmoly-shortcodes.php';

	if ( is_admin() ) {
		require_once WPMOLY_PATH . '/includes/config/wpmoly-admin-menu.php';
		require_once WPMOLY_PATH . '/includes/config/wpmoly-admin-dashboard.php';
	}
}
add_action( 'init', 'wpmoly_load_config', 0 );
