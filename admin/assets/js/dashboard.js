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
			await wp.apiFetch( { path: '/wpmovielibrary/v1/migration/dismiss', method: 'POST' } );
			this.$root.remove();
		},
	} ) );
} );
