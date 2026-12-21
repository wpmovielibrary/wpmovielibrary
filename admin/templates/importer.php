<?php
/**
 * Importer page.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 *
 * @package WPMovieLibrary
 *
 * @var array $state Initial state of the Alpine component, see Admin\Importer.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpmovielibrary-importer" x-data="wpmovielibraryImporter( <?php echo esc_attr( wp_json_encode( $state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?> )">
	<noscript>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'The importer requires JavaScript. Please enable JavaScript in your browser settings.', 'wpmovielibrary' ); ?></p></div>
	</noscript>

	<div class="wpmovielibrary-panels">

		<?php /* Titles to import */ ?>
		<div class="wpmovielibrary-panel wpmovielibrary-import-editor">
			<div class="wpmovielibrary-panel-header"><?php esc_html_e( 'Import New Movies', 'wpmovielibrary' ); ?></div>
			<div class="wpmovielibrary-panel-content">
				<p class="wpmovielibrary-import-intro"><?php esc_html_e( 'Write or paste a list of titles: the importer creates a draft for each and looks for it on TMDb. Check the matches below, then add the movies to the queue to download their details and images.', 'wpmovielibrary' ); ?></p>
				<label class="screen-reader-text" for="wpmovielibrary-import-titles"><?php esc_html_e( 'Titles to import', 'wpmovielibrary' ); ?></label>
				<textarea id="wpmovielibrary-import-titles" rows="5" x-model="input" x-on:keydown.ctrl.enter="createDrafts()" x-on:keydown.meta.enter="createDrafts()" placeholder="<?php esc_attr_e( "Alien (1979)\nHeat\ntt0137523", 'wpmovielibrary' ); ?>"></textarea>
				<p class="description"><?php esc_html_e( 'One title per line (a single line is split at commas). Add the year in parentheses to narrow the search; IMDb ids (tt…) and TMDb ids (tmdb:…) are found directly.', 'wpmovielibrary' ); ?></p>
			</div>
			<div class="wpmovielibrary-panel-footer">
				<span class="counter" x-text="titlesCount()"></span>
				<div class="submit-action">
					<button type="button" class="button button-primary" x-on:click="createDrafts()" x-bind:disabled="! titles().length || creating" x-bind:class="{ 'is-loading': creating }"><?php esc_html_e( 'Create drafts', 'wpmovielibrary' ); ?></button>
				</div>
			</div>
		</div>

		<?php /* Import drafts */ ?>
		<div class="wpmovielibrary-panel wpmovielibrary-import-manager">
			<div class="wpmovielibrary-panel-header">
				<?php esc_html_e( 'Import Drafts', 'wpmovielibrary' ); ?>
				<div class="actions">
					<label class="screen-reader-text" for="wpmovielibrary-import-search"><?php esc_html_e( 'Search drafts', 'wpmovielibrary' ); ?></label>
					<input type="search" id="wpmovielibrary-import-search" placeholder="<?php esc_attr_e( 'Search drafts', 'wpmovielibrary' ); ?>" x-model="drafts.search" x-on:input.debounce.400ms="loadDrafts( 1 )">
				</div>
			</div>
			<div class="wpmovielibrary-import-toolbar" x-show="drafts.total || drafts.search" x-cloak>
				<label><input type="checkbox" x-bind:checked="allSelected()" x-on:change="selectAll( $event.target.checked )"> <?php esc_html_e( 'Select all', 'wpmovielibrary' ); ?></label>
				<span class="wpmovielibrary-import-selected" x-text="selectedCount()"></span>
				<div class="wpmovielibrary-import-bulk">
					<button type="button" class="button" x-on:click="autoMatch( targets( true ) )" x-bind:disabled="matching || ! targets( true ).length"><?php esc_html_e( 'Find matches', 'wpmovielibrary' ); ?></button>
					<button type="button" class="button" x-on:click="openMatcher( targets( true ) )" x-bind:disabled="! targets( true ).length"><?php esc_html_e( 'Match by hand', 'wpmovielibrary' ); ?></button>
					<button type="button" class="button button-primary" x-on:click="enqueue( targets().filter( ( item ) => item.tmdb_id ) )" x-bind:disabled="! targets().filter( ( item ) => item.tmdb_id ).length"><?php esc_html_e( 'Add to queue', 'wpmovielibrary' ); ?></button>
					<button type="button" class="button-link is-destructive" x-on:click="remove( targets() )" x-bind:disabled="! targets().length"><?php esc_html_e( 'Delete', 'wpmovielibrary' ); ?></button>
				</div>
				<select x-model.number="drafts.perPage" x-on:change="savePerPage(); loadDrafts( 1 )" aria-label="<?php esc_attr_e( 'Drafts per page', 'wpmovielibrary' ); ?>">
					<option value="10">10</option>
					<option value="20">20</option>
					<option value="50">50</option>
					<option value="100">100</option>
				</select>
			</div>
			<div class="wpmovielibrary-panel-content">
				<p class="wpmovielibrary-import-empty" x-show="! drafts.items.length && ! drafts.loading" x-cloak x-text="drafts.search ? i18n.noSearchResults : i18n.noDrafts"></p>
				<ul class="wpmovielibrary-import-items" x-bind:class="{ 'is-loading': drafts.loading }">
					<template x-for="item in drafts.items" x-bind:key="item.id">
						<li class="wpmovielibrary-import-item" x-bind:class="{ 'is-matched': item.tmdb_id, 'is-selected': selected.includes( item.id ), 'is-busy': busy.includes( item.id ) }">
							<input type="checkbox" x-bind:value="item.id" x-model.number="selected" x-bind:aria-label="item.title">
							<div class="wpmovielibrary-import-poster">
								<img x-show="item.poster" x-bind:src="item.poster" alt="" loading="lazy">
							</div>
							<div class="wpmovielibrary-import-movie">
								<strong x-text="item.title"></strong>
								<span class="wpmovielibrary-import-meta" x-show="item.tmdb_id" x-text="details( item )"></span>
								<span class="wpmovielibrary-import-duplicate" x-show="item.duplicate" x-cloak><?php esc_html_e( 'Already in your library:', 'wpmovielibrary' ); ?> <a x-bind:href="item.duplicate && item.duplicate.edit_link" x-text="item.duplicate && item.duplicate.title"></a></span>
								<span class="wpmovielibrary-import-status" x-show="! item.tmdb_id">
									<span x-text="hint( item ).note || i18n.notMatched"></span>
									<template x-if="hint( item ).guess">
										<span class="wpmovielibrary-import-guess">
											· <span x-text="guessLabel( item )"></span>
											<button type="button" class="button-link" x-on:click="match( item, hint( item ).guess )"><?php esc_html_e( 'Yes', 'wpmovielibrary' ); ?></button>
										</span>
									</template>
								</span>
							</div>
							<div class="wpmovielibrary-import-row-actions">
								<button type="button" class="button button-small" x-on:click="openMatcher( [ item ] )" x-text="item.tmdb_id ? i18n.change : i18n.match"></button>
								<button type="button" class="button button-small button-primary" x-show="item.tmdb_id" x-on:click="enqueue( [ item ] )"><?php esc_html_e( 'Add to queue', 'wpmovielibrary' ); ?></button>
								<a class="button button-small" x-show="item.tmdb_id" x-bind:href="item.edit_link"><?php esc_html_e( 'Edit', 'wpmovielibrary' ); ?></a>
								<button type="button" class="button-link is-destructive" x-on:click="remove( [ item ] )"><?php esc_html_e( 'Delete', 'wpmovielibrary' ); ?></button>
							</div>
						</li>
					</template>
				</ul>
			</div>
			<div class="wpmovielibrary-panel-footer" x-show="drafts.pages > 1" x-cloak>
				<span class="counter" x-text="sprintf( i18n.page, drafts.page, drafts.pages )"></span>
				<div class="submit-action">
					<button type="button" class="button button-small" x-on:click="loadDrafts( drafts.page - 1 )" x-bind:disabled="drafts.page <= 1" aria-label="<?php esc_attr_e( 'Previous page', 'wpmovielibrary' ); ?>"><span aria-hidden="true">&lsaquo;</span></button>
					<button type="button" class="button button-small" x-on:click="loadDrafts( drafts.page + 1 )" x-bind:disabled="drafts.page >= drafts.pages" aria-label="<?php esc_attr_e( 'Next page', 'wpmovielibrary' ); ?>"><span aria-hidden="true">&rsaquo;</span></button>
				</div>
			</div>
		</div>
	</div>

	<div class="wpmovielibrary-sidebar is-wide">

		<?php /* Counters */ ?>
		<div class="wpmovielibrary-widget importer-widget">
			<div class="wpmovielibrary-widget-header"><?php esc_html_e( 'Movie Importer', 'wpmovielibrary' ); ?></div>
			<div class="wpmovielibrary-widget-content">
				<ul class="wpmovielibrary-import-counts">
					<li><strong x-text="number( counts.imported )"><?php echo esc_html( number_format_i18n( $state['counts']['imported'] ) ); ?></strong> <?php esc_html_e( 'movies in your library', 'wpmovielibrary' ); ?></li>
					<li><strong x-text="number( counts.drafts )"><?php echo esc_html( number_format_i18n( $state['counts']['drafts'] ) ); ?></strong> <?php esc_html_e( 'import drafts', 'wpmovielibrary' ); ?></li>
					<li><strong x-text="number( counts.queued )"><?php echo esc_html( number_format_i18n( $state['counts']['queued'] ) ); ?></strong> <?php esc_html_e( 'movies in the queue', 'wpmovielibrary' ); ?></li>
				</ul>
			</div>
		</div>

		<?php /* Queue */ ?>
		<div class="wpmovielibrary-widget queue-manager-widget" x-bind:class="{ 'is-running': running }">
			<div class="wpmovielibrary-widget-header"><?php esc_html_e( 'Import Queue', 'wpmovielibrary' ); ?></div>
			<div class="wpmovielibrary-widget-content">
				<p class="wpmovielibrary-import-empty" x-show="! queue.items.length" x-cloak><?php esc_html_e( 'The queue is empty. Add matched drafts to the queue to import them.', 'wpmovielibrary' ); ?></p>
				<ol class="wpmovielibrary-queue-items">
					<template x-for="item in queue.items" x-bind:key="item.id">
						<li class="wpmovielibrary-queue-item" x-bind:class="{ 'is-current': current && current.id === item.id, 'is-failed': failed.includes( item.id ) }">
							<div class="wpmovielibrary-queue-movie">
								<strong x-text="item.title"></strong>
								<span x-text="current && current.id === item.id ? stepLabel() : ( failed.includes( item.id ) ? i18n.failed : details( item ) )"></span>
								<progress max="4" x-show="current && current.id === item.id" x-bind:value="current ? current.step : 0"></progress>
							</div>
							<button type="button" class="wpmovielibrary-queue-remove" x-on:click="dequeue( item )" x-bind:disabled="current && current.id === item.id" x-bind:aria-label="sprintf( i18n.removeFromQueue, item.title )">&times;</button>
						</li>
					</template>
				</ol>
				<p class="wpmovielibrary-queue-more" x-show="counts.queued > queue.items.length" x-cloak x-text="sprintf( i18n.more, number( counts.queued - queue.items.length ) )"></p>
			</div>
			<div class="wpmovielibrary-widget-footer">
				<span class="counter" x-text="waiting ? sprintf( i18n.waiting, waiting ) : ''"></span>
				<div class="submit-action">
					<button type="button" class="button button-primary is-brand" x-show="! running" x-on:click="start()" x-bind:disabled="! counts.queued"><?php esc_html_e( 'Start import', 'wpmovielibrary' ); ?></button>
					<button type="button" class="button" x-show="running" x-cloak x-on:click="pause()" x-bind:disabled="pausing" x-text="pausing ? i18n.pausing : i18n.pause"></button>
				</div>
			</div>
		</div>

		<?php /* Log */ ?>
		<div class="wpmovielibrary-widget log-widget" x-show="log.length" x-cloak>
			<div class="wpmovielibrary-widget-header">
				<?php esc_html_e( 'Import Log', 'wpmovielibrary' ); ?>
				<div class="actions"><button type="button" class="button-link" x-on:click="log = []"><?php esc_html_e( 'Clear', 'wpmovielibrary' ); ?></button></div>
			</div>
			<div class="wpmovielibrary-widget-content">
				<ol class="wpmovielibrary-import-log">
					<template x-for="entry in log" x-bind:key="entry.id">
						<li x-bind:class="'is-' + entry.level"><time x-text="entry.time"></time> <span x-text="entry.message"></span></li>
					</template>
				</ol>
			</div>
		</div>
	</div>

	<?php /* Matching dialog */ ?>
	<dialog class="wpmovielibrary-matcher" x-ref="matcher" x-on:close="closeMatcher()" aria-labelledby="wpmovielibrary-matcher-title">
		<template x-if="matcher.item">
			<div class="wpmovielibrary-matcher-inner">
				<div class="wpmovielibrary-matcher-header">
					<h2 id="wpmovielibrary-matcher-title" x-text="sprintf( i18n.matching, matcher.item.title )"></h2>
					<span class="wpmovielibrary-matcher-progress" x-show="matcher.items.length > 1" x-text="sprintf( i18n.page, matcher.index + 1, matcher.items.length )"></span>
					<button type="button" class="wpmovielibrary-matcher-close" x-on:click="$refs.matcher.close()" aria-label="<?php esc_attr_e( 'Close', 'wpmovielibrary' ); ?>">&times;</button>
				</div>
				<form class="wpmovielibrary-matcher-search" x-on:submit.prevent="search()">
					<label class="screen-reader-text" for="wpmovielibrary-matcher-query"><?php esc_html_e( 'Search TMDb', 'wpmovielibrary' ); ?></label>
					<input type="search" id="wpmovielibrary-matcher-query" x-model="matcher.query" x-ref="query">
					<label class="screen-reader-text" for="wpmovielibrary-matcher-year"><?php esc_html_e( 'Year', 'wpmovielibrary' ); ?></label>
					<input type="number" id="wpmovielibrary-matcher-year" min="1870" max="2100" placeholder="<?php esc_attr_e( 'Year', 'wpmovielibrary' ); ?>" x-model="matcher.year">
					<button type="submit" class="button"><?php esc_html_e( 'Search', 'wpmovielibrary' ); ?></button>
				</form>
				<div class="wpmovielibrary-matcher-results" x-bind:class="{ 'is-loading': matcher.loading }">
					<p class="wpmovielibrary-import-empty" x-show="! matcher.loading && ! matcher.results.length" x-text="matcher.error || i18n.noResults"></p>
					<template x-for="result in matcher.results" x-bind:key="result.tmdb_id">
						<button type="button" class="wpmovielibrary-matcher-result" x-on:click="pick( result )" x-bind:disabled="matcher.saving" x-bind:class="{ 'is-current': result.tmdb_id === matcher.item.tmdb_id }">
							<span class="wpmovielibrary-matcher-poster"><img x-show="result.poster_path" x-bind:src="state.imageBase + 'w154' + result.poster_path" alt="" loading="lazy"></span>
							<strong x-text="result.title"></strong>
							<span x-text="[ result.year, result.original_title !== result.title ? result.original_title : '' ].filter( Boolean ).join( ' · ' )"></span>
						</button>
					</template>
				</div>
				<div class="wpmovielibrary-matcher-footer">
					<span class="description"><?php esc_html_e( 'Pick the right movie: its details are imported into the draft. You can also search by IMDb id (tt…) or TMDb id (tmdb:…).', 'wpmovielibrary' ); ?></span>
					<button type="button" class="button" x-show="matcher.items.length > 1" x-on:click="next()"><?php esc_html_e( 'Skip', 'wpmovielibrary' ); ?></button>
				</div>
			</div>
		</template>
	</dialog>
</div>

