<?php

/**
 * Settings schema.
 *
 * Structure: group → key → definition. A setting is read as `group.key`
 * through `WPMovieLibrary\Settings::get()`. Definitions:
 *
 * - `type`:     `string` or `bool`.
 * - `default`:  default value, or a closure returning it.
 * - `sanitize`: callable applied to submitted values; an empty result falls
 *               back to the default.
 * - `legacy`:   the 2.1 key (in `wpmoly_settings`, without its `wpmoly-`
 *               prefix) the setting is seeded from on migration.
 *
 * Only the settings agreed in `docs/settings-3.0.md` belong here; every other
 * 2.1 setting is a decision with a filter.
 */

$slug = static fn( $value ) => sanitize_title( (string) $value );

return [
	'tmdb' => [
		// Empty: requests go through the WPMovieLibrary relay.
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
	'permalinks' => [
		'movie'      => [ 'type' => 'string', 'default' => 'movies', 'sanitize' => $slug, 'legacy' => 'rewrite-movie' ],
		'actor'      => [ 'type' => 'string', 'default' => 'actor', 'sanitize' => $slug, 'legacy' => 'rewrite-actor' ],
		'genre'      => [ 'type' => 'string', 'default' => 'genre', 'sanitize' => $slug, 'legacy' => 'rewrite-genre' ],
		'collection' => [ 'type' => 'string', 'default' => 'collection', 'sanitize' => $slug, 'legacy' => 'rewrite-collection' ],
		'director'   => [ 'type' => 'string', 'default' => 'director', 'sanitize' => $slug ],
	],
];
