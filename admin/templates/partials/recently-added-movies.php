<?php defined( 'ABSPATH' ) || exit; ?>
<div id="wpmovielibrary-recently-added-movies" class="wpmovielibrary-panel">
	<div class="wpmovielibrary-panel-header">{{ __( 'Recently Added Movies', 'wpmovielibrary' ) }}</div>
	<div class="wpmovielibrary-panel-content" x-data="wpmovielibraryCarousel" x-bind:class="{ 'is-scroll-start': atStart, 'is-scroll-end': atEnd }" x-on:resize.window="update()">
		@if ( ! $recently_added )
			<p class="wpmovielibrary-panel-empty">{{ __( 'No movies in your library yet.', 'wpmovielibrary' ) }}</p>
		@else
			<div class="wpmovielibrary-panel-scroll-indicator wpmovielibrary-panel-scroll-indicator-left">
				<button type="button" x-on:click="page( -1 )"><span class="dashicons dashicons-arrow-left-alt2"></span></button>
			</div>
			<div class="wpmovielibrary-panel-scroll-indicator wpmovielibrary-panel-scroll-indicator-right">
				<button type="button" x-on:click="page( 1 )"><span class="dashicons dashicons-arrow-right-alt2"></span></button>
			</div>
			<div class="wpmovielibrary-panel-scroll-wrapper" x-ref="wrapper" x-on:scroll.passive="update()" x-on:wheel="wheel( $event )">
				@foreach ( $recently_added as $movie_id )
					@include( 'partials.movie-card', [ 'movie_id' => $movie_id ] )
				@endforeach
			</div>
		@endif
	</div>
</div>