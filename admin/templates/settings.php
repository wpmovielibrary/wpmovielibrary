<?php
/**
 * Settings page.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var string  $tmdb_api_key    Last characters of the personal TMDb API key, empty when none is set.
 * @var string  $tmdb_language   TMDb language code.
 * @var string  $tmdb_country    TMDb country code.
 * @var array[] $languages       Language choices, see partials/searchable-select.
 * @var array[] $countries       Country choices, see partials/searchable-select.
 * @var string  $display_card    Card position: `before`, `after` or `none`.
 * @var string  $display_theme   Card style.
 * @var array[] $card_themes     `label` and `description`, by style.
 * @var string  $card_themes_url URL of the style illustrations.
 * @var bool    $display_home    Movies on the home page.
 * @var bool    $display_search  Movies in the search results.
 * @var bool    $legacy_site     The site ran 2.1.
 * @var bool    $legacy_api      The 2.1 PHP API is defined.
 * @var bool    $delete_data     Delete the library on uninstall.
 * @var bool    $saved           Whether the settings were just saved.
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$tmdb_api_key ??= '';
$tmdb_language ??= 'en';
$tmdb_country ??= 'US';
$display_card ??= 'before';
$display_home ??= false;
$display_search ??= true;
$legacy_site ??= false;
$legacy_api ??= true;
$delete_data ??= false;
$saved ??= false;
?>
<div class="wpmovielibrary-panels">
	<form class="wpmovielibrary-panel wpmovielibrary-settings" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="wpmovielibrary_save_settings">
		<?php wp_nonce_field( 'wpmovielibrary_save_settings' ); ?>

		<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Settings', 'wpmovielibrary' ); ?></div>
		<div class="wpmovielibrary-panel-content">
			<div class="wpmovielibrary-settings-section">
				<div class="wpmovielibrary-settings-section-header">
					<?php esc_html_e( 'TMDb', 'wpmovielibrary' ); ?>
				</div>
				<div class="wpmovielibrary-settings-section-fields">
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-tmdb-api-key"><?php esc_html_e( 'API Key', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'Optional. Without a key, TMDb requests go through the wpMovieLibrary relay.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<?php if ( '' !== $tmdb_api_key ) : ?>
								<input type="password" id="wpmoly-tmdb-api-key" name="wpmovielibrary_settings[tmdb][api_key]" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr( sprintf( /* translators: %s: last characters of the TMDb API key */ __( 'Key ending in %s; type another to replace it', 'wpmovielibrary' ), $tmdb_api_key ) ); ?>">
								<p><label><input type="checkbox" name="wpmovielibrary_settings[tmdb][api_key_remove]" value="1"> <?php esc_html_e( 'Remove the key (use the relay)', 'wpmovielibrary' ); ?></label></p>
							<?php else : ?>
								<input type="password" id="wpmoly-tmdb-api-key" name="wpmovielibrary_settings[tmdb][api_key]" value="" class="regular-text" autocomplete="new-password">
							<?php endif; ?>
						</div>
					</div>
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-tmdb-language"><?php esc_html_e( 'Language', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'Preferred language for TMDb metadata, as an ISO 639-1 code.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<?php $this->partial( 'partials/searchable-select', [ 'select_id' => 'wpmoly-tmdb-language', 'select_name' => 'wpmovielibrary_settings[tmdb][language]', 'select_options' => $languages, 'select_value' => $tmdb_language, 'placeholder' => __( 'Search languages…', 'wpmovielibrary' ) ] ); ?>
						</div>
					</div>
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-tmdb-country"><?php esc_html_e( 'Country', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'Preferred country for release dates and certifications, as an ISO 3166-1 code.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<?php $this->partial( 'partials/searchable-select', [ 'select_id' => 'wpmoly-tmdb-country', 'select_name' => 'wpmovielibrary_settings[tmdb][country]', 'select_options' => $countries, 'select_value' => $tmdb_country, 'placeholder' => __( 'Search countries…', 'wpmovielibrary' ) ] ); ?>
						</div>
					</div>
				</div>
			</div>
			<div class="wpmovielibrary-settings-section">
				<div class="wpmovielibrary-settings-section-header">
					<?php esc_html_e( 'Display', 'wpmovielibrary' ); ?>
				</div>
				<div class="wpmovielibrary-settings-section-fields">
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-display-card"><?php esc_html_e( 'Movie card', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'Where the movie card goes in the movie page, with classic themes. Block themes use the movie template.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<select id="wpmoly-display-card" name="wpmovielibrary_settings[display][card]">
								<option value="before"<?php selected( $display_card, 'before' ); ?>><?php esc_html_e( 'Before the content', 'wpmovielibrary' ); ?></option>
								<option value="after"<?php selected( $display_card, 'after' ); ?>><?php esc_html_e( 'After the content', 'wpmovielibrary' ); ?></option>
								<option value="none"<?php selected( $display_card, 'none' ); ?>><?php esc_html_e( 'Hidden', 'wpmovielibrary' ); ?></option>
							</select>
						</div>
					</div>
					<div class="wpmovielibrary-settings-field is-card-styles">
						<div class="wpmovielibrary-settings-field-label">
							<span class="wpmovielibrary-settings-field-title" id="wpmoly-display-theme"><?php esc_html_e( 'Card style', 'wpmovielibrary' ); ?></span>
							<p class="description"><?php esc_html_e( 'The layout of the movie card, with classic and block themes alike. Poster, tabs, sheet and vintage come from the 2017-19 movie headboxes. Colours and fonts follow your theme.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<div class="wpmovielibrary-card-styles" role="radiogroup" aria-labelledby="wpmoly-display-theme">
								<?php foreach ( $card_themes as $theme_key => $theme ) : ?>
								<label class="wpmovielibrary-card-style">
									<input type="radio" name="wpmovielibrary_settings[display][theme]" value="<?php echo esc_attr( $theme_key ); ?>"<?php checked( $display_theme, $theme_key ); ?>>
									<img src="<?php echo esc_url( $card_themes_url . $theme_key . '.svg' ); ?>" alt="" width="200" height="130">
									<span class="wpmovielibrary-card-style-label"><?php echo esc_html( $theme['label'] ); ?></span>
									<span class="wpmovielibrary-card-style-description"><?php echo esc_html( $theme['description'] ); ?></span>
								</label>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-display-home"><?php esc_html_e( 'Home page', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'Show movies with the latest posts on the home page.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<input type="hidden" name="wpmovielibrary_settings[display][home]" value="0">
							<input type="checkbox" id="wpmoly-display-home" name="wpmovielibrary_settings[display][home]" value="1"<?php checked( $display_home ); ?>>
						</div>
					</div>
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-display-search"><?php esc_html_e( 'Search', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'Include movies in the site search results.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<input type="hidden" name="wpmovielibrary_settings[display][search]" value="0">
							<input type="checkbox" id="wpmoly-display-search" name="wpmovielibrary_settings[display][search]" value="1"<?php checked( $display_search ); ?>>
						</div>
					</div>
					<?php if ( $legacy_site ) : ?>
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-display-legacy-api"><?php esc_html_e( 'Version 2.1 functions', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'Keep the functions, classes and filters of version 2.1 (wpmoly_get_movie_meta(), WPMOLY_Movies…) for themes and child themes written for it. Turn it off once your theme no longer uses them.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<input type="hidden" name="wpmovielibrary_settings[display][legacy_api]" value="0">
							<input type="checkbox" id="wpmoly-display-legacy-api" name="wpmovielibrary_settings[display][legacy_api]" value="1"<?php checked( $legacy_api ); ?>>
						</div>
					</div>
					<?php endif; ?>
				</div>
			</div>
			<div class="wpmovielibrary-settings-section">
				<div class="wpmovielibrary-settings-section-header">
					<?php esc_html_e( 'Uninstall', 'wpmovielibrary' ); ?>
				</div>
				<div class="wpmovielibrary-settings-section-fields">
					<div class="wpmovielibrary-settings-field">
						<div class="wpmovielibrary-settings-field-label">
							<label for="wpmoly-uninstall-delete-data"><?php esc_html_e( 'Delete the library', 'wpmovielibrary' ); ?></label>
							<p class="description"><?php esc_html_e( 'When the plugin is deleted, delete every movie with its downloaded images, the collections, genres, actors, directors and details, and the settings, including everything version 2.1 stored: the library cannot be restored afterwards, by any version. Otherwise only the settings and caches of this version are removed and the library stays.', 'wpmovielibrary' ); ?></p>
						</div>
						<div class="wpmovielibrary-settings-field-input">
							<input type="hidden" name="wpmovielibrary_settings[uninstall][delete_data]" value="0">
							<input type="checkbox" id="wpmoly-uninstall-delete-data" name="wpmovielibrary_settings[uninstall][delete_data]" value="1"<?php checked( $delete_data ); ?>>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="wpmovielibrary-panel-footer">
			<div class="wpmovielibrary-settings-notices">
				<?php if ( $saved ) : ?>
					<div class="notice notice-success"><?php esc_html_e( 'Settings saved.', 'wpmovielibrary' ); ?></div>
				<?php endif; ?>
			</div>
			<div class="wpmovielibrary-settings-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'wpmovielibrary' ); ?></button>
			</div>
		</div>
	</form>
</div>

