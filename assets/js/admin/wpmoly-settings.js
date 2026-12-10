/**
 * WPMovieLibrary settings panel.
 *
 * Plain JavaScript, no dependency: section navigation, conditional fields
 * ('required'), sorters, sliders, confirmations and unsaved changes
 * warning. Replaces the ReduxFramework panel scripts.
 *
 * @since    2.1.5
 */
( function( window, document ) {

	'use strict';

	var form = document.getElementById( 'wpmoly-settings-form' );
	if ( ! form ) {
		return;
	}

	var current = document.getElementById( 'wpmoly-settings-current' ),
	    dirty   = false,
	    storage = 'wpmoly-settings-section';

	/* * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
	 * Sections
	 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

	function showSection( index, focus ) {

		var section = document.getElementById( 'wpmoly-settings-section-' + index );
		if ( ! section ) {
			return;
		}

		Array.prototype.forEach.call( form.querySelectorAll( '.wpmoly-settings-section' ), function( s ) {
			s.hidden = ( s !== section );
		} );

		Array.prototype.forEach.call( form.querySelectorAll( '.wpmoly-settings-menu li' ), function( li ) {
			li.classList.remove( 'active' );
		} );

		Array.prototype.forEach.call( form.querySelectorAll( '.wpmoly-settings-menu a' ), function( link ) {
			if ( link.dataset.section === String( index ) ) {
				link.setAttribute( 'aria-current', 'page' );
				// Highlight the item and its parent
				var li = link.closest( 'li' );
				while ( li ) {
					li.classList.add( 'active' );
					li = li.parentNode.closest( 'li' );
				}
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );

		current.value = index;

		try {
			window.sessionStorage.setItem( storage, index );
		} catch ( e ) {}

		// Keep the URL in sync so that a reload lands on the same section
		if ( window.history && window.history.replaceState ) {
			var url = new URL( window.location.href );
			url.searchParams.set( 'section', index );
			url.searchParams.delete( 'wpmoly-settings' );
			url.hash = '';
			window.history.replaceState( null, '', url.toString() );
		}

		if ( focus ) {
			var heading = section.querySelector( 'h2' );
			if ( heading ) {
				heading.tabIndex = -1;
				heading.focus();
			}
		}
	}

	form.querySelector( '.wpmoly-settings-menu' ).addEventListener( 'click', function( event ) {
		var link = event.target.closest( 'a[data-section]' );
		if ( link ) {
			event.preventDefault();
			showSection( link.dataset.section, true );
		}
	} );

	/* * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
	 * Conditional fields
	 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

	/**
	 * Current value of a field, or undefined if the field is unknown.
	 */
	function getValue( id ) {

		var inputs = form.querySelectorAll( '[name="wpmoly_settings[' + id + ']"]' );
		if ( ! inputs.length ) {
			return undefined;
		}

		if ( 'radio' === inputs[0].type ) {
			var checked = Array.prototype.find.call( inputs, function( input ) {
				return input.checked;
			} );
			return checked ? checked.value : '';
		}

		return inputs[0].value;
	}

	function isHidden( id ) {
		var row = document.getElementById( 'wpmoly-settings-row-' + id );
		return row ? row.classList.contains( 'wpmoly-settings-field-hidden' ) : false;
	}

	function check( condition ) {

		var id       = condition[0],
		    operator = condition[1],
		    expected = String( condition[2] ),
		    value    = getValue( id );

		// A field depending on a hidden field is hidden too
		if ( undefined === value || isHidden( id ) ) {
			return false;
		}

		switch ( operator ) {
			case '=':
			case 'equals':
				return String( value ) === expected;
			case '!=':
			case 'not':
				return String( value ) !== expected;
			default:
				return true;
		}
	}

	function updateRequired() {

		var rows = form.querySelectorAll( '[data-required]' );

		// Several passes so that chained conditions settle
		for ( var pass = 0; pass < 3; pass++ ) {
			Array.prototype.forEach.call( rows, function( row ) {
				var conditions;
				try {
					conditions = JSON.parse( row.dataset.required );
				} catch ( e ) {
					return;
				}
				var visible = conditions.every( check );
				row.classList.toggle( 'wpmoly-settings-field-hidden', ! visible );
			} );
		}
	}

	/* * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
	 * Sorters
	 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

	/**
	 * Update an item's hidden input after it moved to another list.
	 */
	function updateSorterItem( item ) {

		var list   = item.closest( '.wpmoly-settings-sorter-list' ),
		    sorter = item.closest( '.wpmoly-settings-sorter' ),
		    input  = item.querySelector( 'input' );

		if ( list && sorter && input ) {
			input.name = 'wpmoly_settings[' + sorter.id + '][' + list.dataset.group + '][' + item.dataset.key + ']';
		}
	}

	function initSorter( sorter ) {

		var dragged = null;

		sorter.addEventListener( 'dragstart', function( event ) {
			dragged = event.target.closest( 'li' );
			if ( dragged ) {
				dragged.classList.add( 'is-dragging' );
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData( 'text/plain', dragged.dataset.key );
			}
		} );

		sorter.addEventListener( 'dragover', function( event ) {

			if ( ! dragged ) {
				return;
			}

			var list = event.target.closest( '.wpmoly-settings-sorter-list' );
			if ( ! list ) {
				return;
			}

			event.preventDefault();

			var target = event.target.closest( 'li' );
			if ( target && target !== dragged ) {
				var rect  = target.getBoundingClientRect(),
				    after = ( event.clientY - rect.top ) > rect.height / 2;
				list.insertBefore( dragged, after ? target.nextSibling : target );
			} else if ( ! target ) {
				list.appendChild( dragged );
			}
		} );

		sorter.addEventListener( 'dragend', function() {
			if ( dragged ) {
				dragged.classList.remove( 'is-dragging' );
				updateSorterItem( dragged );
				dragged = null;
				setDirty();
			}
		} );

		// Keyboard: Enter/Space switches list, Alt + Up/Down reorders
		sorter.addEventListener( 'keydown', function( event ) {

			var item = event.target.closest( 'li' );
			if ( ! item ) {
				return;
			}

			var list = item.parentNode;

			if ( 'Enter' === event.key || ' ' === event.key ) {
				event.preventDefault();
				var other = sorter.querySelector( '.wpmoly-settings-sorter-list:not([data-group="' + list.dataset.group + '"])' );
				if ( other ) {
					other.appendChild( item );
				}
			} else if ( event.altKey && 'ArrowUp' === event.key ) {
				event.preventDefault();
				if ( item.previousElementSibling ) {
					list.insertBefore( item, item.previousElementSibling );
				}
			} else if ( event.altKey && 'ArrowDown' === event.key ) {
				event.preventDefault();
				if ( item.nextElementSibling ) {
					list.insertBefore( item.nextElementSibling, item );
				}
			} else {
				return;
			}

			updateSorterItem( item );
			item.focus();
			setDirty();
		} );
	}

	/* * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
	 * Sliders
	 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

	function initSlider( slider ) {

		var range  = slider.querySelector( 'input[type="range"]' ),
		    number = slider.querySelector( 'input[type="number"]' );

		range.addEventListener( 'input', function() {
			number.value = range.value;
		} );

		number.addEventListener( 'input', function() {
			range.value = number.value;
		} );
	}

	/* * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
	 * Unsaved changes
	 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

	function setDirty() {
		dirty = true;
		Array.prototype.forEach.call( form.querySelectorAll( '.wpmoly-settings-changed' ), function( notice ) {
			notice.hidden = false;
		} );
	}

	function onChange( event ) {
		if ( event.target.closest( '[data-ignore-changes]' ) ) {
			return;
		}
		setDirty();
		updateRequired();
	}

	form.addEventListener( 'change', onChange );
	form.addEventListener( 'input', onChange );

	window.addEventListener( 'beforeunload', function( event ) {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	/* * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
	 * Buttons
	 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

	var importField  = document.getElementById( 'wpmoly-settings-import' ),
	    importButton = document.getElementById( 'wpmoly-settings-import-button' ),
	    exportField  = document.getElementById( 'wpmoly-settings-export' );

	form.addEventListener( 'submit', function( event ) {

		var button = event.submitter;

		if ( button && button.dataset.confirm && ! window.confirm( button.dataset.confirm ) ) {
			event.preventDefault();
			return;
		}

		if ( button && 'import' === button.value && importField && '' === importField.value.trim() ) {
			event.preventDefault();
			importField.focus();
			return;
		}

		dirty = false;
	} );

	if ( importField && importButton ) {
		importButton.disabled = true;
		importField.addEventListener( 'input', function() {
			importButton.disabled = '' === importField.value.trim();
		} );
	}

	if ( exportField ) {
		exportField.addEventListener( 'focus', function() {
			exportField.select();
		} );
	}

	/* * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
	 * Init
	 * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * */

	Array.prototype.forEach.call( form.querySelectorAll( '.wpmoly-settings-sorter' ), initSorter );
	Array.prototype.forEach.call( form.querySelectorAll( '.wpmoly-settings-slider' ), initSlider );

	updateRequired();

	// No section in the URL: restore the last visited one
	if ( -1 === window.location.search.indexOf( 'section=' ) ) {
		var last = null;
		try {
			last = window.sessionStorage.getItem( storage );
		} catch ( e ) {}
		if ( last ) {
			showSection( last, false );
		}
	}

} )( window, document );
