<?php defined( 'ABSPATH' ) || exit; ?>
@props( [ 'migration' => null ] )
@php
	// Computed here: the template engine cuts conditions at the first closing parenthesis.
	$show_migration = $migration && ( ! $migration['finished'] || $migration['failed'] || ( $migration['report'] && ! $migration['dismissed'] ) );
	$show_report    = $migration && $migration['report'] && ! $migration['dismissed'];
@endphp
@if ( $show_migration )
<div id="wpmovielibrary-migration" class="wpmovielibrary-panel wpmovielibrary-migration col-span-12" x-data="wpmovielibraryMigration( {{ wp_json_encode( [ 'done' => $migration['done'], 'total' => $migration['total'], 'finished' => $migration['finished'] ] ) }} )" x-bind:class="{ 'is-running': running }">
	<div class="wpmovielibrary-panel-header">{{ __( 'Update to wpMovieLibrary 3.0', 'wpmovielibrary' ) }}</div>
	<div class="wpmovielibrary-panel-content">
		<div class="wpmovielibrary-migration-progress">
			<progress max="{{ max( 1, $migration['total'] ) }}" value="{{ $migration['done'] }}" x-bind:max="Math.max( 1, total )" x-bind:value="done"></progress>
			<p>
				<span class="wpmovielibrary-migration-count" x-text="progress( $el.dataset.template )" data-template="{{ __( '%1$s of %2$s movies updated', 'wpmovielibrary' ) }}">{{ sprintf( __( '%1$s of %2$s movies updated', 'wpmovielibrary' ), number_format_i18n( $migration['done'] ), number_format_i18n( $migration['total'] ) ) }}</span>
				<span class="wpmovielibrary-migration-note">{{ __( 'Your 2.1 data is left untouched: you can go back to version 2.1.5 at any time.', 'wpmovielibrary' ) }}</span>
			</p>
		</div>

		@if ( $migration['failed'] )
			<div class="wpmovielibrary-migration-failed">
				<p>{{ __( 'These movies could not be updated:', 'wpmovielibrary' ) }}</p>
				<ul>
					@foreach ( $migration['failed'] as $failed )
						<li><a href="{{ esc_url( $failed['link'] ) }}">{{ $failed['title'] }}</a> — {{ $failed['message'] }}</li>
					@endforeach
				</ul>
				<button type="button" class="button" x-on:click="run( true )" x-bind:disabled="running">{{ __( 'Try again', 'wpmovielibrary' ) }}</button>
			</div>
		@endif

		@if ( $show_report )
			<div class="wpmovielibrary-migration-report">
				<p>{{ __( 'Some of your 2.1 settings work differently in 3.0. To keep the 2.1 behaviour, add the matching lines to your theme\'s functions.php or to a small plugin.', 'wpmovielibrary' ) }}</p>
				@foreach ( $migration['report'] as $entry )
					<div class="wpmovielibrary-migration-report-entry">
						<p>{{ $entry['label'] }}</p>
						@if ( '' !== $entry['snippet'] )
							<pre><code>{{ $entry['snippet'] }}</code></pre>
						@endif
					</div>
				@endforeach
				<button type="button" class="button" x-on:click="dismiss()">{{ __( 'Hide these notes', 'wpmovielibrary' ) }}</button>
			</div>
		@endif
	</div>
</div>
@endif
