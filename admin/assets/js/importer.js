/**
 * Importer — Alpine.js component.
 *
 * Three blocks working together: the titles input creates import drafts and
 * looks each one up on TMDb; the drafts manager matches drafts (automatically
 * or by hand) and adds them to the queue; the queue imports queued movies one
 * step at a time (details, poster, backdrop, publication), pausing when TMDb
 * asks to slow down. Everything TMDb goes through the plugin's REST routes.
 *
 * Loaded before Alpine (deferred), so the component is registered when it
 * starts. The markup lives in `admin/templates/importer.php`.
 */
/* global Alpine */
document.addEventListener( 'alpine:init', () => {
	const { __, _n, sprintf } = wp.i18n;

	const STEPS = [ 'data', 'poster', 'backdrop', 'publish' ];
	const STORAGE = {
		input: 'wpmovielibraryImporterInput',
		perPage: 'wpmovielibraryImporterPerPage',
	};

	// Titles compared loosely: case, accents and punctuation do not count;
	// with `article`, a leading article does not either.
	const normalize = ( title, article = false ) => {
		const normalized = String( title || '' )
			.normalize( 'NFD' )
			.replace( /[\u0300-\u036f]/g, '' )
			.toLowerCase()
			.replace( /&/g, ' and ' )
			.replace( /[^a-z0-9]+/g, ' ' )
			.trim();
		return article ? normalized.replace( /^(the|a|an|le|la|les|l) /, '' ) : normalized;
	};

	// "Alien (1979)" or "Alien, 1979" → { query: 'Alien', year: 1979 }.
	const parse = ( title ) => {
		const match = String( title ).match( /^(.*?)[\s,]*\(?((?:18|19|20)\d{2})\)?$/ );
		if ( match && match[ 1 ].trim() ) {
			return { query: match[ 1 ].trim(), year: parseInt( match[ 2 ], 10 ) };
		}
		return { query: String( title ).trim(), year: null };
	};

	const isId = ( query ) => /^(tt\d{5,10}|(tmdb:)?\d{1,10})$/i.test( query );

	const sleep = ( ms ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

	const errorMessage = ( error ) => ( error && error.message ) || __( 'Unknown error.', 'wpmovielibrary' );

	Alpine.data( 'wpmovielibraryImporter', ( state ) => ( {
		state,
		i18n: state.i18n,
		counts: state.counts,

		input: localStorage.getItem( STORAGE.input ) || '',
		creating: false,

		drafts: {
			items: [],
			page: 1,
			pages: 0,
			total: 0,
			perPage: parseInt( localStorage.getItem( STORAGE.perPage ), 10 ) || 20,
			search: '',
			loading: false,
		},
		selected: [],
		busy: [],
		matching: false,
		// Drafts created while auto-match runs: matched when it ends.
		toMatch: [],
		// Last drafts request sent: an older answer is dropped.
		draftsRequest: 0,
		hints: {},

		queue: { items: [] },
		running: false,
		pausing: false,
		current: null,
		failed: [],
		waiting: 0,

		matcher: { items: [], index: 0, item: null, query: '', year: '', results: [], loading: false, saving: false, error: '', token: 0 },

		log: [],
		logId: 0,

		init() {
			this.$watch( 'input', ( value ) => localStorage.setItem( STORAGE.input, value ) );
			this.loadDrafts();
			this.loadQueue();
			window.addEventListener( 'beforeunload', ( event ) => {
				if ( this.running || this.matching ) {
					event.preventDefault();
				}
			} );
		},

		/* Helpers used by the template */

		sprintf,

		number( value ) {
			return new Intl.NumberFormat( document.documentElement.lang || undefined ).format( value || 0 );
		},

		details( item ) {
			const parts = [];
			if ( item.year ) {
				parts.push( item.year );
			}
			if ( item.directors.length ) {
				parts.push( item.directors.join( ', ' ) );
			}
			if ( item.original_title && item.original_title !== item.title ) {
				parts.push( item.original_title );
			}
			return parts.join( ' · ' );
		},

		stepLabel() {
			return this.current ? this.i18n.steps[ STEPS[ this.current.step ] ] || '' : '';
		},

		addLog( message, level = 'info' ) {
			const time = new Date().toLocaleTimeString( document.documentElement.lang || undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit' } );
			this.log.unshift( { id: ++this.logId, time, message, level } );
			this.log = this.log.slice( 0, 200 );
		},

		request( path, options = {} ) {
			return wp.apiFetch( { path: '/wpmovielibrary/v1' + path, ...options } );
		},

		/* Titles input */

		titles() {
			const text = this.input.trim();
			if ( ! text ) {
				return [];
			}
			const lines = text.includes( '\n' ) ? text.split( /\r?\n/ ) : text.split( ',' );
			// A single line split at commas must not cut "Alien, 1979".
			const titles = [];
			lines.map( ( line ) => line.trim() ).filter( Boolean ).forEach( ( line ) => {
				if ( /^\(?(18|19|20)\d{2}\)?$/.test( line ) && titles.length && ! text.includes( '\n' ) ) {
					titles[ titles.length - 1 ] += ' (' + line.replace( /[()]/g, '' ) + ')';
				} else {
					titles.push( line );
				}
			} );
			return [ ...new Set( titles ) ];
		},

		titlesCount() {
			const count = this.titles().length;
			// translators: %s: number
			return count ? sprintf( _n( '%s title', '%s titles', count, 'wpmovielibrary' ), this.number( count ) ) : '';
		},

		async createDrafts() {
			const titles = this.titles();
			if ( ! titles.length || this.creating ) {
				return;
			}
			this.creating = true;
			const created = [];
			try {
				for ( let i = 0; i < titles.length; i += this.state.maxDrafts ) {
					const response = await this.request( '/import', { method: 'POST', data: { titles: titles.slice( i, i + this.state.maxDrafts ) } } );
					created.push( ...response.items );
					this.counts = response.counts;
				}
				// translators: %s: number
				this.addLog( sprintf( _n( '%s draft created.', '%s drafts created.', created.length, 'wpmovielibrary' ), this.number( created.length ) ), 'success' );
				this.input = '';
			} catch ( error ) {
				this.addLog( errorMessage( error ), 'error' );
			}
			this.creating = false;
			this.drafts.search = '';
			await this.loadDrafts( 1 );
			if ( created.length ) {
				await this.autoMatch( created );
			}
		},

		/* Drafts manager */

		async loadDrafts( page = this.drafts.page ) {
			const id = ++this.draftsRequest;
			this.drafts.loading = true;
			try {
				const response = await this.request( '/import?' + new URLSearchParams( {
					status: 'import-draft',
					page: Math.max( 1, page ),
					per_page: this.drafts.perPage,
					search: this.drafts.search,
				} ) );
				if ( id !== this.draftsRequest ) {
					return;
				}
				// Past the last page (after deleting or queuing): go back one.
				if ( ! response.items.length && page > 1 && response.pages ) {
					return this.loadDrafts( response.pages );
				}
				this.drafts.items = response.items;
				this.drafts.page = Math.max( 1, page );
				this.drafts.pages = response.pages;
				this.drafts.total = response.total;
				this.counts = response.counts;
				this.selected = this.selected.filter( ( id ) => response.items.some( ( item ) => item.id === id ) );
			} catch ( error ) {
				if ( id === this.draftsRequest ) {
					this.addLog( errorMessage( error ), 'error' );
				}
			}
			if ( id === this.draftsRequest ) {
				this.drafts.loading = false;
			}
		},

		savePerPage() {
			localStorage.setItem( STORAGE.perPage, this.drafts.perPage );
		},

		allSelected() {
			return this.drafts.items.length > 0 && this.drafts.items.every( ( item ) => this.selected.includes( item.id ) );
		},

		selectAll( checked ) {
			this.selected = checked ? this.drafts.items.map( ( item ) => item.id ) : [];
		},

		selectedCount() {
			// translators: %s: number
			return this.selected.length ? sprintf( _n( '%s selected', '%s selected', this.selected.length, 'wpmovielibrary' ), this.number( this.selected.length ) ) : '';
		},

		// Bulk action targets: the selection, else the whole page;
		// `unmatched` keeps the drafts without a TMDb movie.
		targets( unmatched = false ) {
			const items = this.selected.length ? this.drafts.items.filter( ( item ) => this.selected.includes( item.id ) ) : this.drafts.items;
			return unmatched ? items.filter( ( item ) => ! item.tmdb_id ) : items;
		},

		replace( item ) {
			this.drafts.items = this.drafts.items.map( ( draft ) => ( draft.id === item.id ? item : draft ) );
			this.matcher.items = this.matcher.items.map( ( draft ) => ( draft.id === item.id ? item : draft ) );
		},

		// What the last lookup found for a draft, kept across reloads.
		hint( item ) {
			return this.hints[ item.id ] || {};
		},

		setHint( id, hint ) {
			this.hints = { ...this.hints, [ id ]: hint };
		},

		guessLabel( item ) {
			const { guess } = this.hint( item );
			// translators: %s: TMDb movie title and year
			return guess ? sprintf( __( 'Is it %s?', 'wpmovielibrary' ), [ guess.title, guess.year ].filter( Boolean ).join( ', ' ) ) : '';
		},

		async match( item, result ) {
			this.busy.push( item.id );
			try {
				const updated = await this.request( '/import/' + item.id + '/match', { method: 'POST', data: { tmdb_id: result.tmdb_id } } );
				this.replace( updated );
				// translators: 1: draft title, 2: TMDb movie title and year
				this.addLog( sprintf( __( '“%1$s” matched with %2$s.', 'wpmovielibrary' ), item.title, [ updated.title, updated.year ].filter( Boolean ).join( ', ' ) ), 'success' );
				return updated;
			} catch ( error ) {
				this.addLog( sprintf( /* translators: 1: movie title, 2: error message */ __( '%1$s: %2$s', 'wpmovielibrary' ), item.title, errorMessage( error ) ), 'error' );
				return null;
			} finally {
				this.busy = this.busy.filter( ( id ) => id !== item.id );
			}
		},

		// What the search found for a draft: `pick`, the result to match
		// without asking (the only result, or the only one with the title,
		// and year when given, that was typed: exactly, else leading
		// articles aside); otherwise `guess`, the most likely one (TMDb's
		// first result with that title), offered in one click.
		pickResult( item, results ) {
			const { query, year } = parse( item.title );
			if ( 1 === results.length ) {
				return { pick: results[ 0 ] };
			}
			if ( isId( query ) || ! results.length ) {
				return {};
			}
			const same = ( article ) => {
				const wanted = normalize( query, article );
				return results.filter( ( result ) =>
					( normalize( result.title, article ) === wanted || normalize( result.original_title, article ) === wanted ) &&
					( ! year || result.year === year )
				);
			};
			const exact = same( false );
			if ( 1 === exact.length ) {
				return { pick: exact[ 0 ] };
			}
			const loose = exact.length ? exact : same( true );
			if ( 1 === loose.length ) {
				return { pick: loose[ 0 ] };
			}
			return { guess: loose[ 0 ] || results[ 0 ] };
		},

		async lookup( query, year, page = 1 ) {
			const params = { query, page };
			if ( year ) {
				params.year = year;
			}
			return this.request( '/tmdb/search?' + new URLSearchParams( params ) );
		},

		// Look drafts up one at a time and match the obvious ones.
		async autoMatch( items ) {
			const todo = items.filter( ( item ) => ! item.tmdb_id );
			if ( ! todo.length ) {
				return;
			}
			if ( this.matching ) {
				this.toMatch.push( ...todo );
				return;
			}
			this.matching = true;
			// Drafts looked up again after a rate limit count once.
			const total = todo.length;
			let matched = 0;
			for ( const item of todo ) {
				this.busy.push( item.id );
				const { query, year } = parse( item.title );
				let note = '';
				let found = {};
				try {
					let response = await this.lookup( query, year );
					// A wrong year should not hide the movie.
					if ( year && ! response.results.length ) {
						response = await this.lookup( query );
					}
					found = this.pickResult( item, response.results );
					if ( found.pick ) {
						this.busy = this.busy.filter( ( id ) => id !== item.id );
						if ( await this.match( item, found.pick ) ) {
							matched++;
						}
						continue;
					}
					note = __( 'Not found on TMDb: try another title', 'wpmovielibrary' );
					if ( response.results.length ) {
						// translators: %s: number of search results
						note = sprintf( _n( '%s possible match', '%s possible matches', response.total_results, 'wpmovielibrary' ), this.number( response.total_results ) );
					}
				} catch ( error ) {
					if ( 'wpmoly_tmdb_rate_limited' === error.code ) {
						await this.wait( error.data && error.data.retry_after );
						todo.push( item );
					} else {
						note = errorMessage( error );
						this.addLog( sprintf( /* translators: 1: movie title, 2: error message */ __( '%1$s: %2$s', 'wpmovielibrary' ), item.title, note ), 'error' );
					}
				}
				this.busy = this.busy.filter( ( id ) => id !== item.id );
				if ( note ) {
					this.setHint( item.id, { note, guess: found.guess } );
				}
			}
			const left = total - matched;
			if ( left ) {
				// translators: 1: number of drafts matched, 2: number of drafts left
				this.addLog( sprintf( _n( '%1$s matched, %2$s to match by hand.', '%1$s matched, %2$s to match by hand.', left, 'wpmovielibrary' ), this.number( matched ), this.number( left ) ), 'warning' );
			} else {
				// translators: %s: number of drafts
				this.addLog( sprintf( _n( '%s draft matched.', '%s drafts matched.', matched, 'wpmovielibrary' ), this.number( matched ) ), 'success' );
			}
			this.matching = false;
			if ( this.toMatch.length ) {
				await this.autoMatch( this.toMatch.splice( 0 ) );
			}
		},

		async enqueue( items ) {
			const ids = items.filter( ( item ) => item.tmdb_id ).map( ( item ) => item.id );
			if ( ! ids.length ) {
				return;
			}
			try {
				const response = await this.request( '/import/enqueue', { method: 'POST', data: { ids } } );
				this.counts = response.counts;
				this.selected = this.selected.filter( ( id ) => ! response.ids.includes( id ) );
				// translators: %s: number
				this.addLog( sprintf( _n( '%s movie added to the queue.', '%s movies added to the queue.', response.ids.length, 'wpmovielibrary' ), this.number( response.ids.length ) ), 'success' );
			} catch ( error ) {
				this.addLog( errorMessage( error ), 'error' );
			}
			await Promise.all( [ this.loadDrafts(), this.loadQueue() ] );
		},

		async remove( items ) {
			if ( ! items.length ) {
				return;
			}
			// translators: %s: number of drafts
			let message = sprintf( _n( 'Delete %s import draft?', 'Delete %s import drafts?', items.length, 'wpmovielibrary' ), this.number( items.length ) );
			if ( 1 === items.length ) {
				// translators: %s: movie title
				message = sprintf( __( 'Delete the import draft “%s”?', 'wpmovielibrary' ), items[ 0 ].title );
			}
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( message ) ) {
				return;
			}
			try {
				const response = await this.request( '/import/delete', { method: 'POST', data: { ids: items.map( ( item ) => item.id ) } } );
				this.counts = response.counts;
				this.selected = this.selected.filter( ( id ) => ! response.ids.includes( id ) );
				// translators: %s: number
				this.addLog( sprintf( _n( '%s draft deleted.', '%s drafts deleted.', response.ids.length, 'wpmovielibrary' ), this.number( response.ids.length ) ) );
			} catch ( error ) {
				this.addLog( errorMessage( error ), 'error' );
			}
			await this.loadDrafts();
		},

		/* Matching dialog */

		openMatcher( items ) {
			if ( ! items.length ) {
				return;
			}
			this.matcher.items = items;
			this.show( 0 );
			this.$refs.matcher.showModal();
		},

		show( index ) {
			const item = this.matcher.items[ index ];
			const { query, year } = parse( item.title );
			Object.assign( this.matcher, { index, item, query, year: year || '', results: [], error: '' } );
			this.search();
			this.$nextTick( () => this.$refs.query && this.$refs.query.focus() );
		},

		// Only the latest search lands: a slow answer for a previous draft
		// or query must not show (and be picked) under the current one.
		async search() {
			const query = this.matcher.query.trim();
			const token = ++this.matcher.token;
			if ( ! query ) {
				this.matcher.loading = false;
				return;
			}
			this.matcher.loading = true;
			this.matcher.error = '';
			try {
				const response = await this.request( '/tmdb/search?' + new URLSearchParams( { query, ...( this.matcher.year ? { year: this.matcher.year } : {} ) } ) );
				if ( token === this.matcher.token ) {
					this.matcher.results = response.results;
				}
			} catch ( error ) {
				if ( token === this.matcher.token ) {
					this.matcher.results = [];
					this.matcher.error = errorMessage( error );
				}
			}
			if ( token === this.matcher.token ) {
				this.matcher.loading = false;
			}
		},

		async pick( result ) {
			this.matcher.saving = true;
			const updated = await this.match( this.matcher.item, result );
			this.matcher.saving = false;
			if ( updated ) {
				this.next();
			}
		},

		// Next draft of the batch, or close after the last one.
		next() {
			if ( this.matcher.index + 1 < this.matcher.items.length ) {
				this.show( this.matcher.index + 1 );
			} else {
				this.$refs.matcher.close();
			}
		},

		closeMatcher() {
			Object.assign( this.matcher, { items: [], index: 0, item: null, results: [] } );
		},

		/* Queue */

		async loadQueue() {
			try {
				const response = await this.request( '/import?' + new URLSearchParams( { status: 'import-queued', per_page: 20 } ) );
				this.queue.items = response.items;
				this.counts = response.counts;
			} catch ( error ) {
				this.addLog( errorMessage( error ), 'error' );
			}
		},

		async dequeue( item ) {
			try {
				const response = await this.request( '/import/dequeue', { method: 'POST', data: { ids: [ item.id ] } } );
				this.counts = response.counts;
				this.failed = this.failed.filter( ( id ) => id !== item.id );
			} catch ( error ) {
				this.addLog( errorMessage( error ), 'error' );
			}
			await Promise.all( [ this.loadQueue(), this.loadDrafts() ] );
		},

		// Wait the time TMDb asked for, showing a countdown.
		async wait( seconds ) {
			this.waiting = Math.max( 1, parseInt( seconds, 10 ) || 10 );
			// translators: %d: number of seconds
			this.addLog( sprintf( __( 'TMDb asked to slow down: waiting %d seconds.', 'wpmovielibrary' ), this.waiting ), 'warning' );
			while ( this.waiting > 0 ) {
				await sleep( 1000 );
				this.waiting--;
			}
		},

		start() {
			if ( this.running ) {
				return;
			}
			this.running = true;
			this.pausing = false;
			this.failed = [];
			this.run();
		},

		pause() {
			this.pausing = true;
		},

		// One movie at a time, one step at a time; a paused queue stops
		// between steps. Failed movies stay queued and are skipped until the
		// next start.
		async run() {
			let imported = 0;
			this.addLog( __( 'Import started.', 'wpmovielibrary' ) );
			while ( ! this.pausing ) {
				await this.loadQueue();
				// The next movie that has not failed, wherever it is in the
				// queue: the page shows only the first ones.
				let item;
				try {
					const next = await this.request( '/import?' + new URLSearchParams( { status: 'import-queued', per_page: 1, exclude: this.failed.join( ',' ) } ) );
					item = next.items[ 0 ];
				} catch ( error ) {
					this.addLog( errorMessage( error ), 'error' );
				}
				if ( ! item ) {
					break;
				}
				this.current = { id: item.id, step: 0 };
				while ( this.current.step < STEPS.length && ! this.failed.includes( item.id ) ) {
					try {
						const response = await this.request( '/import/' + item.id + '/step', { method: 'POST', data: { step: STEPS[ this.current.step ] } } );
						this.counts = response.counts;
						this.current.step++;
					} catch ( error ) {
						if ( 'wpmoly_tmdb_rate_limited' === error.code ) {
							await this.wait( error.data && error.data.retry_after );
						} else {
							this.failed.push( item.id );
							this.addLog( sprintf( /* translators: 1: movie title, 2: error message */ __( '%1$s: %2$s', 'wpmovielibrary' ), item.title, errorMessage( error ) ), 'error' );
						}
					}
					if ( this.pausing && this.current.step < STEPS.length ) {
						// Resume from the start of this movie: every step skips
						// what is already done.
						break;
					}
				}
				if ( this.current.step >= STEPS.length ) {
					imported++;
					// translators: %s: movie title
					this.addLog( sprintf( __( '“%s” imported and published.', 'wpmovielibrary' ), item.title ), 'success' );
				}
			}
			this.current = null;
			this.running = false;
			if ( this.pausing ) {
				// translators: %s: number of movies
				this.addLog( sprintf( _n( 'Import paused after %s movie.', 'Import paused after %s movies.', imported, 'wpmovielibrary' ), this.number( imported ) ), 'success' );
			} else {
				// translators: %s: number of movies
				this.addLog( sprintf( _n( 'Import finished: %s movie published.', 'Import finished: %s movies published.', imported, 'wpmovielibrary' ), this.number( imported ) ), 'success' );
			}
			this.pausing = false;
			await this.loadQueue();
		},
	} ) );
} );
