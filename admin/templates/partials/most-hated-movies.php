<?php defined( 'ABSPATH' ) || exit; ?>
<div id="wpmovielibrary-most-hated-movies" class="wpmovielibrary-panel col-span-6">
	<div class="wpmovielibrary-panel-header">{{ __( 'Most Hated Movies', 'wpmovielibrary' ) }}</div>
	<div class="wpmovielibrary-panel-content" x-data="wpmovielibraryCarousel" x-bind:class="{ 'is-scroll-start': atStart, 'is-scroll-end': atEnd }" x-on:resize.window="update()">
		@if ( ! $most_hated )
			<p class="wpmovielibrary-panel-empty">{{ __( 'No rated movies yet.', 'wpmovielibrary' ) }}</p>
		@else
			<div class="wpmovielibrary-panel-scroll-indicator wpmovielibrary-panel-scroll-indicator-left">
				<button type="button" x-on:click="page( -1 )"><span class="dashicons dashicons-arrow-left-alt2"></span></button>
			</div>
			<div class="wpmovielibrary-panel-scroll-indicator wpmovielibrary-panel-scroll-indicator-right">
				<button type="button" x-on:click="page( 1 )"><span class="dashicons dashicons-arrow-right-alt2"></span></button>
			</div>
			<div class="wpmovielibrary-panel-scroll-wrapper" x-ref="wrapper" x-on:scroll.passive="update()" x-on:wheel="wheel( $event )">
				@foreach ( $most_hated as $movie_id )
					@include( 'partials.movie-card', [ 'movie_id' => $movie_id, 'show_rating' => true ] )
				@endforeach
			</div>
		@endif
	</div>
</div>