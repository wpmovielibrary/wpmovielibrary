<?php
/**
 * Define the Template class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the plain PHP templates of the admin pages.
 *
 * A template is a PHP file that receives its data as variables and escapes
 * what it prints. Partials see the data of the page being rendered, plus
 * their own; they are included with `$this->partial()`.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Template {

	/**
	 * Template directory, with a trailing slash.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var string
	 */
	private string $dir;

	/**
	 * Data of the template being rendered, shared with its partials.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array
	 */
	private array $shared = [];

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $dir Template directory.
	 */
	public function __construct( string $dir ) {

		$this->dir = trailingslashit( $dir );
	}

	/**
	 * Render a template.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $name Template name, relative to the template directory, without extension: `dashboard`, `partials/welcome`.
	 * @param array  $data Variables of the template.
	 *
	 * @return string HTML, escaped by the template.
	 */
	public function render( string $name, array $data = [] ) : string {

		$this->shared = $data;

		return $this->load( $name, $data );
	}

	/**
	 * Print a partial, from a template.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string $name Partial name, as for render().
	 * @param array  $data Variables added to those of the template being rendered.
	 */
	public function partial( string $name, array $data = [] ) : void {

		// Escaped inside the partial.
		echo $this->load( $name, array_merge( $this->shared, $data ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Include a template file with its variables and return its output.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $name Template name.
	 * @param array  $data Variables of the template.
	 *
	 * @return string
	 */
	private function load( string $name, array $data ) : string {

		$file = $this->dir . $name . '.php';
		if ( ! preg_match( '#^[a-z0-9/-]+$#', $name ) || ! is_readable( $file ) ) {
			return '';
		}

		ob_start();
		// Bound to the instance so that templates can call $this->partial().
		( function ( string $__file, array $__data ) {
			extract( $__data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- template variables
			include $__file;
		} )->call( $this, $file, $data );

		return (string) ob_get_clean();
	}
}
