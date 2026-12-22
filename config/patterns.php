<?php

/**
 * Block patterns.
 *
 * Structure: pattern key → `register_block_pattern()` properties, without
 * `content`: `Registrars\Patterns` reads it from `public/patterns/{key}.php`
 * and registers the pattern as `wpmovielibrary/{key}`, in the "Movie
 * Library" category. Examples to start from, made of the movie grid block
 * and core blocks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'latest-movies' => [
		'title'       => __( 'Latest movies', 'wpmovielibrary' ),
		'description' => __( 'A heading and the six movies added last, as a poster grid.', 'wpmovielibrary' ),
		'keywords'    => [ __( 'movies', 'wpmovielibrary' ), __( 'posters', 'wpmovielibrary' ), __( 'grid', 'wpmovielibrary' ) ],
	],
	'movie-library' => [
		'title'       => __( 'Movie library', 'wpmovielibrary' ),
		'description' => __( 'A library page: introduction, the latest movies as a poster grid, and the genres and collections with their movie counts.', 'wpmovielibrary' ),
		'keywords'    => [ __( 'movies', 'wpmovielibrary' ), __( 'genres', 'wpmovielibrary' ), __( 'collections', 'wpmovielibrary' ) ],
	],
	// The model of the user's own movie card (`Display\Composition`): it only
	// makes sense there.
	'movie-card' => [
		'title'       => __( 'Movie card', 'wpmovielibrary' ),
		'description' => __( 'A movie card to change as you like: poster, title, rating, main details and overview.', 'wpmovielibrary' ),
		'inserter'    => false,
	],
];
