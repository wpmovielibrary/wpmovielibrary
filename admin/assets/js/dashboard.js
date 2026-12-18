
document.addEventListener( 'DOMContentLoaded', function() {
	document.querySelectorAll( '.wpmovielibrary-panel-content' ).forEach( ( content ) => {
		const wrapper = content.querySelector( '.wpmovielibrary-panel-scroll-wrapper' );
		if ( ! wrapper ) {
			return;
		}

		// Card slot width (card + flex gap), derived from the actual layout
		// so it stays accurate if the design changes.
		const metrics = () => {
			const card = wrapper.querySelector( '.wpmovielibrary-movie-card' );
			const gap = parseFloat( window.getComputedStyle( wrapper ).columnGap ) || 12;
			const step = card ? card.getBoundingClientRect().width + gap : wrapper.clientWidth;
			return { step, visible: Math.max( 1, Math.floor( ( wrapper.clientWidth + gap ) / step ) ) };
		};

		// Scroll one full page: the first partially visible card becomes the
		// first card of the next page. Snapping the target to a multiple of
		// the card slot width keeps every page aligned on a card boundary.
		const page = ( direction ) => {
			const { step, visible } = metrics();
			const target = ( Math.round( wrapper.scrollLeft / step ) + direction * visible ) * step;
			wrapper.scrollTo( { left: target, behavior: 'smooth' } );
		};

		content.querySelector( '.wpmovielibrary-panel-scroll-indicator-left button' )?.addEventListener( 'click', () => page( -1 ) );
		content.querySelector( '.wpmovielibrary-panel-scroll-indicator-right button' )?.addEventListener( 'click', () => page( 1 ) );

		// Translate vertical mouse wheel into horizontal scrolling over the
		// list. deltaMode 1 means line-based deltas (Firefox wheel events).
		wrapper.addEventListener( 'wheel', ( event ) => {
			if ( Math.abs( event.deltaY ) <= Math.abs( event.deltaX ) ) {
				return;
			}
			if ( wrapper.scrollWidth <= wrapper.clientWidth ) {
				return;
			}
			event.preventDefault();
			const delta = 1 === event.deltaMode ? 40 * event.deltaY : event.deltaY;
			wrapper.scrollBy( { left: delta, behavior: 'smooth' } );
		}, { passive: false } );

		// Hide the edge indicators when there is nothing left to scroll in
		// their direction.
		const update = () => {
			const max = wrapper.scrollWidth - wrapper.clientWidth;
			content.classList.toggle( 'is-scroll-start', 1 >= wrapper.scrollLeft );
			content.classList.toggle( 'is-scroll-end', wrapper.scrollLeft >= max - 1 );
		};

		wrapper.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	} );
} );

// 2.1 → 3.0 migration panel: drive batches while movies remain, retry
// failures, hide the settings report.
document.addEventListener( 'DOMContentLoaded', function() {
	const panel = document.getElementById( 'wpmovielibrary-migration' );
	if ( ! panel || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}

	const progress = panel.querySelector( 'progress' );
	const count = panel.querySelector( '.wpmovielibrary-migration-count' );
	const format = ( number ) => new Intl.NumberFormat( document.documentElement.lang || undefined ).format( number );

	const show = ( state ) => {
		progress.max = Math.max( 1, state.total );
		progress.value = state.done;
		count.textContent = count.dataset.template.replace( '%1$s', format( state.done ) ).replace( '%2$s', format( state.total ) );
	};

	// One batch after the other; the page reloads once done, to show the
	// panels with the migrated data and what is left to read.
	const run = async ( retry = false ) => {
		panel.classList.add( 'is-running' );
		let state;
		let last = -1;
		do {
			state = await wp.apiFetch( {
				path: '/wpmovielibrary/v1/migration/batch',
				method: 'POST',
				data: { retry },
			} );
			retry = false;
			show( state );
			// No progress: another batch holds the lock, or nothing left.
			if ( state.done === last ) {
				await new Promise( ( resolve ) => setTimeout( resolve, 3000 ) );
			}
			last = state.done;
		} while ( ! state.finished );
		window.location.reload();
	};

	panel.querySelector( '[data-action="retry"]' )?.addEventListener( 'click', () => run( true ) );

	panel.querySelector( '[data-action="dismiss"]' )?.addEventListener( 'click', async () => {
		await wp.apiFetch( { path: '/wpmovielibrary/v1/migration/dismiss', method: 'POST' } );
		panel.remove();
	} );

	if ( '1' === panel.dataset.running ) {
		run().catch( () => panel.classList.remove( 'is-running' ) );
	}
} );
