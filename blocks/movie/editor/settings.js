/**
 * Names the movie editor must not hardcode, printed by
 * `Registrars\Blocks::editor_settings()`.
 */
const settings = window.wpmovielibraryMovieEditor || {};

export const META_PREFIX = settings.metaPrefix || '_wpmovielibrary_';

export const TAXONOMIES = settings.taxonomies || {};

// The taxonomies of the user's own details (`my-details.js`).
export const DETAILS = Object.values( TAXONOMIES ).filter(
	( { details } ) => details
);

// The taxonomies the movie editor has fields for (`details.js`).
export const FIELDS = Object.values( TAXONOMIES ).filter(
	( { field } ) => field
);

// Country setting: whose release date and certification are the local ones.
export const COUNTRY = settings.country || '';

export const TMDB_IMAGES = 'https://image.tmdb.org/t/p/';
