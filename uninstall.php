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

require_once __DIR__ . '/includes/support/class-uninstaller.php';

WPMovieLibrary\Support\Uninstaller::uninstall();
