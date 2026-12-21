<?php
/**
 * Uninstall wpMovieLibrary: see WPMovieLibrary\Support\Uninstaller.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// The uninstaller needs PHP 8.1, as the plugin; on an older PHP the data stays.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	return;
}

require_once __DIR__ . '/includes/support/class-uninstaller.php';

WPMovieLibrary\Support\Uninstaller::uninstall();
