<?php
/**
 * Movie list: search, filters, sortable columns, bulk actions.
 *
 * Rendered by WPMovieLibrary\Support\Template: the variables below are its data.
 * Everything inside is driven by the Alpine component
 * `wpmovielibraryMovies` (`admin/assets/js/movies.js`).
 *
 * @package WPMovieLibrary
 *
 * @var array $state Initial state of the Alpine component, see Admin\Movies.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpmovielibrary-movies" x-data="wpmovielibraryMovies( <?php echo esc_attr( wp_json_encode( $state, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?> )" x-on:hashchange.window="readHash(); load()" x-on:keydown.window="shortcut( $event )">
	<div class="wpmovielibrary-panels">
		<div class="wpmovielibrary-panel wpmovielibrary-movies-panel">

			<div class="wpmovielibrary-panel-header">
				<?php esc_html_e( 'Movies', 'wpmovielibrary' ); ?>
				<span class="wpmovielibrary-movies-total" x-text="number( total )" x-cloak></span>
				<div class="actions">
					<a class="wpmovielibrary-movies-classic" href="<?php echo esc_url( admin_url( 'edit.php?post_type=movie&mode=classic' ) ); ?>"><?php esc_html_e( 'Classic list', 'wpmovielibrary' ); ?></a>
					<a class="button button-primary button-compact" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=movie' ) ); ?>"><?php esc_html_e( 'Add New Movie', 'wpmovielibrary' ); ?></a>
				</div>
			</div>

			<?php /* Search, filters, columns */ ?>
			<div class="wpmovielibrary-movies-toolbar">
				<div class="wpmovielibrary-movies-search">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<label class="screen-reader-text" for="wpmovielibrary-movies-search"><?php esc_html_e( 'Search movies', 'wpmovielibrary' ); ?></label>
					<input type="search" id="wpmovielibrary-movies-search" x-ref="search" placeholder="<?php esc_attr_e( 'Search titles and original titles', 'wpmovielibrary' ); ?>" x-model="query.search" x-on:input.debounce.350ms="search()">
					<kbd aria-hidden="true">/</kbd>
				</div>
				<button type="button" class="button wpmovielibrary-movies-toggle" x-on:click="panel = 'filters' === panel ? '' : 'filters'" x-bind:class="{ 'is-pressed': 'filters' === panel }" x-bind:aria-expanded="'filters' === panel">
					<span class="dashicons dashicons-filter" aria-hidden="true"></span>
					<?php esc_html_e( 'Filters', 'wpmovielibrary' ); ?>
					<span class="wpmovielibrary-movies-badge" x-show="chips().length" x-text="chips().length" x-cloak></span>
				</button>
				<button type="button" class="button wpmovielibrary-movies-toggle" x-on:click="panel = 'columns' === panel ? '' : 'columns'" x-bind:class="{ 'is-pressed': 'columns' === panel }" x-bind:aria-expanded="'columns' === panel">
					<span class="dashicons dashicons-columns" aria-hidden="true"></span>
					<?php esc_html_e( 'Columns', 'wpmovielibrary' ); ?>
				</button>
			</div>

			<?php /* Statuses */ ?>
			<div class="wpmovielibrary-movies-statuses" role="tablist" x-show="counts.all" x-cloak>
				<button type="button" role="tab" x-bind:aria-selected="! query.post_status" x-on:click="setStatus( '' )">
					<span x-text="i18n.all"></span> <span class="count" x-text="number( counts.all )"></span>
				</button>
				<template x-for="( label, status ) in statuses" x-bind:key="status">
					<button type="button" role="tab" x-show="counts[ status ] || query.post_status === status" x-bind:aria-selected="query.post_status === status" x-on:click="setStatus( status )">
						<span x-text="label"></span> <span class="count" x-text="number( counts[ status ] )"></span>
					</button>
				</template>
				<a class="wpmovielibrary-movies-trash" x-bind:href="links.trash"><?php esc_html_e( 'Trash', 'wpmovielibrary' ); ?></a>
			</div>

			<?php /* Filters */ ?>
			<div class="wpmovielibrary-movies-filters" x-show="'filters' === panel" x-cloak>
				<template x-for="( taxonomy, key ) in taxonomies" x-bind:key="key">
					<fieldset class="wpmovielibrary-movies-filter" x-show="taxonomy.count">
						<legend x-text="taxonomy.label"></legend>
						<template x-if="taxonomy.options">
							<div class="wpmovielibrary-movies-options" x-bind:class="{ 'is-long': taxonomy.options.length > 12 }">
								<template x-for="term in taxonomy.options" x-bind:key="term.id">
									<button type="button" class="wpmovielibrary-movies-option" x-bind:aria-pressed="hasTerm( key, term.id )" x-on:click="toggleTerm( key, term )" x-text="term.name"></button>
								</template>
							</div>
						</template>
						<template x-if="! taxonomy.options">
							<div class="wpmovielibrary-movies-lookup" x-data="{ search: '', results: [], open: false }" x-on:click.outside="open = false">
								<input type="search" x-model="search" x-on:input.debounce.300ms="lookup( key, search ).then( ( found ) => { if ( found ) { results = found; open = true; } } )" x-on:focus="open = !! results.length" x-on:keydown.escape="open = false" x-bind:placeholder="taxonomy.singular" x-bind:aria-label="taxonomy.label">
								<ul x-show="open && search" x-cloak>
									<template x-for="term in results" x-bind:key="term.id">
										<li><button type="button" x-on:click="addTerm( key, term ); search = ''; open = false" x-text="term.name"></button></li>
									</template>
									<li class="is-empty" x-show="! results.length" x-text="i18n.noTerms"></li>
								</ul>
							</div>
						</template>
					</fieldset>
				</template>

				<fieldset class="wpmovielibrary-movies-filter">
					<legend><?php esc_html_e( 'Year', 'wpmovielibrary' ); ?></legend>
					<div class="wpmovielibrary-movies-range">
						<input type="number" step="1" x-model.number="query.year[0]" x-on:change="go()" x-bind:placeholder="bounds.year[0]" aria-label="<?php esc_attr_e( 'From year', 'wpmovielibrary' ); ?>">
						<span aria-hidden="true">–</span>
						<input type="number" step="1" x-model.number="query.year[1]" x-on:change="go()" x-bind:placeholder="bounds.year[1]" aria-label="<?php esc_attr_e( 'To year', 'wpmovielibrary' ); ?>">
					</div>
				</fieldset>

				<fieldset class="wpmovielibrary-movies-filter">
					<legend><?php esc_html_e( 'Runtime, in minutes', 'wpmovielibrary' ); ?></legend>
					<div class="wpmovielibrary-movies-range">
						<input type="number" step="1" min="0" x-model.number="query.runtime[0]" x-on:change="go()" x-bind:placeholder="bounds.runtime[0]" aria-label="<?php esc_attr_e( 'Shortest runtime', 'wpmovielibrary' ); ?>">
						<span aria-hidden="true">–</span>
						<input type="number" step="1" min="0" x-model.number="query.runtime[1]" x-on:change="go()" x-bind:placeholder="bounds.runtime[1]" aria-label="<?php esc_attr_e( 'Longest runtime', 'wpmovielibrary' ); ?>">
					</div>
				</fieldset>

				<fieldset class="wpmovielibrary-movies-filter">
					<legend><?php esc_html_e( 'Rating', 'wpmovielibrary' ); ?></legend>
					<div class="wpmovielibrary-movies-range">
						<select x-model="query.rating[0]" x-on:change="query.unrated = false; go()" x-bind:disabled="query.unrated" aria-label="<?php esc_attr_e( 'Lowest rating', 'wpmovielibrary' ); ?>">
							<option value="">0</option>
							<template x-for="value in ratings" x-bind:key="value"><option x-bind:value="value" x-text="value" x-bind:selected="String( query.rating[0] ) === String( value )"></option></template>
						</select>
						<span aria-hidden="true">–</span>
						<select x-model="query.rating[1]" x-on:change="query.unrated = false; go()" x-bind:disabled="query.unrated" aria-label="<?php esc_attr_e( 'Highest rating', 'wpmovielibrary' ); ?>">
							<option value="">5</option>
							<template x-for="value in ratings" x-bind:key="value"><option x-bind:value="value" x-text="value" x-bind:selected="String( query.rating[1] ) === String( value )"></option></template>
						</select>
					</div>
					<label class="wpmovielibrary-movies-check"><input type="checkbox" x-model="query.unrated" x-on:change="go()"> <?php esc_html_e( 'Not rated', 'wpmovielibrary' ); ?></label>
				</fieldset>

				<fieldset class="wpmovielibrary-movies-filter">
					<legend><?php esc_html_e( 'TMDb', 'wpmovielibrary' ); ?></legend>
					<div class="wpmovielibrary-movies-options">
						<template x-for="( label, state ) in i18n.tmdbStates" x-bind:key="state">
							<button type="button" class="wpmovielibrary-movies-option" x-bind:aria-pressed="query.tmdb === state" x-on:click="query.tmdb = query.tmdb === state ? '' : state; go()" x-text="label"></button>
						</template>
					</div>
				</fieldset>
			</div>

			<?php /* Columns */ ?>
			<div class="wpmovielibrary-movies-columns" x-show="'columns' === panel" x-cloak>
				<template x-for="column in columns" x-bind:key="column.key">
					<label class="wpmovielibrary-movies-check"><input type="checkbox" x-bind:checked="visible.includes( column.key )" x-on:change="toggleColumn( column.key )"> <span x-text="column.label"></span></label>
				</template>
			</div>

			<?php /* Active filters */ ?>
			<div class="wpmovielibrary-movies-chips" x-show="chips().length" x-cloak>
				<template x-for="chip in chips()" x-bind:key="chip.id">
					<button type="button" class="wpmovielibrary-movies-chip" x-on:click="chip.remove()" x-bind:title="chip.label">
						<span x-text="chip.label"></span>
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Remove this filter', 'wpmovielibrary' ); ?></span>
					</button>
				</template>
				<button type="button" class="button-link" x-on:click="clear()"><?php esc_html_e( 'Clear all', 'wpmovielibrary' ); ?></button>
			</div>

			<?php /* Bulk actions */ ?>
			<div class="wpmovielibrary-movies-bulk" x-show="selected.length || notice.message" x-cloak>
				<template x-if="selected.length">
					<div class="wpmovielibrary-movies-bulk-actions">
						<span class="wpmovielibrary-movies-selected" x-text="selectedCount( selected.length )"></span>
						<template x-if="! busy">
							<div class="wpmovielibrary-movies-bulk-buttons">
								<button type="button" class="button" x-show="canPublish" x-on:click="bulk( 'publish' )"><?php esc_html_e( 'Publish', 'wpmovielibrary' ); ?></button>
								<button type="button" class="button" x-show="canEnrich" x-on:click="bulk( 'enrich' )"><?php esc_html_e( 'Complete with TMDb', 'wpmovielibrary' ); ?></button>
								<button type="button" class="button-link is-destructive" x-on:click="bulk( 'trash' )"><?php esc_html_e( 'Move to Trash', 'wpmovielibrary' ); ?></button>
								<button type="button" class="button-link" x-on:click="selected = []"><?php esc_html_e( 'Cancel', 'wpmovielibrary' ); ?></button>
							</div>
						</template>
						<span class="wpmovielibrary-movies-progress" x-show="busy" x-text="progress"></span>
					</div>
				</template>
				<p class="wpmovielibrary-movies-notice" x-show="! selected.length && notice.message" x-bind:class="'is-' + notice.level">
					<span x-text="notice.message"></span>
					<a x-show="notice.trash" x-bind:href="links.trash" x-text="i18n.viewTrash"></a>
				</p>
			</div>

			<?php /* List */ ?>
			<div class="wpmovielibrary-movies-table" x-bind:class="{ 'is-loading': loading }">
				<table>
					<thead>
						<tr>
							<th class="column-select"><input type="checkbox" x-bind:checked="items.length && selected.length === items.length" x-on:change="selected = $event.target.checked ? items.map( ( item ) => item.id ) : []" aria-label="<?php esc_attr_e( 'Select all', 'wpmovielibrary' ); ?>"></th>
							<th class="column-title" x-bind:aria-sort="ariaSort( 'title' )">
								<button type="button" x-on:click="sort( 'title' )"><?php esc_html_e( 'Title', 'wpmovielibrary' ); ?> <span class="wpmovielibrary-movies-sort" aria-hidden="true"></span></button>
							</th>
							<template x-for="column in shownColumns()" x-bind:key="column.key">
								<th x-bind:class="'column-' + column.key" x-bind:aria-sort="column.sort ? ariaSort( column.sort ) : null">
									<template x-if="column.sort">
										<button type="button" x-on:click="sort( column.sort )"><span x-text="column.label"></span> <span class="wpmovielibrary-movies-sort" aria-hidden="true"></span></button>
									</template>
									<template x-if="! column.sort"><span x-text="column.label"></span></template>
								</th>
							</template>
						</tr>
					</thead>
					<tbody>
						<template x-for="item in items" x-bind:key="item.id">
							<tr x-bind:class="{ 'is-selected': selected.includes( item.id ) }">
								<td class="column-select"><input type="checkbox" x-bind:value="item.id" x-model.number="selected" x-bind:aria-label="item.title"></td>
								<td class="column-title">
									<div class="wpmovielibrary-movies-movie">
										<span class="wpmovielibrary-movies-poster"><img x-show="item.poster" x-bind:src="item.poster" alt="" loading="lazy"></span>
										<span class="wpmovielibrary-movies-name">
											<a x-bind:href="item.edit_link || item.link || null"><strong x-text="item.title"></strong></a>
											<span class="wpmovielibrary-movies-state" x-show="'publish' !== item.status" x-text="item.status_label"></span>
											<span class="wpmovielibrary-movies-original" x-show="item.original_title && item.original_title !== item.title" x-text="item.original_title"></span>
											<span class="wpmovielibrary-movies-row-actions">
												<a x-show="item.edit_link" x-bind:href="item.edit_link"><?php esc_html_e( 'Edit', 'wpmovielibrary' ); ?></a>
												<a x-show="item.link" x-bind:href="item.link"><?php esc_html_e( 'View', 'wpmovielibrary' ); ?></a>
											</span>
										</span>
									</div>
								</td>
								<template x-for="column in shownColumns()" x-bind:key="column.key">
									<td x-bind:class="'column-' + column.key">
										<template x-if="'terms' === column.type">
											<span class="wpmovielibrary-movies-terms">
												<template x-for="term in item.terms[ column.key ].slice( 0, 3 )" x-bind:key="term.id">
													<button type="button" class="wpmovielibrary-movies-term" x-bind:class="{ 'is-active': hasTerm( column.key, term.id ) }" x-on:click="addTerm( column.key, term )" x-text="term.name"></button>
												</template>
												<span class="wpmovielibrary-movies-more" x-show="item.terms[ column.key ].length > 3" x-text="sprintf( i18n.more, item.terms[ column.key ].length - 3 )" x-bind:title="item.terms[ column.key ].slice( 3 ).map( ( term ) => term.name ).join( ', ' )"></span>
											</span>
										</template>
										<template x-if="'year' === column.type">
											<button type="button" class="wpmovielibrary-movies-term is-plain" x-show="item.year" x-on:click="query.year = [ item.year, item.year ]; go()" x-text="item.year"></button>
										</template>
										<template x-if="'runtime' === column.type">
											<span x-text="runtime( item.runtime )"></span>
										</template>
										<template x-if="'rating' === column.type">
											<span class="wpmovielibrary-movies-rating" x-bind:class="{ 'is-unrated': ! item.rating }" x-bind:title="item.rating ? sprintf( i18n.rated, item.rating ) : i18n.notRated">
												<span class="wpmovielibrary-movies-stars" x-bind:style="'--wpmovielibrary-rating: ' + ( item.rating || 0 )" aria-hidden="true">★★★★★</span>
												<span class="screen-reader-text" x-text="item.rating ? sprintf( i18n.rated, item.rating ) : i18n.notRated"></span>
											</span>
										</template>
										<template x-if="'tmdb' === column.type">
											<button type="button" class="wpmovielibrary-movies-tmdb" x-bind:class="'is-' + item.tmdb" x-on:click="query.tmdb = item.tmdb; go()" x-text="i18n.tmdbStates[ item.tmdb ]"></button>
										</template>
										<template x-if="'date' === column.type">
											<span x-text="item.date"></span>
										</template>
									</td>
								</template>
							</tr>
						</template>
					</tbody>
				</table>
				<div class="wpmovielibrary-movies-empty" x-show="! loading && loaded && ! items.length" x-cloak>
					<p x-text="chips().length || query.post_status ? i18n.noResults : i18n.noMovies"></p>
					<button type="button" class="button" x-show="chips().length" x-on:click="clear()"><?php esc_html_e( 'Clear all filters', 'wpmovielibrary' ); ?></button>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<p x-show="! chips().length && ! query.post_status">
						<a class="button button-primary is-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=wpmovielibrary-importer' ) ); ?>"><?php esc_html_e( 'Import Movies', 'wpmovielibrary' ); ?></a>
					</p>
					<?php endif; ?>
				</div>
			</div>

			<div class="wpmovielibrary-panel-footer">
				<span class="counter" x-text="moviesCount( total )"></span>
				<div class="submit-action">
					<label class="wpmovielibrary-movies-per-page">
						<span class="screen-reader-text"><?php esc_html_e( 'Movies per page', 'wpmovielibrary' ); ?></span>
						<select x-model.number="perPage" x-on:change="savePerPage(); go()">
							<option value="20">20</option>
							<option value="50">50</option>
							<option value="100">100</option>
						</select>
					</label>
					<button type="button" class="button button-small" x-on:click="go( query.page - 1 )" x-bind:disabled="query.page <= 1" aria-label="<?php esc_attr_e( 'Previous page', 'wpmovielibrary' ); ?>">&lsaquo;</button>
					<span class="counter" x-text="sprintf( i18n.page, query.page, Math.max( 1, pages ) )"></span>
					<button type="button" class="button button-small" x-on:click="go( query.page + 1 )" x-bind:disabled="query.page >= pages" aria-label="<?php esc_attr_e( 'Next page', 'wpmovielibrary' ); ?>">&rsaquo;</button>
				</div>
			</div>
		</div>
	</div>
</div>
