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

	<!-- wp:query {"query":{"perPage":6,"pages":0,"offset":0,"postType":"movie","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"align":"wide","layout":{"type":"default"}} -->
	<div class="wp-block-query alignwide">
		<!-- wp:post-template {"layout":{"type":"grid","columnCount":6,"minimumColumnWidth":"8rem"}} -->
			<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"2/3"} /-->
			<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"small"} /-->
		<!-- /wp:post-template -->

		<!-- wp:query-no-results -->
			<!-- wp:paragraph -->
			<p><?php esc_html_e( 'No movies found.', 'wpmovielibrary' ); ?></p>
			<!-- /wp:paragraph -->
		<!-- /wp:query-no-results -->
	</div>
	<!-- /wp:query -->
</div>
<!-- /wp:group -->
