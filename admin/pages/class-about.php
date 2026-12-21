<?php
/**
 * Define the about admin page class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Migration\Legacy;

/**
 * Render the about page: what 3.0 brings, what happens to a 2.1 library,
 * credits. Shown once after the plugin is installed or updated to a new
 * minor version, then from the admin bar, the plugin header and the
 * plugins screen.
 *
 * Single-action class: instantiated on demand by Backstage and invoked
 * directly.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class About {

	use Renderable;

	/**
	 * Render the about page.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __invoke() {

		$this->render( 'about', [
			'plugin_page' => 'wpmovielibrary-about',
			'legacy'      => Legacy::get_instance()->detected(),
			'images'      => WPMOLY_URL . 'admin/assets/images/about/',
		] );
	}
}
