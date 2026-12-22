<?php
/**
 * Block pattern: the latest movies, as a poster grid.
 *
 * Included by Registrars\Patterns, which reads its output as the pattern
 * content.
 *
 * @package WPMovieLibrary
 *
 * @var string[] $taxonomies Taxonomy names, by key.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"align":"wide","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide">
	<!-- wp:heading -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Latest movies', 'wpmovielibrary' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:wpmovielibrary/movies {"columns":6,"number":6,"align":"wide"} /-->
</div>
<!-- /wp:group -->
