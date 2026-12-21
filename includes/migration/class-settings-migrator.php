<?php
/**
 * Define the 2.1 settings migrator.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Migration;

use WPMovieLibrary\Settings;

use function WPMovieLibrary\Support\Helpers\config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seed the 3.0 settings from 2.1 and report the 2.1 choices 3.0 turned into
 * decisions (`docs/settings-3.0.md`, section 5).
 *
 * `wpmoly_settings` is only read.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Settings_Migrator {

	/**
	 * Static instance.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access private
	 *
	 * @var Settings_Migrator
	 */
	private static $_instance = null;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 */
	private function __construct() {}

	/**
	 * Get the instance of this class, instantiating it if it doesn't exist
	 * yet.
	 *
	 * @since 3.0.0
	 *
	 * @static
	 * @access public
	 *
	 * @return Settings_Migrator
	 */
	public static function get_instance() {

		if ( ! is_object( self::$_instance ) ) {
			self::$_instance = new self;
		}

		return self::$_instance;
	}

	/**
	 * The 3.0 settings a 2.1 site starts with.
	 *
	 * Seeded from the `legacy` keys of `config/settings.php`. A missing 2.1
	 * key holds its 2.1 default, which the site ran with: a 2.1 site that
	 * never touched "movies on the home page" had them, and keeps them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array Values by dot-notation key, before sanitization.
	 */
	public function values() : array {

		$legacy = Legacy::get_instance();
		$values = [];

		foreach ( Settings::get_instance()->schema() as $key => $definition ) {
			if ( empty( $definition['legacy'] ) ) {
				continue;
			}

			switch ( $key ) {
				// Only meaningful when the personal key was switched on.
				case 'tmdb.api_key':
					$values[ $key ] = ! empty( $legacy->setting( 'api-internal' ) ) ? (string) $legacy->setting( 'api-key' ) : '';
					break;

				case 'tmdb.country':
					$values[ $key ] = strtoupper( (string) $legacy->setting( 'api-country' ) );
					break;

				case 'tmdb.language':
					$values[ $key ] = strtolower( (string) $legacy->setting( 'api-language' ) );
					break;

				case 'display.card':
					if ( empty( $legacy->setting( 'headbox-enable' ) ) ) {
						$values[ $key ] = 'none';
					} else {
						$values[ $key ] = 'bottom' === $legacy->setting( 'headbox-position' ) ? 'after' : 'before';
					}
					break;

				// 2.1's headbox themes and their 3.0 successors.
				case 'display.theme':
					$themes         = [ 'wpmoly' => 'vintage', 'allocine' => 'tabs-boxed', 'imdb' => 'sheet' ];
					$values[ $key ] = $themes[ (string) $legacy->setting( 'headbox-theme' ) ] ?? 'vintage';
					break;

				// 2.1 used its bases only with "Translate permalinks" on,
				// else its defaults, which are 3.0's. An empty base made
				// WordPress fall back to the object name: `movie` for the
				// post type, the default for the taxonomies.
				case 'permalinks.movie':
				case 'permalinks.actor':
				case 'permalinks.genre':
				case 'permalinks.collection':
					if ( '1' !== (string) $legacy->setting( 'rewrite-enable' ) ) {
						break;
					}
					$value = (string) $legacy->setting( (string) $definition['legacy'] );
					if ( '' !== $value ) {
						$values[ $key ] = $value;
					} elseif ( 'permalinks.movie' === $key ) {
						$values[ $key ] = 'movie';
					}
					break;

				default:
					$value = $legacy->setting( (string) $definition['legacy'] );
					if ( null !== $value && '' !== $value ) {
						$values[ $key ] = 'bool' === ( $definition['type'] ?? 'string' ) ? ! empty( $value ) : $value;
					}
					break;
			}
		}

		return $values;
	}

	/**
	 * Store the seeded settings.
	 *
	 * Settings the site already has in 3.0 are kept: running it again never
	 * overrides a choice made in 3.0.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array Values stored, by dot-notation key.
	 */
	public function seed() : array {

		$settings = Settings::get_instance();
		$stored   = get_option( Settings::OPTION, [] );
		$values   = [];

		foreach ( $this->values() as $key => $value ) {
			[ $group, $name ] = explode( '.', $key, 2 );
			if ( is_array( $stored ) && isset( $stored[ $group ] ) && is_array( $stored[ $group ] ) && array_key_exists( $name, $stored[ $group ] ) ) {
				continue;
			}
			$values[ $key ] = $value;
		}

		if ( $values ) {
			$settings->update( $values );
		}

		return $values;
	}

	/**
	 * Report the 2.1 choices that 3.0 turned into decisions.
	 *
	 * One entry per rule of `config/legacy.php` whose 2.1 settings were
	 * changed from their 2.1 defaults.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return array[] {
	 *     @type string   $id      Rule id; its label comes from `label()`,
	 *                             so it follows the reader's language.
	 *     @type string[] $keys    2.1 settings involved.
	 *     @type string   $snippet PHP restoring the 2.1 behaviour, or empty.
	 * }
	 */
	public function report() : array {

		$legacy = Legacy::get_instance();
		$report = [];

		foreach ( (array) config( 'legacy.report', [] ) as $id => $rule ) {
			$keys    = (array) $rule['keys'];
			$changed = array_values( array_filter( $keys, [ $legacy, 'changed' ] ) );
			if ( ! $changed ) {
				continue;
			}

			$values = [];
			foreach ( $keys as $key ) {
				$values[ $key ] = $legacy->setting( $key );
			}
			// List settings come with their post types.
			foreach ( [ 'collection', 'genre', 'actor' ] as $taxonomy ) {
				$values[ "{$taxonomy}-post-types" ] = $legacy->setting( "{$taxonomy}-post-types" );
			}

			$report[] = [
				'id'      => (string) $id,
				'keys'    => $changed,
				'snippet' => (string) call_user_func( $rule['snippet'], $values ),
			];
		}

		$overrides = $this->theme_overrides();
		if ( $overrides ) {
			array_unshift( $report, [
				'id'      => 'theme_overrides',
				'keys'    => $overrides,
				'snippet' => '',
			] );
		}

		return $report;
	}

	/**
	 * 2.1 template overrides in the active theme and its parent.
	 *
	 * 2.1 looked for its templates in a `wpmovielibrary` folder of the
	 * theme; 3.0 has other templates and does not read them.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @return string[] Files, relative to the themes folder.
	 */
	public function theme_overrides() : array {

		$files = [];
		foreach ( array_unique( [ get_stylesheet_directory(), get_template_directory() ] ) as $theme ) {
			$folder = trailingslashit( $theme ) . 'wpmovielibrary';
			if ( ! is_dir( $folder ) ) {
				continue;
			}
			$found = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $found as $file ) {
				if ( 'php' === strtolower( $file->getExtension() ) ) {
					$files[] = basename( $theme ) . '/' . ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $theme ) ) ), '/' );
				}
			}
		}
		sort( $files );

		return $files;
	}

	/**
	 * What 3.0 does now, for a report entry.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 *
	 * @param string   $id   Rule id.
	 * @param string[] $keys Entry keys, listed where the label asks (%s).
	 *
	 * @return string
	 */
	public function label( string $id, array $keys = [] ) : string {

		$label = (string) config( "legacy.report.{$id}.label", '' );

		return str_contains( $label, '%s' ) ? sprintf( $label, implode( ', ', $keys ) ) : $label;
	}
}
