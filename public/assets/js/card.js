/**
 * Movie cards: tabs, "show details" toggles and backdrop slideshow.
 *
 * Without JavaScript every panel and detail stays visible; this script hides
 * them behind the tabs and toggles the card templates mark.
 */
( function () {
	'use strict';

	/**
	 * Select a tab and show its panel.
	 *
	 * @param {HTMLElement[]} tabs  Tab buttons.
	 * @param {HTMLElement}   tab   Tab to select.
	 * @param {boolean}       focus Move the focus to the tab.
	 */
	function select( tabs, tab, focus ) {
		tabs.forEach( ( item ) => {
			const selected = item === tab;
			const panel = document.getElementById(
				item.getAttribute( 'aria-controls' )
			);
			item.setAttribute( 'aria-selected', selected ? 'true' : 'false' );
			item.tabIndex = selected ? 0 : -1;
			if ( panel ) {
				panel.hidden = ! selected;
				// Keyboard users reach the panel right after the tabs.
				panel.tabIndex = 0;
			}
		} );
		if ( focus ) {
			tab.focus();
		}
	}

	// Milliseconds an image stays.
	const DELAY = 7000;

	/**
	 * Show the backdrops in turn: the movie's own first, the others loaded
	 * one at a time, right before they are shown. Never by itself for
	 * visitors who asked for less motion, and never out of view.
	 *
	 * @param {HTMLTemplateElement} template The other backdrops.
	 */
	function slideshow( template ) {
		if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}

		const labels = window.wpmovielibraryCard || {};
		const box = template.parentElement;
		const waiting = Array.from( template.content.children );
		const slides = [ box.querySelector( 'img' ) ];
		let index = 0;
		let timer = 0;
		let playing = true;
		let visible = false;

		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'wpmovielibrary-slideshow-button';
		button.innerHTML =
			'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path class="is-pause" d="M7 5h4v14H7zM13 5h4v14h-4z"/><path class="is-play" d="M8 5l11 7-11 7z"/></svg>';

		const schedule = () => {
			window.clearTimeout( timer );
			if ( playing && visible && ! document.hidden ) {
				timer = window.setTimeout( advance, DELAY );
			}
		};

		const advance = async () => {
			if ( waiting.length ) {
				const image = document.importNode( waiting.shift(), true );
				box.append( image );
				try {
					await image.decode();
					slides.push( image );
				} catch {
					image.remove();
				}
			}
			const next = ( index + 1 ) % slides.length;
			// Paused or scrolled away while the image was loading.
			if ( playing && visible && next !== index ) {
				slides.forEach( ( slide, position ) => {
					slide.classList.toggle( 'is-previous', position === index );
					slide.classList.toggle( 'is-active', position === next );
				} );
				index = next;
			}
			schedule();
		};

		const label = () => {
			button.setAttribute(
				'aria-label',
				( playing ? labels.pause : labels.play ) || ''
			);
			button.classList.toggle( 'is-paused', ! playing );
		};

		button.addEventListener( 'click', () => {
			playing = ! playing;
			label();
			schedule();
		} );
		document.addEventListener( 'visibilitychange', schedule );
		new window.IntersectionObserver( ( entries ) => {
			visible = entries[ entries.length - 1 ].isIntersecting;
			schedule();
		} ).observe( box );

		slides[ 0 ].classList.add( 'is-active' );
		box.classList.add( 'is-slideshow' );
		label();
		// Beside the images: they are hidden from screen readers.
		box.after( button );
	}

	/**
	 * Wire one card.
	 *
	 * @param {HTMLElement} card Card element.
	 */
	function setup( card ) {
		const menu = card.querySelector( '[data-wpmovielibrary-tabs]' );
		if ( menu ) {
			const tabs = Array.from( menu.querySelectorAll( '[role="tab"]' ) );
			menu.hidden = false;
			select( tabs, tabs[ 0 ], false );
			tabs.forEach( ( tab, index ) => {
				tab.addEventListener( 'click', () =>
					select( tabs, tab, false )
				);
				tab.addEventListener( 'keydown', ( event ) => {
					const keys = {
						ArrowRight: index + 1,
						ArrowLeft: index - 1,
						Home: 0,
						End: tabs.length - 1,
					};
					if ( ! ( event.key in keys ) ) {
						return;
					}
					event.preventDefault();
					const next =
						( keys[ event.key ] + tabs.length ) % tabs.length;
					select( tabs, tabs[ next ], true );
				} );
			} );
		}

		card.querySelectorAll( '[data-wpmovielibrary-toggle]' ).forEach(
			( toggle ) => {
				const target = document.getElementById(
					toggle.getAttribute( 'aria-controls' )
				);
				if ( ! target ) {
					return;
				}
				const label = toggle.querySelector(
					'[data-wpmovielibrary-toggle-label]'
				);
				const set = ( expanded ) => {
					toggle.setAttribute(
						'aria-expanded',
						expanded ? 'true' : 'false'
					);
					target.classList.toggle( 'is-collapsed', ! expanded );
					if ( label ) {
						label.textContent = expanded
							? label.dataset.less
							: label.dataset.more;
					}
				};
				toggle.hidden = false;
				set( false );
				toggle.addEventListener( 'click', () =>
					set( 'true' !== toggle.getAttribute( 'aria-expanded' ) )
				);
				// A link cut off by the collapsed box can still take the
				// focus: show everything then, so the focus stays visible.
				target.addEventListener( 'focusin', () => {
					if ( target.classList.contains( 'is-collapsed' ) ) {
						set( true );
					}
				} );
			}
		);

		const slides = card.querySelector( '[data-wpmovielibrary-slides]' );
		if ( slides ) {
			slideshow( slides );
		}

		card.classList.add( 'is-enhanced' );
	}

	document.querySelectorAll( '[data-wpmovielibrary-card]' ).forEach( setup );
} )();
