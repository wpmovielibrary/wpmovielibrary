/**
 * Names the movie editor must not hardcode, printed by
 * `Registrars\Blocks::editor_settings()`.
 */
const settings = window.wpmovielibraryMovieEditor || {};

export const META_PREFIX = settings.metaPrefix || '_wpmovielibrary_';

export const TAXONOMIES = settings.taxonomies || {};

export const TMDB_IMAGES = 'https://image.tmdb.org/t/p/';
