<?php
/**
 * Dashboard panel: recently added movies, as a carousel.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var int[] $recently_added Movie IDs.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div id="wpmovielibrary-recently-added-movies" class="wpmovielibrary-panel">
	<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Recently Added Movies', 'wpmovielibrary' ); ?></div>
	<div class="wpmovielibrary-panel-content" x-data="wpmovielibraryCarousel" x-bind:class="{ 'is-scroll-start': atStart, 'is-scroll-end': atEnd }" x-on:resize.window="update()">
		<?php if ( ! $recently_added ) : ?>
			<p class="wpmovielibrary-panel-empty"><?php esc_html_e( 'No movies in your library yet.', 'wpmovielibrary' ); ?></p>
		<?php else : ?>
			<div class="wpmovielibrary-panel-scroll-indicator wpmovielibrary-panel-scroll-indicator-left">
				<button type="button" x-on:click="page( -1 )" aria-label="<?php esc_attr_e( 'Previous movies', 'wpmovielibrary' ); ?>"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span></button>
			</div>
			<div class="wpmovielibrary-panel-scroll-indicator wpmovielibrary-panel-scroll-indicator-right">
				<button type="button" x-on:click="page( 1 )" aria-label="<?php esc_attr_e( 'Next movies', 'wpmovielibrary' ); ?>"><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></button>
			</div>
			<div class="wpmovielibrary-panel-scroll-wrapper" x-ref="wrapper" x-on:scroll.passive="update()" x-on:wheel="wheel( $event )">
				<?php foreach ( $recently_added as $movie_id ) : ?>
					<?php $this->partial( 'partials/movie-card', [ 'movie_id' => $movie_id ] ); ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
