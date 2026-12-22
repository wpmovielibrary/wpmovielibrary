<?php
/**
 * Define the settings admin page class.
 *
 * @link https://wplibraries.com
 * @package WPMovieLibrary
 */

namespace WPMovieLibrary\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPMovieLibrary\Display\Archive_Pages;
use WPMovieLibrary\Display\Composition;
use WPMovieLibrary\Display\Legacy_Archives;
use WPMovieLibrary\Migration\Legacy;
use WPMovieLibrary\Settings as SettingsManager;
use function WPMovieLibrary\Support\Helpers\config;

/**
 * Render the plugin settings page.
 *
 * Single-action class: instantiated on demand by Backstage and invoked
 * directly. Reads the stored settings, builds the language and country
 * select data and renders the matching template.
 *
 * @since 3.0.0
 * @author Charlie Merland <charlie@caercam.org>
 */
class Settings {

	use Renderable;

	/**
	 * Primary country associated with each supported language, used to
	 * derive a flag emoji for language options on the settings page.
	 *
	 * Language codes are ISO 639-1, country codes are ISO 3166-1 alpha-2.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @var array
	 */
	private const LANGUAGE_COUNTRIES = [
		'ar' => 'SA',
		'bg' => 'BG',
		'cn' => 'HK',
		'cs' => 'CZ',
		'da' => 'DK',
		'de' => 'DE',
		'el' => 'GR',
		'en' => 'GB',
		'es' => 'ES',
		'fa' => 'IR',
		'fi' => 'FI',
		'fr' => 'FR',
		'he' => 'IL',
		'hi' => 'IN',
		'hu' => 'HU',
		'it' => 'IT',
		'ja' => 'JP',
		'ko' => 'KR',
		'nl' => 'NL',
		'no' => 'NO',
		'pl' => 'PL',
		'pt' => 'PT',
		'ru' => 'RU',
		'sv' => 'SE',
		'tr' => 'TR',
		'uk' => 'UA',
		'zh' => 'CN',
	];

