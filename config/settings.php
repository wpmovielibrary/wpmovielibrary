<?php

/**
 * Settings schema.
 *
 * Structure: group → key → definition. A setting is read as `group.key`
 * through `WPMovieLibrary\Settings::get()`. Definitions:
 *
 * - `type`:     `string` or `bool`.
 * - `choices`:  for a string, the accepted values (anything else falls back
 *               to the default).
 * - `default`:  default value, or a closure returning it.
 * - `sanitize`: callable applied to submitted values; an empty result falls
 *               back to the default.
 * - `legacy`:   the 2.1 key (in `wpmoly_settings`, without its `wpmoly-`
 *               prefix) the setting is seeded from on migration; several
 *               keys when the 2.1 value is derived from them.
 *
 * Permalinks are saved from Settings → Permalinks only (`Permalinks`
 * admin class), so that rewrite rules are flushed.
 *
 * Only the settings agreed in `docs/settings-3.0.md` belong here; every other
 * 2.1 setting is a decision with a filter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpmovielibrary_slug = static fn( $value ) => sanitize_title( (string) $value );
$wpmovielibrary_page = static fn( $value ) => absint( $value ) && 'page' === get_post_type( absint( $value ) ) ? (string) absint( $value ) : '';

return [
	'tmdb' => [
		// Empty: requests go through the wpMovieLibrary relay.
		'api_key'  => [
			'type'     => 'string',
			'default'  => '',
			'sanitize' => static fn( $value ) => preg_replace( '/[^A-Za-z0-9._-]/', '', (string) $value ),
			'legacy'   => 'api-key',
		],
		'language' => [
			'type'     => 'string',
			'default'  => static fn() => strtolower( substr( get_locale(), 0, 2 ) ) ?: 'en',
			'sanitize' => static fn( $value ) => preg_match( '/^[a-z]{2}$/', (string) $value ) ? (string) $value : '',
			'legacy'   => 'api-language',
		],
		'country'  => [
			'type'     => 'string',
			'default'  => static fn() => preg_match( '/^[a-z]{2}_([A-Z]{2})/', get_locale(), $match ) ? $match[1] : 'US',
			'sanitize' => static fn( $value ) => preg_match( '/^[A-Z]{2}$/', (string) $value ) ? (string) $value : '',
			'legacy'   => 'api-country',
		],
	],
	'display' => [
		// Classic themes: where the movie card goes in the content. Block
		// themes use the single-movie template instead.
		'card'   => [
			'type'    => 'string',
			'default' => 'before',
			'choices' => [ 'before', 'after', 'none' ],
			'legacy'  => [ 'headbox-enable', 'headbox-position' ],
		],
		// Look of the movie card: the 3.0 card or a 2017-19 headbox layout.
		// 2.1 themes map to their successors (Settings_Migrator).
		'theme'  => [
			'type'    => 'string',
			'default' => 'card',
			'choices' => [ 'card', 'poster', 'tabs', 'tabs-boxed', 'sheet', 'vintage', 'custom' ],
			'legacy'  => 'headbox-theme',
		],
		// The user's own card, for the `custom` style: a synced pattern's ID
		// (`Display\Composition`).
		'composition' => [
			'type'     => 'string',
			'default'  => '',
			'sanitize' => static fn( $value ) => absint( $value ) && 'wp_block' === get_post_type( absint( $value ) ) ? (string) absint( $value ) : '',
		],
		// Other backdrops of the movie shown in turn behind the card's title.
		'slideshow' => [ 'type' => 'bool', 'default' => false ],
		// Movies in the blog's home page loop.
		'home'   => [ 'type' => 'bool', 'default' => false, 'legacy' => 'frontpage' ],
		// Movies in the site search results.
		'search' => [ 'type' => 'bool', 'default' => true, 'legacy' => 'search' ],
		// The 2.1 PHP API (wpmoly_* functions, WPMOLY_* classes, format
		// filters) for themes written for 2.1; sites that ran 2.1 only.
		'legacy_api' => [ 'type' => 'bool', 'default' => true ],
	],
	// Pages showing the movie archive or a taxonomy's terms, with 2.1's
	// letter and sort menu (`Display\Archive_Pages`). Page IDs, empty for
	// none.
	'archives' => [
		'movie'      => [ 'type' => 'string', 'default' => '', 'sanitize' => $wpmovielibrary_page, 'legacy' => 'movie-archives' ],
		'collection' => [ 'type' => 'string', 'default' => '', 'sanitize' => $wpmovielibrary_page, 'legacy' => 'collection-archives' ],
		'genre'      => [ 'type' => 'string', 'default' => '', 'sanitize' => $wpmovielibrary_page, 'legacy' => 'genre-archives' ],
		'actor'      => [ 'type' => 'string', 'default' => '', 'sanitize' => $wpmovielibrary_page, 'legacy' => 'actor-archives' ],
		'director'   => [ 'type' => 'string', 'default' => '', 'sanitize' => $wpmovielibrary_page ],
	],
	'uninstall' => [
		// Off: uninstall removes settings and caches, movies and terms stay.
		'delete_data' => [ 'type' => 'bool', 'default' => false ],
	],
	'permalinks' => [
		'movie'              => [ 'type' => 'string', 'default' => 'movies', 'sanitize' => $wpmovielibrary_slug, 'legacy' => 'rewrite-movie' ],
		'actor'              => [ 'type' => 'string', 'default' => 'actor', 'sanitize' => $wpmovielibrary_slug, 'legacy' => 'rewrite-actor' ],
		'genre'              => [ 'type' => 'string', 'default' => 'genre', 'sanitize' => $wpmovielibrary_slug, 'legacy' => 'rewrite-genre' ],
		'collection'         => [ 'type' => 'string', 'default' => 'collection', 'sanitize' => $wpmovielibrary_slug, 'legacy' => 'rewrite-collection' ],
		'director'           => [ 'type' => 'string', 'default' => 'director', 'sanitize' => $wpmovielibrary_slug ],
		// Not `company` and `country`: a base takes the addresses of the child
		// pages of a page with the same slug.
		'production_company' => [ 'type' => 'string', 'default' => 'production-company', 'sanitize' => $wpmovielibrary_slug ],
		'production_country' => [ 'type' => 'string', 'default' => 'production-country', 'sanitize' => $wpmovielibrary_slug ],
		'spoken_language'    => [ 'type' => 'string', 'default' => 'spoken-language', 'sanitize' => $wpmovielibrary_slug ],
	],
];
