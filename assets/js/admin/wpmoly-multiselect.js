/**
 * WPMovieLibrary multiple select enhancement.
 *
 * Turns a <select multiple class="wpmoly-multiselect"> into a list of
 * removable tags plus a filterable dropdown. With data-sortable="1", tags
 * can be reordered by drag and drop or with Alt + Left/Right.
 *
 * The original <select> stays in the form and holds the value: selected
 * <option> elements are kept first, in tag order, so the submitted order
 * is the displayed order.
 *
 * Replaces the select2 library bundled with ReduxFramework.
 *
 * @since    2.1.5
 */
( function( window, document ) {

	'use strict';

	var wpmoly = window.wpmoly = window.wpmoly || {};

	var i18n = window.wpmoly_multiselect_l10n || {
		remove: 'Remove',
		empty: 'No matching item',
	};

	var counter = 0;

	/**
	 * Enhance a single select element.
	 *
	 * @param {HTMLSelectElement} select
	 */
	function enhance( select ) {

		if ( ! select || ! select.multiple || select.dataset.wpmolyEnhanced ) {
			return;
		}

		select.dataset.wpmolyEnhanced = '1';
		counter++;

		var sortable = '1' === select.dataset.sortable,
		    listId   = 'wpmoly-multiselect-list-' + counter,
		    dragged  = null;

		var wrap = document.createElement( 'div' );
		wrap.className = 'wpmoly-multiselect-wrap' + ( sortable ? ' is-sortable' : '' );

		var tags = document.createElement( 'ul' );
		tags.className = 'wpmoly-multiselect-tags';

		var search = document.createElement( 'input' );
		search.type = 'text';
		search.className = 'wpmoly-multiselect-search';
		search.placeholder = select.dataset.placeholder || '';
		search.setAttribute( 'role', 'combobox' );
		search.setAttribute( 'aria-expanded', 'false' );
		search.setAttribute( 'aria-controls', listId );
		search.setAttribute( 'aria-autocomplete', 'list' );
		if ( select.id ) {
			// Keep <label for="…"> working
			search.id = select.id + '-search';
			var label = document.querySelector( 'label[for="' + select.id + '"]' );
			if ( label ) {
				label.htmlFor = search.id;
			}
		}

		var dropdown = document.createElement( 'ul' );
		dropdown.className = 'wpmoly-multiselect-dropdown';
		dropdown.id = listId;
		dropdown.setAttribute( 'role', 'listbox' );
		dropdown.hidden = true;

		wrap.appendChild( tags );
		wrap.appendChild( search );
		wrap.appendChild( dropdown );
		select.parentNode.insertBefore( wrap, select.nextSibling );
		select.hidden = true;
		select.setAttribute( 'aria-hidden', 'true' );
		select.tabIndex = -1;

		/**
		 * Selected options, in DOM order.
		 *
		 * @return {HTMLOptionElement[]}
		 */
		function selected() {
			return Array.prototype.filter.call( select.options, function( option ) {
				return option.selected && '' !== option.value;
			} );
		}

		/**
		 * Move selected options first, in the given order.
		 *
		 * @param {HTMLOptionElement[]} order
		 */
		function reorder( order ) {
			// Insert from last to first at the top of the list
			order.slice().reverse().forEach( function( option ) {
				select.insertBefore( option, select.firstChild );
			} );
		}

		function changed() {
			select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}

		function renderTags() {

			tags.innerHTML = '';

			selected().forEach( function( option ) {

				var tag = document.createElement( 'li' );
				tag.className = 'wpmoly-multiselect-tag';
				tag.dataset.value = option.value;
				tag.tabIndex = 0;
				tag.draggable = sortable;
				tag.textContent = option.textContent;

				var remove = document.createElement( 'button' );
				remove.type = 'button';
				remove.className = 'wpmoly-multiselect-remove';
				remove.setAttribute( 'aria-label', i18n.remove + ' ' + option.textContent );
				remove.textContent = '×';
				remove.addEventListener( 'click', function() {
					option.selected = false;
					renderTags();
					changed();
					search.focus();
				} );

				tag.appendChild( remove );
				tags.appendChild( tag );
			} );
		}

		function renderDropdown() {

			var term  = search.value.trim().toLowerCase(),
			    count = 0;

			dropdown.innerHTML = '';

			Array.prototype.forEach.call( select.options, function( option ) {

				if ( option.selected || '' === option.value ) {
					return;
				}

				if ( term && -1 === option.textContent.toLowerCase().indexOf( term ) ) {
					return;
				}

				var item = document.createElement( 'li' );
				item.setAttribute( 'role', 'option' );
				item.id = listId + '-' + count;
				item.dataset.value = option.value;
				item.textContent = option.textContent;
				item.addEventListener( 'mousedown', function( event ) {
					// Keep focus in the search field
					event.preventDefault();
					pick( option );
				} );

				dropdown.appendChild( item );
				count++;
			} );

			if ( ! count ) {
				var empty = document.createElement( 'li' );
				empty.className = 'wpmoly-multiselect-empty';
				empty.textContent = i18n.empty;
				dropdown.appendChild( empty );
			}

			setActive( dropdown.querySelector( '[role="option"]' ) );
		}

		function setActive( item ) {
			Array.prototype.forEach.call( dropdown.querySelectorAll( '.is-active' ), function( active ) {
				active.classList.remove( 'is-active' );
			} );
			if ( item ) {
				item.classList.add( 'is-active' );
				search.setAttribute( 'aria-activedescendant', item.id );
				item.scrollIntoView( { block: 'nearest' } );
			} else {
				search.removeAttribute( 'aria-activedescendant' );
			}
		}

		function open() {
			renderDropdown();
			dropdown.hidden = false;
			search.setAttribute( 'aria-expanded', 'true' );
		}

		function close() {
			dropdown.hidden = true;
			search.setAttribute( 'aria-expanded', 'false' );
			search.removeAttribute( 'aria-activedescendant' );
		}

		function pick( option ) {
			var order = selected();
			option.selected = true;
			order.push( option );
			reorder( order );
			search.value = '';
			renderTags();
			renderDropdown();
			changed();
		}

		function syncFromTags() {
			var order = Array.prototype.map.call( tags.children, function( tag ) {
				return Array.prototype.find.call( select.options, function( option ) {
					return option.value === tag.dataset.value;
				} );
			} ).filter( Boolean );
			reorder( order );
			changed();
		}

		search.addEventListener( 'focus', open );
		search.addEventListener( 'input', open );
		search.addEventListener( 'blur', close );

		search.addEventListener( 'keydown', function( event ) {

			var active = dropdown.querySelector( '.is-active' );

			if ( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
				event.preventDefault();
				if ( dropdown.hidden ) {
					open();
					return;
				}
				var items = Array.prototype.slice.call( dropdown.querySelectorAll( '[role="option"]' ) ),
				    index = items.indexOf( active ) + ( 'ArrowDown' === event.key ? 1 : -1 );
				setActive( items[ Math.max( 0, Math.min( items.length - 1, index ) ) ] );
			} else if ( 'Enter' === event.key ) {
				// Never submit the settings form from here
				event.preventDefault();
				if ( active ) {
					var option = Array.prototype.find.call( select.options, function( o ) {
						return o.value === active.dataset.value;
					} );
					if ( option ) {
						pick( option );
					}
				}
			} else if ( 'Escape' === event.key ) {
				close();
			} else if ( 'Backspace' === event.key && '' === search.value ) {
				var last = selected().pop();
				if ( last ) {
					last.selected = false;
					renderTags();
					renderDropdown();
					changed();
				}
			}
		} );

		// Keyboard: Delete removes a tag, Alt + arrows move it
		tags.addEventListener( 'keydown', function( event ) {

			var tag = event.target.closest( '.wpmoly-multiselect-tag' );
			if ( ! tag ) {
				return;
			}

			if ( 'Delete' === event.key || 'Backspace' === event.key ) {
				event.preventDefault();
				tag.querySelector( '.wpmoly-multiselect-remove' ).click();
				return;
			}

			if ( ! sortable || ! event.altKey ) {
				return;
			}

			if ( 'ArrowLeft' === event.key || 'ArrowUp' === event.key ) {
				event.preventDefault();
				if ( tag.previousElementSibling ) {
					tags.insertBefore( tag, tag.previousElementSibling );
				}
			} else if ( 'ArrowRight' === event.key || 'ArrowDown' === event.key ) {
				event.preventDefault();
				if ( tag.nextElementSibling ) {
					tags.insertBefore( tag.nextElementSibling, tag );
				}
			} else {
				return;
			}

			syncFromTags();
			tag.focus();
		} );

		// Click on the empty area opens the dropdown
		wrap.addEventListener( 'click', function( event ) {
			if ( event.target === wrap || event.target === tags ) {
				search.focus();
			}
		} );

		if ( sortable ) {

			tags.addEventListener( 'dragstart', function( event ) {
				dragged = event.target.closest( '.wpmoly-multiselect-tag' );
				if ( dragged ) {
					dragged.classList.add( 'is-dragging' );
					event.dataTransfer.effectAllowed = 'move';
					event.dataTransfer.setData( 'text/plain', dragged.dataset.value );
				}
			} );

			tags.addEventListener( 'dragover', function( event ) {
				if ( ! dragged ) {
					return;
				}
				event.preventDefault();
				var target = event.target.closest( '.wpmoly-multiselect-tag' );
				if ( ! target || target === dragged ) {
					return;
				}
				var rect  = target.getBoundingClientRect(),
				    after = ( event.clientX - rect.left ) > rect.width / 2;
				tags.insertBefore( dragged, after ? target.nextSibling : target );
			} );

			tags.addEventListener( 'dragend', function() {
				if ( dragged ) {
					dragged.classList.remove( 'is-dragging' );
					dragged = null;
					syncFromTags();
				}
			} );
		}

		// Keep tags in sync if something else changes the select
		select.addEventListener( 'wpmoly:refresh', renderTags );

		renderTags();
	}

	/**
	 * Enhance all matching selects within a container.
	 *
	 * @param {Element|Document} [context]
	 */
	function init( context ) {
		Array.prototype.forEach.call( ( context || document ).querySelectorAll( 'select.wpmoly-multiselect[multiple]' ), enhance );
	}

	wpmoly.multiselect = {
		init: init,
		enhance: enhance,
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function() {
			init();
		} );
	} else {
		init();
	}

} )( window, document );
