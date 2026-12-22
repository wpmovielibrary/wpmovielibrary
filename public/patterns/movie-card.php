<?php
/**
 * Block pattern: the model of the user's own movie card.
 *
 * Included by Registrars\Patterns, which reads its output as the pattern
 * content; copied by Display\Composition::create().
 *
 * @package WPMovieLibrary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:columns -->
<div class="wp-block-columns">
	<!-- wp:column {"width":"33.33%"} -->
	<div class="wp-block-column" style="flex-basis:33.33%">
		<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"2/3","sizeSlug":"large"} /-->
	</div>
	<!-- /wp:column -->

	<!-- wp:column {"width":"66.66%"} -->
	<div class="wp-block-column" style="flex-basis:66.66%">
		<!-- wp:post-title {"isLink":true} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"tagline","style":{"typography":{"fontStyle":"italic","fontWeight":"400"}}} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"rating"} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"director","showLabel":true} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"writer","showLabel":true} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"release_date","showLabel":true} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"runtime","showLabel":true} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"genres","showLabel":true} /-->

		<!-- wp:wpmovielibrary/movie-field {"field":"overview"} /-->
	</div>
	<!-- /wp:column -->
</div>
<!-- /wp:columns -->
