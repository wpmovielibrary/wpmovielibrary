/**
 * Movie card themes: tabs and "show details" toggles.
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

		card.classList.add( 'is-enhanced' );
	}

	document.querySelectorAll( '[data-wpmovielibrary-card]' ).forEach( setup );
} )();
