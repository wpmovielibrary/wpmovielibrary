/**
 * The data the block can show (`key`, `label`), printed by
 * `Registrars\Blocks` from `Display\Movie_Field::choices()`.
 */
export const FIELDS = window.wpmovielibraryMovieField || [];

// Whether a synced pattern or a template is being edited: where cards and
// templates are made (`pagenow` and `typenow` are core's, on admin pages).
export const COMPOSE =
	'site-editor' === window.pagenow || 'wp_block' === window.typenow;
