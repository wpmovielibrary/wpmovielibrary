<?php
/**
 * The 2.1 WPMOLY_Settings class, for themes written for 2.1.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- 2.1's own class name.

use WPMovieLibrary\Legacy\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPMOLY_Settings' ) ) :

	/**
	 * The lists of 2.1's `WPMOLY_Settings` themes called (supported meta and
	 * details, available detail values), answered by `Legacy\API`. Loaded
	 * only on a site that ran 2.1, with the `display.legacy_api` setting on.
	 *
	 * @since 3.0.0
	 */
	class WPMOLY_Settings {

		/**
		 * A 2.1 setting.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param string $search  Setting name.
		 * @param mixed  $default Value when unset.
		 *
		 * @return mixed
		 */
		public static function get( $search, $default = null ) {
			return API::get_instance()->option( $search, $default );
		}

		/**
		 * The 2.1 meta, with their labels.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @return array[]
		 */
		public static function get_supported_movie_meta() {
			return API::get_instance()->supported( 'meta' );
		}

		/**
		 * The 2.1 details, with their labels.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @return array[]
		 */
		public static function get_supported_movie_details() {
			return API::get_instance()->supported( 'details' );
		}

		/**
		 * `get_available_movie_{detail}()`: the values of a detail.
		 *
		 * @since 3.0.0
		 *
		 * @static
		 * @access public
		 *
		 * @param string $name      Method name.
		 * @param array  $arguments Arguments.
		 *
		 * @return array
		 */
		public static function __callStatic( $name, $arguments ) {
			if ( str_starts_with( $name, 'get_available_movie_' ) ) {
				return API::get_instance()->available( substr( $name, 20 ) );
			}
			return [];
		}
	}

endif;
