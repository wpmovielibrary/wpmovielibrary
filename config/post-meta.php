<?php

/**
 * Post meta definitions.
 *
 * Structure: post_type → meta_key → register_post_meta() args. The final meta
 * key (`_wpmoly_{post_type}_{key}`) and the `post_type` arg are applied by the
 * `Post_Meta` registrar, which also provides a default `auth_callback`.
 *
 * Every key below except `rating` (the personal rating) is populated by the
 * TMDb importer (`WPMovieLibrary\TMDb\Movie_Importer`) from the data
 * normalized by `WPMovieLibrary\TMDb\Mapper`.
 */
return [
	'movie' => [
		'tmdb_id' => [
			'type'         => 'integer',
			'description'  => 'TMDb movie ID',
			'single'       => true,
			'show_in_rest' => true,
		],
		'imdb_id' => [
			'type'         => 'string',
			'description'  => 'IMDb movie ID',
			'single'       => true,
			'show_in_rest' => true,
		],
		'title' => [
			'type'         => 'string',
			'description'  => 'Movie title, localized in the TMDb language setting',
			'single'       => true,
			'show_in_rest' => true,
		],
		'original_title' => [
			'type'         => 'string',
			'description'  => 'Movie original title',
			'single'       => true,
			'show_in_rest' => true,
		],
		'tagline' => [
			'type'         => 'string',
			'description'  => 'Movie tagline',
			'single'       => true,
			'show_in_rest' => true,
		],
		'overview' => [
			'type'         => 'string',
			'description'  => 'Movie overview',
			'single'       => true,
			'show_in_rest' => true,
		],
		'release_date' => [
			'type'         => 'string',
			'description'  => 'Movie primary release date (Y-m-d)',
			'single'       => true,
			'show_in_rest' => true,
		],
		'local_release_date' => [
			'type'         => 'string',
			'description'  => 'Movie release date in the TMDb country setting (Y-m-d)',
			'single'       => true,
			'show_in_rest' => true,
		],
		'year' => [
			'type'         => 'integer',
			'description'  => 'Movie release year',
			'single'       => true,
			'show_in_rest' => true,
		],
		'runtime' => [
			'type'         => 'integer',
			'description'  => 'Movie runtime, in minutes',
			'single'       => true,
			'show_in_rest' => true,
		],
		'certification' => [
			'type'         => 'string',
			'description'  => 'Movie certification in the TMDb country setting',
			'single'       => true,
			'show_in_rest' => true,
		],
		'tmdb_rating' => [
			'type'         => 'number',
			'description'  => 'Movie TMDb average rating (0-10)',
			'single'       => true,
			'show_in_rest' => true,
		],
		// Personal rating, 0.0 to 5.0 in half steps (0.0 = not rated). Not a
		// TMDb field: never written by the importer.
		'rating' => [
			'type'         => 'number',
			'description'  => 'Movie personal rating (0-5)',
			'single'       => true,
			'show_in_rest' => true,
		],
		'budget' => [
			'type'         => 'integer',
			'description'  => 'Movie budget, in US dollars',
			'single'       => true,
			'show_in_rest' => true,
		],
		'revenue' => [
			'type'         => 'integer',
			'description'  => 'Movie revenue, in US dollars',
			'single'       => true,
			'show_in_rest' => true,
		],
		'homepage' => [
			'type'         => 'string',
			'description'  => 'Movie official homepage URL',
			'single'       => true,
			'show_in_rest' => true,
		],
		'poster_path' => [
			'type'         => 'string',
			'description'  => 'Movie TMDb poster path',
			'single'       => true,
			'show_in_rest' => true,
		],
		'backdrop_path' => [
			'type'         => 'string',
			'description'  => 'Movie TMDb backdrop path',
			'single'       => true,
			'show_in_rest' => true,
		],
		'director' => [
			'type'         => 'string',
			'description'  => 'Movie director(s), comma-separated',
			'single'       => true,
			'show_in_rest' => true,
		],
		// Kept as meta, on top of the actor taxonomy, to preserve the casting
		// order and the character names.
		'cast' => [
			'type'         => 'array',
			'description'  => 'Movie cast, in billing order',
			'single'       => true,
			'show_in_rest' => [
				'schema' => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'id'           => [ 'type' => 'integer' ],
							'name'         => [ 'type' => 'string' ],
							'character'    => [ 'type' => 'string' ],
							'order'        => [ 'type' => 'integer' ],
							'profile_path' => [ 'type' => 'string' ],
						],
					],
				],
			],
		],
	],
];