	/**
	 * Render the settings page.
	 *
	 * @since 3.0.0
	 *
	 * @access public
	 */
	public function __invoke() {

		$settings = SettingsManager::get_instance();

		$tmdb_language = (string) $settings->get( 'tmdb.language' );
		$tmdb_country  = (string) $settings->get( 'tmdb.country' );

		// l10n config is normally reserved for future L10n classes, but is
		// explicitly authorized here to populate the settings selects.
		$l10n = (array) config( 'l10n', [] );

		$languages = [];
		foreach ( (array) ( $l10n['languages']['supported'] ?? [] ) as $code => $name ) {
			$languages[ $code ] = [
				'name' => $name,
				'flag' => $this->flag_emoji( self::LANGUAGE_COUNTRIES[ $code ] ?? '' ),
			];
		}

		$countries = [];
		foreach ( (array) ( $l10n['countries']['supported'] ?? [] ) as $code => $name ) {
			$countries[ $code ] = [
				'name' => $name,
				'flag' => $this->flag_emoji( $code ),
			];
		}

		// Preserve previously saved values that fall outside the supported
		// lists, so re-saving the form doesn't silently change them.
		if ( '' !== $tmdb_language && ! isset( $languages[ $tmdb_language ] ) ) {
			$languages[ $tmdb_language ] = [
				'name' => $tmdb_language,
				'flag' => '',
			];
		}
		if ( '' !== $tmdb_country && ! isset( $countries[ $tmdb_country ] ) ) {
			$countries[ $tmdb_country ] = [
				'name' => $tmdb_country,
				'flag' => $this->flag_emoji( $tmdb_country ),
			];
		}

		// Without its composition, the site shows the default card.
		$composition = Composition::get_instance()->id();
		$theme       = (string) $settings->get( 'display.theme' );

		$this->render( 'settings', [
			'plugin_page' => 'wpmovielibrary-settings',
			'hook_suffix' => get_current_screen()->id,
			'post_type'   => get_current_screen()->post_type ?? '',
			// The key itself never reaches the page: its last characters only.
			'tmdb_api_key'  => '' === (string) $settings->get( 'tmdb.api_key' ) ? '' : substr( (string) $settings->get( 'tmdb.api_key' ), -4 ),
			'tmdb_language' => $tmdb_language,
			'tmdb_country'  => $tmdb_country,
			'display_card'   => (string) $settings->get( 'display.card' ),
			'display_theme'  => Composition::THEME === $theme && ! $composition ? 'card' : $theme,
			'composition'    => $composition ? (string) get_edit_post_link( $composition, 'raw' ) : '',
			'card_themes'    => [
				'card'       => [
					'label'       => __( 'Card', 'wpmovielibrary' ),
					'description' => __( 'Backdrop and poster above the main details, overview and actors. All on one card.', 'wpmovielibrary' ),
				],
				'poster'     => [
					'label'       => __( 'Poster', 'wpmovielibrary' ),
					'description' => __( 'Blurred backdrop and overlapping poster, crew beside the overview. Folded; an arrow unfolds the full credits.', 'wpmovielibrary' ),
				],
				'tabs'       => [
					'label'       => __( 'Tabs', 'wpmovielibrary' ),
					'description' => __( 'Overview, details, cast and images in tabs; poster and key facts first, more details on demand.', 'wpmovielibrary' ),
				],
				'tabs-boxed' => [
					'label'       => __( 'Boxed tabs', 'wpmovielibrary' ),
					'description' => __( 'The same tabs, drawn as boxes.', 'wpmovielibrary' ),
				],
				'sheet'      => [
					'label'       => __( 'Sheet', 'wpmovielibrary' ),
					'description' => __( 'A long database sheet: title bar, poster and backdrop, cast list, then storyline, details, box office and credits.', 'wpmovielibrary' ),
				],
				'vintage'    => [
					'label'       => __( 'Vintage', 'wpmovielibrary' ),
					'description' => __( 'Dark banner over the backdrop and compact icon tabs: overview, credits, details, images and actors.', 'wpmovielibrary' ),
				],
				Composition::THEME => [
					'label'       => __( 'My composition', 'wpmovielibrary' ),
					'description' => __( 'Your own card, made with blocks from a model to change as you like.', 'wpmovielibrary' ),
				],
			],
			'card_themes_url' => WPMOLY_URL . 'admin/assets/images/card-styles/',
			'display_slideshow' => (bool) $settings->get( 'display.slideshow' ),
			'display_home'   => (bool) $settings->get( 'display.home' ),
			'display_search' => (bool) $settings->get( 'display.search' ),
			'legacy_site'    => false !== get_option( Legacy::SETTINGS ),
			'legacy_api'     => (bool) $settings->get( 'display.legacy_api' ),
			'delete_data'    => (bool) $settings->get( 'uninstall.delete_data' ),
			'archives'       => $this->archives( $settings ),
			'pages'          => $this->pages(),
			'languages'     => $languages,
			'countries'     => $countries,
			'saved'         => ! empty( $_GET['updated'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, set by our own redirect.
		] );
	}

	/**
	 * The archive page settings: label and chosen page, by type.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param SettingsManager $settings Settings.
	 *
	 * @return array[] `label`, `page` (ID, 0 for none), `url` and `shadowed`
	 *                 (the page has the movie archive's address), by type.
	 */
	private function archives( SettingsManager $settings ) : array {

		$labels = [
			'movie'      => __( 'Movies', 'wpmovielibrary' ),
			'collection' => __( 'Collections', 'wpmovielibrary' ),
			'genre'      => __( 'Genres', 'wpmovielibrary' ),
			'actor'      => __( 'Actors', 'wpmovielibrary' ),
			'director'   => __( 'Directors', 'wpmovielibrary' ),
		];

		$chosen   = array_flip( Archive_Pages::get_instance()->pages() );
		$archives = [];
		foreach ( $labels as $key => $label ) {
			$page             = (int) ( $chosen[ $key ] ?? 0 );
			$archives[ $key ] = [
				'label'    => $label,
				'page'     => $page,
				'url'      => $page ? (string) get_permalink( $page ) : '',
				'shadowed' => false,
			];
		}

		// A movie page at the movie archive's address is never reached
		// (2.1 sites excepted: their 2.1 URLs serve it there).
		$movie = $archives['movie']['page'];
		if ( $movie && ! Legacy_Archives::get_instance()->enabled() && get_option( 'permalink_structure' ) ) {
			$archives['movie']['shadowed'] = trim( (string) get_page_uri( $movie ), '/' ) === trim( (string) $settings->get( 'permalinks.movie' ), '/' );
		}

		return $archives;
	}

	/**
	 * Pages to choose archives from: published and private pages, by title.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @return string[] Title by page ID.
	 */
	private function pages() : array {

		$pages = get_pages( [
			'post_status' => 'publish,private',
			'sort_column' => 'post_title',
		] );

		$titles = [];
		foreach ( (array) $pages as $page ) {
			$titles[ (int) $page->ID ] = '' !== $page->post_title ? $page->post_title : sprintf( /* translators: %d: page ID */ __( '#%d (no title)', 'wpmovielibrary' ), $page->ID );
		}

		return $titles;
	}

	/**
	 * Convert an ISO 3166-1 alpha-2 country code to its flag emoji.
	 *
	 * Flag emojis are sequences of Regional Indicator Symbols: each letter
	 * of the country code maps to a code point in the U+1F1E6–U+1F1FF range.
	 *
	 * @since 3.0.0
	 *
	 * @access private
	 *
	 * @param string $country ISO 3166-1 alpha-2 country code, e.g. 'FR'.
	 *
	 * @return string Flag emoji, or an empty string for invalid codes.
	 */
	private function flag_emoji( string $country ) {

		$country = strtoupper( $country );
		if ( ! preg_match( '/^[A-Z]{2}$/', $country ) ) {
			return '';
		}

		$flag = '';
		foreach ( str_split( $country ) as $letter ) {
			$flag .= html_entity_decode( sprintf( '&#x%X;', 0x1F1E6 + ord( $letter ) - ord( 'A' ) ), ENT_NOQUOTES, 'UTF-8' );
		}

		return $flag;
	}
}
