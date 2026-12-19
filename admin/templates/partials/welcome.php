<?php defined( 'ABSPATH' ) || exit; ?>
@props( [ 'totals' => [] ] )
<div id="wpmovielibrary-welcome" class="wpmovielibrary-panel wpmovielibrary-welcome">
	<div class="wpmovielibrary-panel-header">{{ __( 'Welcome to your movie library', 'wpmovielibrary' ) }}</div>
	<div class="wpmovielibrary-panel-content">
		<p>{{ __( 'Your library is empty for now. Add movies one by one, or paste a whole list of titles into the importer: wpMovieLibrary finds them on TMDb and fills in their details, cast, posters and backdrops.', 'wpmovielibrary' ) }}</p>
		@php
			$pending = (int) ( $totals['imported'] ?? 0 ) + (int) ( $totals['queued'] ?? 0 );
		@endphp
		@if ( $pending )
			<p>{{ sprintf( _n( '%s movie is waiting in the importer.', '%s movies are waiting in the importer.', $pending, 'wpmovielibrary' ), number_format_i18n( $pending ) ) }}</p>
		@endif
		<div class="wpmovielibrary-welcome-actions">
			<a class="button button-primary button-hero" href="{{ esc_url( admin_url( 'admin.php?page=wpmovielibrary-importer' ) ) }}">{{ __( 'Import movies', 'wpmovielibrary' ) }}</a>
			<a class="button button-hero" href="{{ esc_url( admin_url( 'post-new.php?post_type=movie' ) ) }}">{{ __( 'Add a movie', 'wpmovielibrary' ) }}</a>
		</div>
	</div>
</div>
