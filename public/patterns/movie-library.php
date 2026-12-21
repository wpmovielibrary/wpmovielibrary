<?php
/**
 * Block pattern: a library page, with the latest movies beside the genres
 * and collections.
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
	<h2 class="wp-block-heading"><?php esc_html_e( 'My movie library', 'wpmovielibrary' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'The films I own, watched and loved, or still mean to watch. Browse the latest additions, or pick a genre or a collection.', 'wpmovielibrary' ); ?></p>
	<!-- /wp:paragraph -->

	<!-- wp:columns {"align":"wide"} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column {"width":"70%"} -->
		<div class="wp-block-column" style="flex-basis:70%">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php esc_html_e( 'Latest movies', 'wpmovielibrary' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:query {"query":{"perPage":8,"pages":0,"offset":0,"postType":"movie","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"layout":{"type":"default"}} -->
			<div class="wp-block-query">
				<!-- wp:post-template {"layout":{"type":"grid","columnCount":4,"minimumColumnWidth":"8rem"}} -->
					<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"2/3"} /-->
					<!-- wp:post-title {"level":4,"isLink":true,"fontSize":"small"} /-->
				<!-- /wp:post-template -->

				<!-- wp:query-no-results -->
					<!-- wp:paragraph -->
					<p><?php esc_html_e( 'No movies found.', 'wpmovielibrary' ); ?></p>
					<!-- /wp:paragraph -->
				<!-- /wp:query-no-results -->
			</div>
			<!-- /wp:query -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"30%"} -->
		<div class="wp-block-column" style="flex-basis:30%">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php esc_html_e( 'Genres', 'wpmovielibrary' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:categories {"taxonomy":"<?php echo esc_attr( $taxonomies['genre'] ); ?>","showPostCounts":true} /-->

			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading"><?php esc_html_e( 'Collections', 'wpmovielibrary' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:categories {"taxonomy":"<?php echo esc_attr( $taxonomies['collection'] ); ?>","showPostCounts":true} /-->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
