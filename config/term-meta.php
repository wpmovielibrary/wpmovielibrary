<?php

/**
 * Term meta definitions.
 *
 * Structure: key → register_term_meta() args plus `taxonomies`, a list of
 * taxonomy keys (see `config/taxonomies.php`). The `Term_Meta` registrar stores
 * each one as `_wpmovielibrary_{key}` on `wpmoly_{taxonomy}` and sets `single`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	// TMDb id of the genre, person, company or keyword, set by the importer. Lets terms be
	// matched by id rather than by name, and person terms be linked to
	// person posts later (3.2).
	'tmdb_id' => [
		'taxonomies'   => [ 'genre', 'actor', 'director', 'production_company', 'keyword' ],
		'type'         => 'integer',
		'description'  => 'TMDb ID',
		'show_in_rest' => true,
	],
];
