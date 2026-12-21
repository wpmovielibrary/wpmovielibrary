<?php

/**
 * Post meta definitions.
 *
 * Structure: post_type → key → register_post_meta() args. The `Post_Meta`
 * registrar stores each one as `_wpmovielibrary_{key}` (no post-type segment:
 * the same key will serve `tv_show`), sets `single` and the `post_type` arg, and
 * provides a default `auth_callback`.
 *
 * Meta hold effective values: what the site displays. TMDb's own values live in
 * the snapshot (`_wpmovielibrary_snapshot`). See `docs/data-model-3.0.md`, 3.3.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// REST schemas (`show_in_rest.schema`) bound what the editor may write: a
// value out of them is refused with a 400. Empty strings stay valid.
return [
	'movie' => [
		'tmdb_id' => [
			'type'         => 'integer',
			'description'  => 'TMDb ID',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0 ] ],
		],
		'imdb_id' => [
			'type'         => 'string',
			'description'  => 'IMDb ID (tt…)',
			'show_in_rest' => [ 'schema' => [ 'pattern' => '^(tt[0-9]+)?$' ] ],
		],
		'title' => [
			'type'         => 'string',
			'description'  => 'Title',
			'show_in_rest' => true,
		],
		'original_title' => [
			'type'         => 'string',
			'description'  => 'Original title',
			'show_in_rest' => true,
		],
		'tagline' => [
			'type'         => 'string',
			'description'  => 'Tagline',
			'show_in_rest' => true,
		],
		'overview' => [
			'type'         => 'string',
			'description'  => 'Overview, plain text',
			'show_in_rest' => true,
		],
		'release_date' => [
			'type'         => 'string',
			'description'  => 'Primary release date (Y-m-d)',
			'show_in_rest' => [ 'schema' => [ 'pattern' => '^([0-9]{4}-[0-9]{2}-[0-9]{2})?$' ] ],
		],
		'local_release_date' => [
			'type'         => 'string',
			'description'  => 'Release date in the country setting (Y-m-d)',
			'show_in_rest' => [ 'schema' => [ 'pattern' => '^([0-9]{4}-[0-9]{2}-[0-9]{2})?$' ] ],
		],
		'year' => [
			'type'         => 'integer',
			'description'  => 'Release year',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0, 'maximum' => 9999 ] ],
		],
		'runtime' => [
			'type'         => 'integer',
			'description'  => 'Runtime, in minutes',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0 ] ],
		],
		'certification' => [
			'type'         => 'string',
			'description'  => 'Certification in the country setting',
			'show_in_rest' => true,
		],
		'budget' => [
			'type'         => 'integer',
			'description'  => 'Budget, in US dollars',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0 ] ],
		],
		'revenue' => [
			'type'         => 'integer',
			'description'  => 'Revenue, in US dollars',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0 ] ],
		],
		'homepage' => [
			'type'              => 'string',
			'description'       => 'Official homepage URL',
			'show_in_rest'      => true,
			// Web addresses only: the editor and the card make it a link.
			'sanitize_callback' => fn( $value ) => esc_url_raw( (string) $value, [ 'http', 'https' ] ),
		],
		'original_language' => [
			'type'         => 'string',
			'description'  => 'Original language (ISO 639-1)',
			'show_in_rest' => true,
		],
		'tmdb_rating' => [
			'type'         => 'number',
			'description'  => 'TMDb average rating (0-10)',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0, 'maximum' => 10 ] ],
		],
		'rating' => [
			'type'         => 'number',
			'description'  => 'Personal rating (0-5, half steps); absent = not rated',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0, 'maximum' => 5, 'multipleOf' => 0.5 ] ],
		],
		'backdrop_id' => [
			'type'         => 'integer',
			'description'  => 'Backdrop attachment ID (the poster is the featured image)',
			'show_in_rest' => [ 'schema' => [ 'minimum' => 0 ] ],
		],
		'schema' => [
			'type'         => 'integer',
			'description'  => 'Data format version; 1 = 3.0 format',
			'show_in_rest' => true,
		],
		// Raw TMDb response + `_fetched` envelope, JSON. Written server-side
		// only (import, refresh); never editable over REST. Exposed read-only
		// by the TMDb layer (lot 2).
		'snapshot' => [
			'type'          => 'string',
			'description'   => 'TMDb snapshot (JSON)',
			'show_in_rest'  => false,
			'auth_callback' => '__return_false',
		],
	],
];
