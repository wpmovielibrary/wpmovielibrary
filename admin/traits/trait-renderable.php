<?php
/**
 * Define the Renderable trait.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Support\Template;

/**
 * Shared rendering helper for admin page classes.
 *
 * Provides a single `render()` method that renders a page template inside
 * the admin layout, so the single-action page classes don't each duplicate
 * the wiring.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
trait Renderable {

	/**
	 * Render an admin template in the admin layout and output the result.
	 *
	 * @since 3.0.0
	 *
	 * @access protected
	 *
	 * @param string $template Template name, relative to admin/templates, without extension.
	 * @param array  $data     Variables passed to the template and the layout.
	 */
	protected function render( string $template, array $data = [] ) : void {

		require_once WPMOLY_PATH . 'includes/support/class-template.php';

		$engine  = new Template( WPMOLY_PATH . 'admin/templates' );
		$content = $engine->render( $template, $data );

		// Escaped inside the templates; the layout prints $content as is.
		echo $engine->render( 'layout', array_merge( $data, [ 'content' => $content ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
