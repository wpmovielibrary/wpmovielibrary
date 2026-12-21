<?php

/**
 * 2.1 settings, for the migration (`docs/settings-3.0.md`, section 5).
 *
 * - `defaults`: 2.1 default values (`includes/config/wpmoly-settings.php` in
 *   the `2.1` branch), keys without their `wpmoly-` prefix. 2.1 only stores
 *   the settings saved at least once: a key missing from `wpmoly_settings`
 *   holds its 2.1 default, which is what the site ran with.
 * - `report`: the 2.1 settings that 3.0 turns into decisions. A rule applies
 *   when one of its `keys` differs from its 2.1 default (an untouched 2.1
 *   setting was not a choice). `snippet` receives the site's 2.1 values and
 *   returns PHP restoring them through the matching filter, or `''` when
 *   there is no equivalent and the line is only informative.
 *   `theme_overrides` has no 2.1 setting: it is reported when the theme
 *   holds 2.1 template overrides, its `keys` being their files.
 *
 * Filters named here that the plugin does not apply yet are implemented with
 * the public display (lot 8), with the signatures given in the snippets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Values written into the report's filter snippets, as PHP code.
$wpmovielibrary_export = static fn( $value ) => var_export( $value, true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export

// 2.1 image sizes → TMDb sizes accepted by `TMDb\Images`.
$wpmovielibrary_sizes = [
	'xx-small' => 'w342',
	'x-small'  => 'w342',
	'small'    => 'w342',
	'medium'   => 'w342',
	'large'    => 'w500',
	'full'     => 'w780',
	'original' => 'original',
];

$wpmovielibrary_image_sizes = [
	'small'    => 'w300',
	'medium'   => 'w780',
	'full'     => 'w1280',
	'original' => 'original',
];

$wpmovielibrary_taxonomies = [ 'collection', 'genre', 'actor' ];

return [
	'defaults' => [
		// Settings kept in 3.0.
		'api-internal'       => 0,
		'api-key'            => '',
		'api-language'       => 'en',
		'api-country'        => 'US',
		'headbox-enable'     => 1,
		'headbox-position'   => 'top',
		'frontpage'          => 1,
		'search'             => 0,
		'rewrite-enable'     => 1,
		'rewrite-movie'      => 'movies',
		'rewrite-collection' => 'collection',
		'rewrite-genre'      => 'genre',
		'rewrite-actor'      => 'actor',

		// Settings turned into decisions.
		'api-country-alt'           => 'US',
		'actor-limit'               => 0,
		'poster-size'               => 'original',
		'images-size'               => 'original',
		'poster-title'              => sprintf( '%s "{title}"', __( 'Poster for the movie', 'wpmovielibrary' ) ),
		'poster-description'        => sprintf( '© {year} {production} − %s', __( 'All right reserved.', 'wpmovielibrary' ) ),
		'image-title'               => sprintf( '%s "{title}"', __( 'Image from the movie', 'wpmovielibrary' ) ),
		'image-description'         => sprintf( '© {year} {production} − %s', __( 'All right reserved.', 'wpmovielibrary' ) ),
		'posters-delete'            => 0,
		'images-delete'             => 0,
		'enable-categories'         => 0,
		'enable-tags'               => 0,
		'enable-collection'         => 1,
		'enable-genre'              => 1,
		'enable-actor'              => 1,
		'genre-autocomplete'        => 1,
		'actor-autocomplete'        => 1,
		'collection-posts'          => 0,
		'genre-posts'               => 0,
		'actor-posts'               => 0,
		'collection-post-types'     => [ 'post', 'page' ],
		'genre-post-types'          => [ 'post', 'page' ],
		'actor-post-types'          => [ 'post', 'page' ],
		'excerpt'                   => 1,
		'excerpt-length'            => '75',
		'format-date'               => 'j F Y',
		'format-time'               => 'G \h i \m\i\n',
		'format-rating'             => '5',
		'show-meta'                 => 'posts_only',
		'meta-links'                => 'posts_only',
		'show-details'              => 'posts_only',
		'details-icons'             => 1,
		'headbox-theme'             => 'wpmoly',
		'headbox-tabs'              => [ 'overview', 'meta', 'details', 'images', 'actors' ],
		'translate-countries'       => 1,
		'translate-languages'       => 1,
		'cache-expire'              => 3600,
		'movie-archives'            => '',
		'collection-archives'       => '',
		'genre-archives'            => '',
		'actor-archives'            => '',
		// 2.1 archive pages: kept as pages showing the movies or the terms.
		'movie-archives-position'      => 'top',
		'movie-archives-grid-columns'  => 4,
		'movie-archives-grid-rows'     => 6,
		'movie-archives-movies-order'  => 'ASC',
		'movie-archives-movies-orderby' => 'title',
		'tax-archives-position'        => 'top',
		'tax-archives-hide-empty'      => 1,
		'tax-archives-terms-orderby'   => 'title',
		'tax-archives-terms-order'     => 'ASC',
		'tax-archives-terms-per-page'  => 50,
		'tax-archives-terms-limit'     => 999,
		// 2.1 archive menus and titles (letters, sort, views).
		'movie-archives-menu'           => 1,
		'movie-archives-title-rewrite'  => 1,
		'movie-archives-frontend-edit'  => 0,
		'movie-archives-movies-limit'   => 99,
		'tax-archives-menu'             => 1,
		'tax-archives-title-rewrite'    => 1,
		'tax-archives-frontend-edit'    => 0,
	],

	// Defaults 2.1 translated when they were saved: a value in the same
	// shape, whatever the language of its fixed words, is the default
	// saved under another locale, not a change.
	'translated' => [
		'poster-title'       => '/^.+ "\{title\}"$/u',
		'image-title'        => '/^.+ "\{title\}"$/u',
		'poster-description' => '/^© \{year\} \{production\} − .+$/u',
		'image-description'  => '/^© \{year\} \{production\} − .+$/u',
	],

	'report' => [
		'theme_overrides' => [
			'keys'    => [],
			/* translators: %s: template files, relative to the theme folder. */
			'label'   => __( 'Theme templates: 3.0 does not use the templates your theme overrides (%s). Movie cards, lists and widgets show in the 3.0 layout; check these pages after the update.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => '',
		],
		'actor_limit' => [
			'keys'    => [ 'actor-limit' ],
			'label'   => __( 'Actors imported per movie: 3.0 imports the first 20 actors.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's actor limit (0: no limit).\nadd_filter( 'wpmovielibrary/import/actor_limit', fn() => %d );",
				(int) $v['actor-limit']
			),
		],
		'fallback_country' => [
			'keys'    => [ 'api-country-alt' ],
			'label'   => __( 'Alternative country for release dates and certifications: 3.0 falls back to the United States.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's alternative country.\nadd_filter( 'wpmovielibrary/tmdb/fallback_country', fn() => %s );",
				$wpmovielibrary_export( strtoupper( (string) $v['api-country-alt'] ) )
			),
		],
		'image_size' => [
			'keys'    => [ 'poster-size', 'images-size' ],
			'label'   => __( 'Image sizes: 3.0 downloads posters and backdrops in their original size.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's image sizes.\nadd_filter( 'wpmovielibrary/import/image_size', fn( \$size, \$type ) => 'poster' === \$type ? %s : %s, 10, 2 );",
				$wpmovielibrary_export( $wpmovielibrary_sizes[ $v['poster-size'] ] ?? 'original' ),
				$wpmovielibrary_export( $wpmovielibrary_image_sizes[ $v['images-size'] ] ?? 'original' )
			),
		],
		'image_attributes' => [
			'keys'    => [ 'poster-title', 'poster-description', 'image-title', 'image-description' ],
			'label'   => __( 'Image titles and descriptions: 3.0 titles images "Title (year) — poster" and leaves the description empty.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's image titles and descriptions.\n"
				. "add_filter( 'wpmovielibrary/import/image_attributes', function ( \$attributes, \$movie_id, \$type ) {\n"
				. "\t\$snapshot = json_decode( (string) get_post_meta( \$movie_id, '_wpmovielibrary_snapshot', true ), true ) ?: [];\n"
				. "\t\$tags     = [\n"
				. "\t\t'{title}'         => get_post_meta( \$movie_id, '_wpmovielibrary_title', true ),\n"
				. "\t\t'{originaltitle}' => get_post_meta( \$movie_id, '_wpmovielibrary_original_title', true ),\n"
				. "\t\t'{year}'          => get_post_meta( \$movie_id, '_wpmovielibrary_year', true ),\n"
				. "\t\t'{production}'    => implode( ', ', array_column( \$snapshot['production_companies'] ?? [], 'name' ) ),\n"
				. "\t\t'{director}'      => implode( ', ', wp_get_object_terms( \$movie_id, 'wpmoly_director', [ 'fields' => 'names' ] ) ),\n"
				. "\t];\n"
				. "\t\$attributes['title']       = strtr( 'poster' === \$type ? %s : %s, \$tags );\n"
				. "\t\$attributes['description'] = strtr( 'poster' === \$type ? %s : %s, \$tags );\n"
				. "\treturn \$attributes;\n"
				. "}, 10, 3 );",
				$wpmovielibrary_export( (string) $v['poster-title'] ),
				$wpmovielibrary_export( (string) $v['image-title'] ),
				$wpmovielibrary_export( (string) $v['poster-description'] ),
				$wpmovielibrary_export( (string) $v['image-description'] )
			),
		],
		'delete_images' => [
			'keys'    => [ 'posters-delete', 'images-delete' ],
			'label'   => __( 'Deleting a movie: 3.0 keeps its images in the media library.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => "// Delete a movie's images with the movie, as 2.1 did.\nadd_filter( 'wpmovielibrary/movie/delete_images', '__return_true' );",
		],
		'categories_tags' => [
			'keys'    => [ 'enable-categories', 'enable-tags' ],
			'label'   => __( 'Categories and tags: 3.0 does not attach them to movies.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep categories and tags on movies.\nadd_filter( 'wpmovielibrary/movie/taxonomies', fn( \$wpmovielibrary_taxonomies ) => array_merge( \$wpmovielibrary_taxonomies, %s ) );",
				$wpmovielibrary_export( array_values( array_filter( [
					! empty( $v['enable-categories'] ) ? 'category' : '',
					! empty( $v['enable-tags'] ) ? 'post_tag' : '',
				] ) ) )
			),
		],
		'disabled_taxonomies' => [
			'keys'    => [ 'enable-collection', 'enable-genre', 'enable-actor' ],
			'label'   => __( 'Disabled taxonomies: 3.0 always registers collections, genres and actors.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Hide the taxonomies 2.1 had disabled.\nadd_filter( 'register_taxonomy_args', fn( \$args, \$taxonomy ) => in_array( \$taxonomy, %s, true ) ? array_merge( \$args, [ 'public' => false, 'show_ui' => false, 'show_in_rest' => false ] ) : \$args, 10, 2 );",
				$wpmovielibrary_export( array_values( array_map(
					fn( $key ) => "wpmoly_{$key}",
					array_filter( $wpmovielibrary_taxonomies, fn( $key ) => empty( $v[ "enable-{$key}" ] ) )
				) ) )
			),
		],
		'autocomplete' => [
			// Collections are never filled by the 3.0 importer: only genres
			// and actors can differ from the 2.1 behaviour.
			'keys'    => [ 'genre-autocomplete', 'actor-autocomplete' ],
			'label'   => __( 'Automatic genres and actors: 3.0 always fills them on import.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Do not fill these taxonomies on import, as 2.1 was set.\nadd_filter( 'wpmovielibrary/import/terms', fn( \$terms, \$taxonomy ) => in_array( \$taxonomy, %s, true ) ? [] : \$terms, 10, 2 );",
				$wpmovielibrary_export( array_values( array_filter( [ 'genre', 'actor' ], fn( $key ) => empty( $v[ "{$key}-autocomplete" ] ) ) ) )
			),
		],
		'object_types' => [
			'keys'    => [ 'collection-posts', 'genre-posts', 'actor-posts' ],
			'label'   => __( 'Taxonomies on other post types: 3.0 attaches collections, genres and actors to movies only.', 'wpmovielibrary' ),
			'snippet' => static function ( $v ) use ( $wpmovielibrary_export, $wpmovielibrary_taxonomies ) {
				$types = [];
				foreach ( $wpmovielibrary_taxonomies as $key ) {
					if ( ! empty( $v[ "{$key}-posts" ] ) ) {
						$types[ $key ] = array_values( (array) $v[ "{$key}-post-types" ] );
					}
				}
				return sprintf(
					"// Keep 2.1's taxonomies on other post types.\nadd_filter( 'wpmovielibrary/taxonomies/object_types', function ( \$object_types, \$taxonomy ) {\n\t\$extra = %s;\n\treturn array_merge( \$object_types, \$extra[ \$taxonomy ] ?? [] );\n}, 10, 2 );",
					str_replace( "\n", "\n\t", $wpmovielibrary_export( $types ) )
				);
			},
		],
		'excerpt' => [
			'keys'    => [ 'excerpt' ],
			'label'   => __( 'Excerpts: 3.0 shows the overview as excerpt of movies that have none.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => "// Keep movie excerpts as written, as 2.1 was set.\nadd_filter( 'wpmovielibrary/movie/excerpt', fn( \$excerpt, \$movie_id ) => get_post_field( 'post_excerpt', \$movie_id ), 10, 2 );",
		],
		'excerpt_length' => [
			'keys'    => [ 'excerpt-length' ],
			'label'   => __( 'Excerpt length: 3.0 uses the WordPress excerpt length.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's excerpt length for movies.\nadd_filter( 'excerpt_length', fn( \$length ) => 'movie' === get_post_type() ? %d : \$length );",
				(int) $v['excerpt-length']
			),
		],
		'format_date' => [
			'keys'    => [ 'format-date' ],
			'label'   => __( 'Date format: 3.0 uses the site date format (Settings → General).', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's release date format.\nadd_filter( 'wpmovielibrary/format/release_date', fn( \$formatted, \$date ) => wp_date( %s, strtotime( \$date ) ), 10, 2 );",
				$wpmovielibrary_export( (string) $v['format-date'] )
			),
		],
		'format_time' => [
			'keys'    => [ 'format-time' ],
			'label'   => __( 'Runtime format: 3.0 shows runtimes as "2 h 28 min".', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's runtime format.\nadd_filter( 'wpmovielibrary/format/runtime', fn( \$formatted, \$minutes ) => gmdate( %s, \$minutes * 60 ), 10, 2 );",
				$wpmovielibrary_export( (string) $v['format-time'] )
			),
		],
		'cache' => [
			'keys'    => [ 'cache-expire' ],
			'label'   => __( 'Cache expiration: 3.0 keeps cached data for a day.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => sprintf(
				"// Keep 2.1's cache expiration (seconds).\nadd_filter( 'wpmovielibrary/cache/expiration', fn() => %d );",
				(int) $v['cache-expire']
			),
		],
		'format_rating' => [
			'keys'    => [ 'format-rating' ],
			'label'   => __( 'Ratings out of 10: 3.0 keeps showing them out of 10 (ten stars). To show five stars, add this snippet:', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => "add_filter( 'wpmovielibrary/format/rating_scale', fn() => 5 );",
		],
		'card' => [
			'keys'    => [ 'show-meta', 'meta-links', 'show-details', 'details-icons', 'headbox-tabs' ],
			'label'   => __( 'Movie metadata, details and headbox tabs: 3.0 shows a fixed set in the movie card (its theme follows your 2.1 headbox theme and can be changed in the settings); the card theme shows can be changed with the wpmovielibrary/card/meta and wpmovielibrary/card/details filters.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => '',
		],
		'translations' => [
			'keys'    => [ 'translate-countries', 'translate-languages' ],
			'label'   => __( 'Untranslated country and language names: 3.0 shows them in the site language.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => '',
		],
		'archives' => [
			'keys'    => [ 'movie-archives', 'collection-archives', 'genre-archives', 'actor-archives' ],
			'label'   => __( 'Archive pages: they are kept, and can be changed in the settings (Archive pages); their grids, sorts and menus follow your 2.1 settings.', 'wpmovielibrary' ),
			'snippet' => static fn( $v ) => '',
		],
	],
];
