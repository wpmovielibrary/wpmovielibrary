/**
 * Movie list — Alpine.js component.
 *
 * Search, filters, sortable columns, pages and bulk actions over
 * `GET /wpmovielibrary/v1/movies`. The query lives in the URL fragment
 * (`#genre=12,14&year=1990-1999&orderby=year`), so the back button and
 * bookmarks work, and the core list table query of the page is left alone.
 * Visible columns and the page size are remembered in the browser.
 *
 * Loaded before Alpine (deferred), so the component is registered when it
 * starts. The markup lives in `admin/templates/movies.php`.
 */
/* global Alpine */
document.addEventListener( 'alpine:init', () => {
	const { _n, sprintf } = wp.i18n;

	const STORAGE = {
		columns: 'wpmovielibraryMoviesColumns',
		perPage: 'wpmovielibraryMoviesPerPage',
	};

	const RANGES = [ 'year', 'runtime', 'rating' ];
	const DEFAULTS = { orderby: 'date', order: 'desc' };

	const sleep = ( ms ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

	const isSet = ( value ) => null !== value && undefined !== value && '' !== value && ! Number.isNaN( value );

	const emptyQuery = ( taxonomies ) => ( {
		search: '',
		post_status: '',
		year: [ '', '' ],
		runtime: [ '', '' ],
		rating: [ '', '' ],
		unrated: false,
		tmdb: '',
		terms: Object.fromEntries( Object.keys( taxonomies ).map( ( key ) => [ key, [] ] ) ),
		orderby: DEFAULTS.orderby,
		order: DEFAULTS.order,
		page: 1,
	} );

	Alpine.data( 'wpmovielibraryMovies', ( state ) => ( {
		i18n: state.i18n,
		statuses: state.statuses,
		taxonomies: state.taxonomies,
		columns: state.columns,
		bounds: state.bounds,
		links: state.links,
		canEnrich: state.canEnrich,
		canPublish: state.canPublish,
		counts: state.counts,
		ratings: [ 0.5, 1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5 ],

		query: emptyQuery( state.taxonomies ),
		perPage: parseInt( localStorage.getItem( STORAGE.perPage ), 10 ) || 20,
		visible: [],

		items: [],
		total: 0,
		pages: 0,
		loading: false,
		loaded: false,
		requestId: 0,
		// Last term lookup sent, by taxonomy: an older answer is dropped.
		lookups: {},
		// Whether the last change was typing in the search field: the next
		// keystrokes replace its history entry instead of adding one each.
		searching: false,

		panel: '',
		selected: [],
		busy: false,
		progress: '',
		notice: { message: '', level: 'success', trash: false },

		init() {
			let stored = null;
			try {
				stored = JSON.parse( localStorage.getItem( STORAGE.columns ) );
			} catch ( error ) {
				stored = null;
			}
			const keys = this.columns.map( ( column ) => column.key );
			this.visible = Array.isArray( stored ) ? stored.filter( ( key ) => keys.includes( key ) ) : this.columns.filter( ( column ) => column.default ).map( ( column ) => column.key );

			this.readHash();
			// First load without a fragment: the filters of the query
			// string, from a link made for the core list.
			if ( ! location.hash && state.initial ) {
				const initial = state.initial;
				this.query.search = initial.search || '';
				this.query.post_status = initial.post_status || '';
				Object.entries( initial.terms || {} ).forEach( ( [ key, terms ] ) => {
					if ( this.query.terms[ key ] ) {
						this.query.terms[ key ] = terms;
					}
				} );
				this.writeHash( true );
			}
			this.load();
		},

		/* Helpers used by the template */

		sprintf,

		number( value ) {
			return new Intl.NumberFormat( document.documentElement.lang || undefined ).format( value || 0 );
		},

		moviesCount( count ) {
			/* translators: %s: number of movies */
			return sprintf( _n( '%s movie', '%s movies', count, 'wpmovielibrary' ), this.number( count ) );
		},

		selectedCount( count ) {
			/* translators: %s: number of movies */
			return sprintf( _n( '%s selected', '%s selected', count, 'wpmovielibrary' ), this.number( count ) );
		},

		runtime( minutes ) {
			if ( ! minutes ) {
				return '';
			}
			return minutes < 60 ? sprintf( this.i18n.minutes, minutes ) : sprintf( this.i18n.duration, Math.floor( minutes / 60 ), minutes % 60 );
		},

		shownColumns() {
			return this.columns.filter( ( column ) => this.visible.includes( column.key ) );
		},

		toggleColumn( key ) {
			this.visible = this.visible.includes( key ) ? this.visible.filter( ( item ) => item !== key ) : [ ...this.visible, key ];
			localStorage.setItem( STORAGE.columns, JSON.stringify( this.visible ) );
		},

		savePerPage() {
			localStorage.setItem( STORAGE.perPage, String( this.perPage ) );
		},

		// "/" focuses the search, Escape closes the panels.
		shortcut( event ) {
			const field = event.target.closest( 'input, select, textarea, [contenteditable]' );
			if ( '/' === event.key && ! field ) {
				event.preventDefault();
				this.$refs.search.focus();
			} else if ( 'Escape' === event.key && this.panel && ! field ) {
				this.panel = '';
			}
		},

		/* Query */

		hasTerm( key, id ) {
			return this.query.terms[ key ].some( ( term ) => term.id === id );
		},

		addTerm( key, term ) {
			if ( ! this.hasTerm( key, term.id ) ) {
				this.query.terms[ key ].push( { id: term.id, name: term.name } );
				this.go();
			}
		},

		toggleTerm( key, term ) {
			if ( this.hasTerm( key, term.id ) ) {
				this.query.terms[ key ] = this.query.terms[ key ].filter( ( item ) => item.id !== term.id );
				this.go();
			} else {
				this.addTerm( key, term );
			}
		},

		setStatus( status ) {
			this.query.post_status = status;
			this.go();
		},

		sort( orderby ) {
			if ( this.query.orderby === orderby ) {
				this.query.order = 'asc' === this.query.order ? 'desc' : 'asc';
			} else {
				this.query.orderby = orderby;
				// Titles read A to Z; numbers and dates best first.
				this.query.order = 'title' === orderby ? 'asc' : 'desc';
			}
			this.go();
		},

		ariaSort( orderby ) {
			if ( this.query.orderby !== orderby ) {
				return 'none';
			}
			return 'asc' === this.query.order ? 'ascending' : 'descending';
		},

		// Terms matching a search; null when a later lookup of the same
		// taxonomy was sent meanwhile (its answer wins, whatever comes first).
		async lookup( key, search ) {
			const id = ( this.lookups[ key ] || 0 ) + 1;
			this.lookups[ key ] = id;
			if ( ! search.trim() ) {
				return [];
			}
			let found = [];
			try {
				const terms = await wp.apiFetch( {
					path: wp.url.addQueryArgs( this.taxonomies[ key ].path, { search, per_page: 10, orderby: 'count', order: 'desc', hide_empty: true, _fields: 'id,name' } ),
				} );
				found = terms.map( ( term ) => ( { id: term.id, name: this.decode( term.name ) } ) );
			} catch ( error ) {
				found = [];
			}
			return id === this.lookups[ key ] ? found : null;
		},

		decode( text ) {
			const element = document.createElement( 'textarea' );
			element.innerHTML = text;
			return element.value;
		},

		// The active filters, as removable chips.
		chips() {
			const chips = [];
			const query = this.query;
			if ( query.search.trim() ) {
				chips.push( { id: 'search', label: sprintf( this.i18n.search, query.search.trim() ), remove: () => this.reset( 'search' ) } );
			}
			Object.entries( query.terms ).forEach( ( [ key, terms ] ) => {
				terms.forEach( ( term ) => chips.push( {
					id: key + term.id,
					label: sprintf( this.i18n.filter, this.taxonomies[ key ].singular, term.name ),
					remove: () => this.toggleTerm( key, term ),
				} ) );
			} );
			RANGES.forEach( ( key ) => {
				const [ min, max ] = query[ key ];
				if ( ! isSet( min ) && ! isSet( max ) ) {
					return;
				}
				const format = ( value ) => ( 'runtime' === key ? this.runtime( Number( value ) ) : String( value ) );
				let value;
				if ( isSet( min ) && isSet( max ) ) {
					value = String( min ) === String( max ) ? format( min ) : format( min ) + '–' + format( max );
				} else if ( isSet( min ) ) {
					value = sprintf( this.i18n.from, format( min ) );
				} else {
					value = sprintf( this.i18n.to, format( max ) );
				}
				chips.push( { id: key, label: sprintf( this.i18n.filter, this.i18n[ key ], value ), remove: () => this.reset( key ) } );
			} );
			if ( query.unrated ) {
				chips.push( { id: 'unrated', label: this.i18n.notRated, remove: () => this.reset( 'unrated' ) } );
			}
			if ( query.tmdb ) {
				chips.push( { id: 'tmdb', label: sprintf( this.i18n.filter, this.i18n.tmdb, this.i18n.tmdbStates[ query.tmdb ] ), remove: () => this.reset( 'tmdb' ) } );
			}
			return chips;
		},

		reset( key ) {
			this.query[ key ] = emptyQuery( this.taxonomies )[ key ];
			this.go();
		},

		clear() {
			const { post_status: status, orderby, order } = this.query;
			this.query = { ...emptyQuery( this.taxonomies ), post_status: status, orderby, order };
			this.go();
		},

		/* URL fragment */

		writeHash( replace = false ) {
			const query = this.query;
			const params = new URLSearchParams();
			if ( query.search.trim() ) {
				params.set( 'search', query.search.trim() );
			}
			if ( query.post_status ) {
				params.set( 'post_status', query.post_status );
			}
			Object.entries( query.terms ).forEach( ( [ key, terms ] ) => {
				if ( terms.length ) {
					params.set( key, terms.map( ( term ) => term.id ).join( ',' ) );
				}
			} );
			RANGES.forEach( ( key ) => {
				const [ min, max ] = query[ key ];
				if ( isSet( min ) || isSet( max ) ) {
					params.set( key, ( isSet( min ) ? min : '' ) + '-' + ( isSet( max ) ? max : '' ) );
				}
			} );
			if ( query.unrated ) {
				params.set( 'unrated', '1' );
			}
			if ( query.tmdb ) {
				params.set( 'tmdb', query.tmdb );
			}
			if ( query.orderby !== DEFAULTS.orderby || query.order !== DEFAULTS.order ) {
				params.set( 'orderby', query.orderby );
				params.set( 'order', query.order );
			}
			if ( query.page > 1 ) {
				params.set( 'page', String( query.page ) );
			}
			const hash = params.toString();
			if ( hash !== location.hash.replace( /^#/, '' ) ) {
				// Not through location.hash: it would fire hashchange.
				history[ replace ? 'replaceState' : 'pushState' ]( null, '', hash ? '#' + hash : location.pathname + location.search );
			}
		},

		readHash() {
			const params = new URLSearchParams( location.hash.replace( /^#/, '' ) );
			const query = emptyQuery( this.taxonomies );
			query.search = params.get( 'search' ) || '';
			query.post_status = Object.keys( this.statuses ).includes( params.get( 'post_status' ) ) ? params.get( 'post_status' ) : '';
			Object.keys( this.taxonomies ).forEach( ( key ) => {
				// Names come back with the results (`filters`).
				const known = this.query.terms[ key ] || [];
				query.terms[ key ] = ( params.get( key ) || '' ).split( ',' ).map( ( id ) => parseInt( id, 10 ) ).filter( ( id ) => id > 0 )
					.map( ( id ) => known.find( ( term ) => term.id === id ) || { id, name: '#' + id } );
			} );
			RANGES.forEach( ( key ) => {
				const match = ( params.get( key ) || '' ).match( /^([\d.]*)-([\d.]*)$/ );
				if ( match ) {
					query[ key ] = [ match[ 1 ] ? Number( match[ 1 ] ) : '', match[ 2 ] ? Number( match[ 2 ] ) : '' ];
				}
			} );
			query.unrated = '1' === params.get( 'unrated' );
			query.tmdb = [ 'synced', 'pending', 'none' ].includes( params.get( 'tmdb' ) ) ? params.get( 'tmdb' ) : '';
			if ( [ 'title', 'year', 'runtime', 'rating', 'date' ].includes( params.get( 'orderby' ) ) ) {
				query.orderby = params.get( 'orderby' );
				query.order = 'asc' === params.get( 'order' ) ? 'asc' : 'desc';
			}
			query.page = Math.max( 1, parseInt( params.get( 'page' ), 10 ) || 1 );
			this.query = query;
		},

		/* Loading */

		// Apply the query: a filter or sort change goes back to the first
		// page; paging passes the page it wants.
		go( page = 1, replace = false ) {
			this.query.page = page;
			this.searching = false;
			this.writeHash( replace );
			this.load();
		},

		// Typing a search: one history entry for the whole search.
		search() {
			const replace = this.searching;
			this.go( 1, replace );
			this.searching = true;
		},

		params() {
			const query = this.query;
			const params = {
				orderby: query.orderby,
				order: query.order,
				page: query.page,
				per_page: this.perPage,
			};
			if ( query.search.trim() ) {
				params.search = query.search.trim();
			}
			if ( query.post_status ) {
				params.post_status = query.post_status;
			}
			Object.entries( query.terms ).forEach( ( [ key, terms ] ) => {
				if ( terms.length ) {
					params[ key ] = terms.map( ( term ) => term.id ).join( ',' );
				}
			} );
			RANGES.forEach( ( key ) => {
				const [ min, max ] = query[ key ];
				if ( isSet( min ) || isSet( max ) ) {
					params[ key ] = ( isSet( min ) ? min : '' ) + '-' + ( isSet( max ) ? max : '' );
				}
			} );
			if ( query.unrated ) {
				params.unrated = true;
			}
			if ( query.tmdb ) {
				params.tmdb = query.tmdb;
			}
			return params;
		},

		async load() {
			const id = ++this.requestId;
			this.loading = true;
			try {
				const response = await wp.apiFetch( { path: wp.url.addQueryArgs( '/wpmovielibrary/v1/movies', this.params() ) } );
				if ( id !== this.requestId ) {
					return;
				}
				this.items = response.items;
				this.total = response.total;
				this.pages = response.pages;
				this.counts = response.counts;
				Object.entries( response.filters || {} ).forEach( ( [ key, terms ] ) => {
					this.query.terms[ key ] = this.query.terms[ key ].map( ( term ) => terms.find( ( found ) => found.id === term.id ) || term );
				} );
				// A failed load said so: this one worked.
				if ( 'error' === this.notice.level ) {
					this.notice = { message: '', level: 'success', trash: false };
				}
				this.selected = this.selected.filter( ( selectedId ) => this.items.some( ( item ) => item.id === selectedId ) );
				// A page past the end after a filter change: go to the last one.
				if ( this.query.page > 1 && this.query.page > this.pages ) {
					this.query.page = Math.max( 1, this.pages );
					this.writeHash( true );
					this.load();
					return;
				}
			} catch ( error ) {
				if ( id === this.requestId ) {
					this.items = [];
					this.total = 0;
					this.pages = 0;
					this.notice = { message: ( error && error.message ) || '', level: 'error', trash: false };
				}
			} finally {
				if ( id === this.requestId ) {
					this.loading = false;
					this.loaded = true;
				}
			}
		},

		/* Bulk actions */

		async bulk( action ) {
			const ids = [ ...this.selected ];
			let done = 0;
			let failed = 0;
			let stopped = '';
			this.busy = true;
			this.notice = { message: '', level: 'success', trash: false };

			for ( const id of ids ) {
				this.progress = sprintf( this.i18n.progress, this.number( done + failed + 1 ), this.number( ids.length ) );
				try {
					await this.apply( action, id );
					done++;
				} catch ( error ) {
					// TMDb out of reach: no movie is at fault, stop.
					if ( error && 'wpmoly_tmdb_unavailable' === error.code ) {
						stopped = error.message;
						break;
					}
					failed++;
				}
			}

			this.busy = false;
			this.progress = '';
			this.selected = [];
			const messages = [];
			if ( done ) {
				messages.push( this.doneMessage( action, done ) );
			}
			if ( failed ) {
				/* translators: %s: number of movies */
				messages.push( sprintf( _n( '%s movie could not be changed.', '%s movies could not be changed.', failed, 'wpmovielibrary' ), this.number( failed ) ) );
			}
			if ( stopped ) {
				messages.push( stopped );
			}
			this.notice = { message: messages.join( ' ' ), level: failed || stopped ? 'warning' : 'success', trash: 'trash' === action && done > 0 };
			this.load();
		},

		doneMessage( action, count ) {
			const number = this.number( count );
			if ( 'publish' === action ) {
				/* translators: %s: number of movies */
				return sprintf( _n( '%s movie published.', '%s movies published.', count, 'wpmovielibrary' ), number );
			}
			if ( 'trash' === action ) {
				/* translators: %s: number of movies */
				return sprintf( _n( '%s movie moved to the trash.', '%s movies moved to the trash.', count, 'wpmovielibrary' ), number );
			}
			/* translators: %s: number of movies */
			return sprintf( _n( '%s movie completed with TMDb.', '%s movies completed with TMDb.', count, 'wpmovielibrary' ), number );
		},

		async apply( action, id ) {
			if ( 'publish' === action ) {
				return wp.apiFetch( { path: '/wp/v2/movies/' + id, method: 'POST', data: { status: 'publish' } } );
			}
			if ( 'trash' === action ) {
				return wp.apiFetch( { path: '/wp/v2/movies/' + id, method: 'DELETE' } );
			}
			// Enrichment: TMDb may ask to slow down; wait and try again.
			for ( ;; ) {
				try {
					return await wp.apiFetch( { path: '/wpmovielibrary/v1/enrichment/' + id, method: 'POST' } );
				} catch ( error ) {
					const wait = error && 'wpmoly_tmdb_rate_limited' === error.code ? parseInt( error.data && error.data.retry_after, 10 ) || 10 : 0;
					if ( ! wait ) {
						throw error;
					}
					this.progress = sprintf( this.i18n.waiting, wait );
					await sleep( wait * 1000 );
				}
			}
		},
	} ) );
} );
