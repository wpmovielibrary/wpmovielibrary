<?php defined( 'ABSPATH' ) || exit; ?>
@extends('layout')

@props([
	'tmdb_api_key'  => '',
	'tmdb_language' => 'en',
	'tmdb_country'  => 'US',
	'display_card'   => 'before',
	'display_home'   => false,
	'display_search' => true,
	'delete_data'    => false,
	'saved'         => false,
])

@section('content')
	<div class="wpmovielibrary-panels">
		<form class="wpmovielibrary-panel wpmovielibrary-settings" method="post" action="{{ esc_url( admin_url( 'admin-post.php' ) ) }}">
			<input type="hidden" name="action" value="wpmovielibrary_save_settings">
			{!! wp_nonce_field( 'wpmovielibrary_save_settings', '_wpnonce', true, false ) !!}

				<div class="wpmovielibrary-panel-header">{{ esc_html__( 'Settings', 'wpmovielibrary' ) }}</div>
				<div class="wpmovielibrary-panel-content">
					<div class="wpmovielibrary-settings-section">
						<div class="wpmovielibrary-settings-section-header">
							{{ esc_html__( 'TMDb', 'wpmovielibrary' ) }}
						</div>
						<div class="wpmovielibrary-settings-section-fields">
							<div class="wpmovielibrary-settings-field">
								<div class="wpmovielibrary-settings-field-label">
									<label for="wpmoly-tmdb-api-key">{{ esc_html__( 'API Key', 'wpmovielibrary' ) }}</label>
									<p class="description">{{ esc_html__( 'Optional. Without a key, TMDb requests go through the wpMovieLibrary relay.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									<input type="password" id="wpmoly-tmdb-api-key" name="wpmovielibrary_settings[tmdb][api_key]" value="{{ $tmdb_api_key }}" class="regular-text" autocomplete="off">
								</div>
							</div>
							<div class="wpmovielibrary-settings-field">
								<div class="wpmovielibrary-settings-field-label">
									<label for="wpmoly-tmdb-language">{{ esc_html__( 'Language', 'wpmovielibrary' ) }}</label>
									<p class="description">{{ esc_html__( 'Preferred language for TMDb metadata, as an ISO 639-1 code.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									@include( 'partials.searchable-select', [ 'select_id' => 'wpmoly-tmdb-language', 'select_name' => 'wpmovielibrary_settings[tmdb][language]', 'select_options' => $languages, 'select_value' => $tmdb_language, 'placeholder' => __( 'Search languages…', 'wpmovielibrary' ) ] )
								</div>
							</div>
							<div class="wpmovielibrary-settings-field">
								<div class="wpmovielibrary-settings-field-label">
									<label for="wpmoly-tmdb-country">{{ esc_html__( 'Country', 'wpmovielibrary' ) }}</label>
									<p class="description">{{ esc_html__( 'Preferred country for release dates and certifications, as an ISO 3166-1 code.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									@include( 'partials.searchable-select', [ 'select_id' => 'wpmoly-tmdb-country', 'select_name' => 'wpmovielibrary_settings[tmdb][country]', 'select_options' => $countries, 'select_value' => $tmdb_country, 'placeholder' => __( 'Search countries…', 'wpmovielibrary' ) ] )
								</div>
							</div>
						</div>
					</div>
					<div class="wpmovielibrary-settings-section">
						<div class="wpmovielibrary-settings-section-header">
							{{ esc_html__( 'Display', 'wpmovielibrary' ) }}
						</div>
						<div class="wpmovielibrary-settings-section-fields">
							<div class="wpmovielibrary-settings-field">
								<div class="wpmovielibrary-settings-field-label">
									<label for="wpmoly-display-card">{{ esc_html__( 'Movie card', 'wpmovielibrary' ) }}</label>
									<p class="description">{{ esc_html__( 'Where the movie card goes in the movie page, with classic themes. Block themes use the movie template.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									<select id="wpmoly-display-card" name="wpmovielibrary_settings[display][card]">
										<option value="before"{!! selected( $display_card, 'before', false ) !!}>{{ esc_html__( 'Before the content', 'wpmovielibrary' ) }}</option>
										<option value="after"{!! selected( $display_card, 'after', false ) !!}>{{ esc_html__( 'After the content', 'wpmovielibrary' ) }}</option>
										<option value="none"{!! selected( $display_card, 'none', false ) !!}>{{ esc_html__( 'Hidden', 'wpmovielibrary' ) }}</option>
									</select>
								</div>
							</div>
							<div class="wpmovielibrary-settings-field is-card-styles">
								<div class="wpmovielibrary-settings-field-label">
									<span class="wpmovielibrary-settings-field-title" id="wpmoly-display-theme">{{ __( 'Card style', 'wpmovielibrary' ) }}</span>
									<p class="description">{{ __( 'The layout of the movie card, with classic and block themes alike. Poster, tabs, sheet and vintage come from the 2017-19 movie headboxes. Colours and fonts follow your theme.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									<div class="wpmovielibrary-card-styles" role="radiogroup" aria-labelledby="wpmoly-display-theme">
										@foreach ( $card_themes as $theme_key => $theme )
										<label class="wpmovielibrary-card-style">
											<input type="radio" name="wpmovielibrary_settings[display][theme]" value="{{ $theme_key }}"{!! checked( $display_theme, $theme_key, false ) !!}>
											<img src="{{ esc_url( $card_themes_url . $theme_key . '.svg' ) }}" alt="" width="200" height="130">
											<span class="wpmovielibrary-card-style-label">{{ $theme['label'] }}</span>
											<span class="wpmovielibrary-card-style-description">{{ $theme['description'] }}</span>
										</label>
										@endforeach
									</div>
								</div>
							</div>
							<div class="wpmovielibrary-settings-field">
								<div class="wpmovielibrary-settings-field-label">
									<label for="wpmoly-display-home">{{ esc_html__( 'Home page', 'wpmovielibrary' ) }}</label>
									<p class="description">{{ esc_html__( 'Show movies with the latest posts on the home page.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									<input type="hidden" name="wpmovielibrary_settings[display][home]" value="0">
									<input type="checkbox" id="wpmoly-display-home" name="wpmovielibrary_settings[display][home]" value="1"{!! checked( $display_home, true, false ) !!}>
								</div>
							</div>
							<div class="wpmovielibrary-settings-field">
								<div class="wpmovielibrary-settings-field-label">
									<label for="wpmoly-display-search">{{ esc_html__( 'Search', 'wpmovielibrary' ) }}</label>
									<p class="description">{{ esc_html__( 'Include movies in the site search results.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									<input type="hidden" name="wpmovielibrary_settings[display][search]" value="0">
									<input type="checkbox" id="wpmoly-display-search" name="wpmovielibrary_settings[display][search]" value="1"{!! checked( $display_search, true, false ) !!}>
								</div>
							</div>
						</div>
					</div>
					<div class="wpmovielibrary-settings-section">
						<div class="wpmovielibrary-settings-section-header">
							{{ esc_html__( 'Uninstall', 'wpmovielibrary' ) }}
						</div>
						<div class="wpmovielibrary-settings-section-fields">
							<div class="wpmovielibrary-settings-field">
								<div class="wpmovielibrary-settings-field-label">
									<label for="wpmoly-uninstall-delete-data">{{ esc_html__( 'Delete the library', 'wpmovielibrary' ) }}</label>
									<p class="description">{{ esc_html__( 'When the plugin is deleted, delete every movie with its downloaded images, the collections, genres, actors, directors and details, and the settings, including everything version 2.1 stored: the library cannot be restored afterwards, by any version. Otherwise only the settings and caches of this version are removed and the library stays.', 'wpmovielibrary' ) }}</p>
								</div>
								<div class="wpmovielibrary-settings-field-input">
									<input type="hidden" name="wpmovielibrary_settings[uninstall][delete_data]" value="0">
									<input type="checkbox" id="wpmoly-uninstall-delete-data" name="wpmovielibrary_settings[uninstall][delete_data]" value="1"{!! checked( $delete_data, true, false ) !!}>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="wpmovielibrary-panel-footer">
					<div class="wpmovielibrary-settings-notices">
						@if ( $saved )
							<div class="notice notice-success">{{ esc_html__( 'Settings saved.', 'wpmovielibrary' ) }}</div>
						@endif
					</div>
					<div class="wpmovielibrary-settings-actions">
						<button type="submit" class="button button-primary">{{ esc_html__( 'Save Settings', 'wpmovielibrary' ) }}</button>
					</div>
				</div>
			
		</form>
	</div>
@endsection
