/**
 * Dashboard — Alpine.js components.
 *
 * Loaded before Alpine (deferred), so the components are registered when it
 * starts. The markup lives in the dashboard templates.
 */
document.addEventListener( 'alpine:init', () => {

	/**
	 * Horizontal movie carousel: arrows scroll one page of cards, the
	 * vertical wheel scrolls sideways, edge arrows hide at the ends.
	 */
	Alpine.data( 'wpmovielibraryCarousel', () => ( {
		atStart: true,
		atEnd: false,

		init() {
			this.$nextTick( () => this.update() );
		},

		// Card slot width (card + flex gap), measured from the layout.
		metrics() {
			const wrapper = this.$refs.wrapper;
			const card = wrapper.querySelector( '.wpmovielibrary-movie-card' );
			const gap = parseFloat( window.getComputedStyle( wrapper ).columnGap ) || 12;
			const step = card ? card.getBoundingClientRect().width + gap : wrapper.clientWidth;
			return { step, visible: Math.max( 1, Math.floor( ( wrapper.clientWidth + gap ) / step ) ) };
		},

		// One full page; the target snaps to a card boundary.
		page( direction ) {
			const { step, visible } = this.metrics();
			const target = ( Math.round( this.$refs.wrapper.scrollLeft / step ) + direction * visible ) * step;
			this.$refs.wrapper.scrollTo( { left: target, behavior: 'smooth' } );
		},

		wheel( event ) {
			const wrapper = this.$refs.wrapper;
			if ( Math.abs( event.deltaY ) <= Math.abs( event.deltaX ) || wrapper.scrollWidth <= wrapper.clientWidth ) {
				return;
			}
			event.preventDefault();
			const delta = 1 === event.deltaMode ? 40 * event.deltaY : event.deltaY;
			wrapper.scrollBy( { left: delta, behavior: 'smooth' } );
		},

		update() {
			const wrapper = this.$refs.wrapper;
			// Empty panel: no cards, nothing to scroll.
			if ( ! wrapper ) {
				return;
			}
			this.atStart = 1 >= wrapper.scrollLeft;
			this.atEnd = wrapper.scrollLeft >= wrapper.scrollWidth - wrapper.clientWidth - 1;
		},
	} ) );

	/**
	 * 2.1 → 3.0 migration panel: runs batches while movies remain, retries
	 * failures, hides the settings report. Reloads once done, to show the
	 * migrated data.
	 */
	Alpine.data( 'wpmovielibraryMigration', ( state ) => ( {
		done: state.done,
		total: state.total,
		running: ! state.finished,

		init() {
			if ( this.running ) {
				this.run();
			}
		},

		progress( template ) {
			const format = new Intl.NumberFormat( document.documentElement.lang || undefined );
			return template.replace( '%1$s', format.format( this.done ) ).replace( '%2$s', format.format( this.total ) );
		},

		async run( retry = false ) {
			this.running = true;
			let finished = false;
			try {
				while ( ! finished ) {
					const before = this.done;
					const state = await wp.apiFetch( {
						path: '/wpmovielibrary/v1/migration/batch',
						method: 'POST',
						data: { retry },
					} );
					retry = false;
					this.done = state.done;
					this.total = state.total;
					finished = !! state.finished;
					// No progress: another batch holds the lock.
					if ( ! finished && state.done === before ) {
						await new Promise( ( resolve ) => setTimeout( resolve, 3000 ) );
					}
				}
				window.location.reload();
			} catch ( error ) {
				this.running = false;
			}
		},

		async dismiss() {
			try {
				await wp.apiFetch( { path: '/wpmovielibrary/v1/migration/dismiss', method: 'POST' } );
				this.$root.remove();
			} catch ( error ) {
				// Kept: the notes show again until dismissed.
			}
		},
	} ) );

	/**
	 * TMDb enrichment panel: enriches all movies left, or the ones chosen,
	 * one at a time; waits when TMDb asks to slow down; pauses between
	 * movies; lists what each movie kept and the failures.
	 */
	Alpine.data( 'wpmovielibraryEnrichment', ( state ) => ( {
		i18n: state.i18n,
		message: state.summary.message,
		pending: state.summary.pending,
		failed: state.summary.failed,
		choosing: false,
		movies: [],
		selected: [],
		running: false,
		pausing: false,
		done: 0,
		total: 0,
		status: '',
		kept: [],

		format( value ) {
			return new Intl.NumberFormat( document.documentElement.lang || undefined ).format( value );
		},

		progress() {
			return this.i18n.progress.replace( '%1$s', this.format( this.done ) ).replace( '%2$s', this.format( this.total ) );
		},

		async choose() {
			try {
				// Every movie to enrich, 500 a request.
				const movies = [];
				for ( let page = 1; ; page++ ) {
					const response = await wp.apiFetch( { path: '/wpmovielibrary/v1/enrichment/movies?per_page=500&page=' + page } );
					movies.push( ...response.items );
					if ( ! response.items.length || movies.length >= response.total ) {
						break;
					}
				}
				this.movies = movies;
				this.selected = this.movies.map( ( movie ) => movie.id );
				this.choosing = true;
			} catch ( error ) {
				this.status = error.message;
			}
		},

		// The summary, or null when it could not be read.
		async refresh() {
			try {
				const summary = await wp.apiFetch( { path: '/wpmovielibrary/v1/enrichment' } );
				this.message = summary.message;
				this.pending = summary.pending;
				this.failed = summary.failed;
				return summary;
			} catch ( error ) {
				this.status = error.message;
				return null;
			}
		},

		// The movies to enrich: the chosen ones, else every movie left
		// (fetched page by page as the run goes, failures excluded).
		async start() {
			const chosen = this.choosing ? [ ...this.selected ] : null;
			this.running = true;
			this.pausing = false;
			this.done = 0;
			this.total = chosen ? chosen.length : this.pending;
			this.kept = [];
			const skip = new Set();
			let stopped = '';
			while ( ! this.pausing && ! stopped && this.done < this.total ) {
				let id = chosen ? chosen[ this.done ] : 0;
				if ( ! chosen ) {
					let page;
					try {
						page = await wp.apiFetch( { path: '/wpmovielibrary/v1/enrichment/movies?per_page=' + ( skip.size + 1 ) } );
					} catch ( error ) {
						stopped = error.message;
						break;
					}
					const next = page.items.find( ( movie ) => ! skip.has( movie.id ) );
					if ( ! next ) {
						break;
					}
					id = next.id;
					this.status = this.i18n.current.replace( '%s', next.title );
				} else {
					const movie = this.movies.find( ( item ) => item.id === id );
					this.status = this.i18n.current.replace( '%s', movie ? movie.title : id );
				}
				try {
					const result = await wp.apiFetch( { path: '/wpmovielibrary/v1/enrichment/' + id, method: 'POST' } );
					if ( result.kept.length ) {
						this.kept.unshift( this.i18n.kept.replace( '%1$s', result.title ).replace( '%2$s', result.kept.join( ', ' ) ) );
					}
					if ( result.warning ) {
						this.kept.unshift( result.warning );
					}
				} catch ( error ) {
					if ( 'wpmoly_tmdb_rate_limited' === error.code ) {
						let seconds = Math.max( 1, parseInt( error.data && error.data.retry_after, 10 ) || 10 );
						while ( seconds > 0 ) {
							this.status = this.i18n.waiting.replace( '%d', seconds );
							await new Promise( ( resolve ) => setTimeout( resolve, 1000 ) );
							seconds--;
						}
						continue;
					}
					// TMDb out of reach: no movie is at fault, stop.
					if ( 'wpmoly_tmdb_unavailable' === error.code ) {
						stopped = error.message;
						break;
					}
					// Failed: remembered by the server, listed below.
					skip.add( id );
				}
				this.done++;
			}
			this.status = stopped || ( this.pausing ? this.i18n.paused : this.i18n.done );
			this.running = false;
			this.choosing = false;
			const summary = await this.refresh();
			// Nothing left: reload, the statistics and carousels changed.
			if ( summary && ! summary.pending && ! summary.failed.length ) {
				window.location.reload();
			}
		},

		async retry() {
			try {
				const summary = await wp.apiFetch( { path: '/wpmovielibrary/v1/enrichment/retry', method: 'POST' } );
				this.message = summary.message;
				this.pending = summary.pending;
				this.failed = summary.failed;
			} catch ( error ) {
				this.status = error.message;
			}
		},
	} ) );
} );
