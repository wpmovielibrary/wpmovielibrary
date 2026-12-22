/**
 * Movie images: opens the links of a gallery in a lightbox.
 *
 * A native <dialog> (top layer, focus, Escape, back gesture) around a list
 * scrolled by CSS scroll snapping (swipe, trackpad). Without JavaScript, or
 * opened in a new tab, the links lead to the image files.
 */
( function () {
	'use strict';

	const labels = window.wpmovielibraryGallery || {};
	const ICONS = {
		close: 'M6 6l12 12M18 6L6 18',
		previous: 'M15 5l-7 7 7 7',
		next: 'M9 5l7 7-7 7',
	};

	let dialog = null;
	let track = null;
	let counter = null;
	let buttons = {};
	let current = 0;
	let observer = null;

	/**
	 * Go to an image.
	 *
	 * @param {number}  index  Position, kept within the list.
	 * @param {boolean} direct Jump instead of scrolling.
	 */
	function go( index, direct ) {
		current = Math.min( Math.max( index, 0 ), track.children.length - 1 );
		track.children[ current ].scrollIntoView( {
			behavior: direct ? 'instant' : 'auto',
			block: 'nearest',
			inline: 'center',
		} );
		update();
	}

	function update() {
		const total = track.children.length;
		counter.textContent = `${ current + 1 } / ${ total }`;
		// Not `disabled`: the button would lose the focus.
		buttons.previous.setAttribute( 'aria-disabled', 0 === current );
		buttons.next.setAttribute( 'aria-disabled', total - 1 === current );
		dialog.classList.toggle( 'is-single', 1 === total );
	}

	function button( name, onClick ) {
		const element = document.createElement( 'button' );
		element.type = 'button';
		element.className = `wpmovielibrary-lightbox-button is-${ name }`;
		element.setAttribute( 'aria-label', labels[ name ] || name );
		element.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="${ ICONS[ name ] }"/></svg>`;
		element.addEventListener( 'click', onClick );
		return element;
	}

	function build() {
		dialog = document.createElement( 'dialog' );
		dialog.className = 'wpmovielibrary-lightbox';
		dialog.setAttribute( 'aria-label', labels.title || 'Images' );

		track = document.createElement( 'ul' );
		track.className = 'wpmovielibrary-lightbox-track';
		counter = document.createElement( 'p' );
		counter.className = 'wpmovielibrary-lightbox-counter';
		counter.setAttribute( 'role', 'status' );
		buttons = {
			close: button( 'close', () => dialog.close() ),
			previous: button( 'previous', () => go( current - 1 ) ),
			next: button( 'next', () => go( current + 1 ) ),
		};
		buttons.close.autofocus = true;
		dialog.append(
			buttons.close,
			buttons.previous,
			track,
			buttons.next,
			counter
		);

		// Around the image.
		track.addEventListener( 'click', ( event ) => {
			if ( 'IMG' !== event.target.tagName ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'keydown', ( event ) => {
			const forward =
				'rtl' === window.getComputedStyle( track ).direction ? -1 : 1;
			const targets = {
				ArrowRight: current + forward,
				ArrowLeft: current - forward,
				Home: 0,
				End: track.children.length - 1,
			};
			if ( event.key in targets ) {
				event.preventDefault();
				go( targets[ event.key ] );
			}
		} );
		dialog.addEventListener( 'close', () => {
			observer.disconnect();
			track.replaceChildren();
		} );
		document.body.append( dialog );
	}

	function slide( link ) {
		const { width, height, srcset } = link.dataset;
		const image = document.createElement( 'img' );
		image.loading = 'lazy';
		image.alt = link.querySelector( 'img' )?.alt || '';
		if ( width && height ) {
			image.width = width;
			image.height = height;
		}
		if ( srcset ) {
			const ratio = width / height || 1;
			image.sizes = `min(100vw, ${ Math.round( ratio * 100 ) }vh)`;
			image.srcset = srcset;
		}
		image.src = link.href;

		const item = document.createElement( 'li' );
		item.append( image );
		return item;
	}

	function open( link ) {
		const gallery =
			link.closest( '[data-wpmovielibrary-card]' ) ||
			link.closest( '.wpmovielibrary-images' );
		const links = Array.from(
			gallery.querySelectorAll( 'a[data-wpmovielibrary-image]' )
		);

		if ( ! dialog ) {
			build();
		}
		track.replaceChildren( ...links.map( slide ) );
		dialog.showModal();
		go( links.indexOf( link ), true );

		// Follow swipes and scrolls.
		observer = new window.IntersectionObserver(
			( entries ) => {
				const entry = entries.find( ( item ) => item.isIntersecting );
				if ( entry ) {
					current = Array.from( track.children ).indexOf(
						entry.target
					);
					update();
				}
			},
			{ root: track, threshold: 0.6 }
		);
		Array.from( track.children ).forEach( ( item ) =>
			observer.observe( item )
		);
	}

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest?.( 'a[data-wpmovielibrary-image]' );
		if (
			! link ||
			event.defaultPrevented ||
			event.ctrlKey ||
			event.metaKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}
		event.preventDefault();
		open( link );
	} );
} )();
