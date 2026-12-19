<?php
/**
 * Dashboard panel: completing migrated movies with TMDb.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var array|null $enrichment Enrichment::summary().
 * @var array|null $migration  Migration::summary().
 */

defined( 'ABSPATH' ) || exit;

// Template variables, local to Template::load().
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$enrichment ??= null;
$migration ??= null;

$migrating       = $migration && ! $migration['finished'];
$show_enrichment = $enrichment && ! $migrating && ( $enrichment['pending'] || $enrichment['failed'] );
$enrichment_i18n = [
	/* translators: 1: movies enriched, 2: movies to enrich */
	'progress' => __( '%1$s of %2$s movies enriched', 'wpmovielibrary' ),
	/* translators: %s: movie title */
	'current'  => __( 'Now: %s', 'wpmovielibrary' ),
	/* translators: %d: seconds */
	'waiting'  => __( 'TMDb asked to slow down, resuming in %d s', 'wpmovielibrary' ),
	/* translators: 1: movie title, 2: list of fields */
	'kept'     => __( '%1$s: kept your %2$s', 'wpmovielibrary' ),
	'done'     => __( 'Done.', 'wpmovielibrary' ),
	'paused'   => __( 'Paused.', 'wpmovielibrary' ),
	'all'      => __( 'Enrich all movies', 'wpmovielibrary' ),
	'selected' => __( 'Enrich the selected movies', 'wpmovielibrary' ),
];
?>
<?php if ( $show_enrichment ) : ?>
<div id="wpmovielibrary-enrichment" class="wpmovielibrary-panel wpmovielibrary-migration wpmovielibrary-enrichment col-span-12" x-data="wpmovielibraryEnrichment( <?php echo esc_attr( wp_json_encode( [ 'summary' => $enrichment, 'i18n' => $enrichment_i18n ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?> )" x-bind:class="{ 'is-running': running }">
	<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Complete your movies with TMDb', 'wpmovielibrary' ); ?></div>
	<div class="wpmovielibrary-panel-content">
		<p>
			<span x-text="message"><?php echo esc_html( $enrichment['message'] ); ?></span>
			<?php esc_html_e( 'Enrichment fetches it one movie at a time. What your movies already have is kept: only empty fields are filled, and missing posters and backdrops downloaded.', 'wpmovielibrary' ); ?>
		</p>

		<div class="wpmovielibrary-enrichment-actions" x-show="! running && pending">
			<button type="button" class="button button-primary is-brand" x-on:click="start()" x-text="choosing ? i18n.selected : i18n.all" x-bind:disabled="choosing && ! selected.length"><?php esc_html_e( 'Enrich all movies', 'wpmovielibrary' ); ?></button>
			<button type="button" class="button" x-show="! choosing" x-cloak x-on:click="choose()"><?php esc_html_e( 'Choose movies…', 'wpmovielibrary' ); ?></button>
		</div>

		<div class="wpmovielibrary-enrichment-choice" x-show="choosing && ! running" x-cloak>
			<label class="wpmovielibrary-enrichment-all"><input type="checkbox" x-bind:checked="selected.length === movies.length" x-on:change="selected = $event.target.checked ? movies.map( ( movie ) => movie.id ) : []"> <?php esc_html_e( 'Select all', 'wpmovielibrary' ); ?></label>
			<ul>
				<template x-for="movie in movies" x-bind:key="movie.id">
					<li><label><input type="checkbox" x-bind:value="movie.id" x-model.number="selected"> <strong x-text="movie.title"></strong> <span x-text="[ movie.year, movie.directors.join( ', ' ) ].filter( Boolean ).join( ' · ' )"></span></label></li>
				</template>
			</ul>
		</div>

		<div class="wpmovielibrary-migration-progress" x-show="running || done || status" x-cloak>
			<progress x-bind:max="Math.max( 1, total )" x-bind:value="done"></progress>
			<p>
				<span class="wpmovielibrary-migration-count" x-text="progress()"></span>
				<span class="wpmovielibrary-migration-note" x-text="status"></span>
			</p>
			<button type="button" class="button" x-show="running" x-on:click="pausing = true" x-bind:disabled="pausing"><?php esc_html_e( 'Pause', 'wpmovielibrary' ); ?></button>
		</div>

		<ul class="wpmovielibrary-enrichment-kept" x-show="kept.length" x-cloak>
			<template x-for="line in kept" x-bind:key="line">
				<li x-text="line"></li>
			</template>
		</ul>

		<div class="wpmovielibrary-migration-failed" x-show="failed.length" x-cloak>
			<p><?php esc_html_e( 'These movies could not be enriched:', 'wpmovielibrary' ); ?></p>
			<ul>
				<template x-for="movie in failed" x-bind:key="movie.id">
					<li><a x-bind:href="movie.link" x-text="movie.title"></a> — <span x-text="movie.message"></span></li>
				</template>
			</ul>
			<button type="button" class="button" x-on:click="retry()" x-bind:disabled="running"><?php esc_html_e( 'Try again', 'wpmovielibrary' ); ?></button>
		</div>
	</div>
</div>
<?php endif; ?>

