/**
 * The movie editor and the user's details in the classic editor's meta boxes
 * (`Admin\Metabox`).
 *
 * The classic form stays the only thing that saves the movie: the editor's
 * unsaved changes are added to it when it is sent, and `Admin\Metabox::save()`
 * writes them. Until then the title, the featured image and the term boxes
 * of the form follow the editor's store, and the store follows the title and
 * the featured image.
 */
import { Notice, Spinner } from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { dispatch, resolveSelect, select, subscribe } from '@wordpress/data';
import domReady from '@wordpress/dom-ready';
import { createRoot } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __, _x } from '@wordpress/i18n';

import MovieEditor from './editor';
import MyDetails from './editor/my-details';
import { TAXONOMIES } from './editor/settings';
import './editor.css';

const MOVIE = [ 'postType', 'movie' ];

const same = ( a, b ) => JSON.stringify( a ) === JSON.stringify( b );

/**
 * Keep the post title and the store's title equal.
 *
 * @param {number} postId Movie id.
 */
function syncTitle( postId ) {
	const input = document.getElementById( 'title' );
	if ( ! input ) {
		return;
	}
	const edit = () =>
		dispatch( coreStore ).editEntityRecord( ...MOVIE, postId, {
			title: input.value,
		} );

	// The form's title wins: the user may have typed it already, and a new
	// movie is stored as "Auto Draft".
	edit();
	input.addEventListener( 'input', edit );

	let last = input.value;
	subscribe( () => {
		const title = select( coreStore ).getEditedEntityRecord(
			...MOVIE,
			postId
		)?.title;
		if ( 'string' !== typeof title || title === last ) {
			return;
		}
		last = title;
		if ( input.value !== title ) {
			input.value = title;
			// Core's placeholder, drawn over the field.
			document
				.getElementById( 'title-prompt-text' )
				?.classList.toggle( 'screen-reader-text', !! title );
		}
	}, coreStore );
}

/**
 * Keep the "Featured image" box and the store's poster equal.
 *
 * @param {number} postId Movie id.
 */
function syncPoster( postId ) {
	const box = document.querySelector( '#postimagediv .inside' );
	if ( ! box ) {
		return;
	}
	// The field holds -1 without an image.
	const shown = () =>
		Math.max(
			0,
			Number( box.querySelector( '#_thumbnail_id' )?.value ) || 0
		);
	const stored = () =>
		Number(
			select( coreStore ).getEditedEntityRecord( ...MOVIE, postId )
				?.featured_media
		) || 0;

	let last = stored();
	subscribe( () => {
		const id = stored();
		if ( id === last ) {
			return;
		}
		last = id;
		if ( id !== shown() ) {
			// Core draws the box again.
			window.wp?.media?.featuredImage?.set( id || -1 );
		}
	}, coreStore );

	// Core replaces the content of the box when an image is set or removed.
	new window.MutationObserver( () => {
		const id = shown();
		if ( id !== stored() ) {
			last = id;
			dispatch( coreStore ).editEntityRecord( ...MOVIE, postId, {
				featured_media: id,
			} );
		}
	} ).observe( box, { childList: true } );
}

/**
 * Bring what the editor does to the terms of a taxonomy (import, cast) to
 * its box. Only additions and removals are applied: terms the user added or
 * removed in the box are kept.
 *
 * @param {number} postId   Movie id.
 * @param {Object} taxonomy Taxonomy `name` and REST base (`rest`).
 * @return {?{name: string, isTouched: function(): boolean}} Name of the form
 *         field, and whether the user changed the box.
 */
function syncTerms( postId, taxonomy ) {
	const field = document.getElementById( `tax-input-${ taxonomy.name }` );
	const box = field?.closest( '.tagsdiv' );
	if ( ! box ) {
		return null;
	}
	// Core's own string: the box splits its field on it.

	const comma = _x( ',', 'tag delimiter' ) || ',';
	const split = ( value ) =>
		value
			.split( comma )
			.map( ( name ) => name.trim() )
			.filter( Boolean );

	let synced = split( field.value );
	const isTouched = () => ! same( split( field.value ), synced );

	let last = null;
	subscribe( () => {
		const ids = select( coreStore ).getEditedEntityRecord(
			...MOVIE,
			postId
		)?.[ taxonomy.rest ];
		if ( ! Array.isArray( ids ) ) {
			return;
		}
		// The same query as the editor's, so the same request.
		const terms = ids.length
			? select( coreStore ).getEntityRecords( 'taxonomy', taxonomy.name, {
					include: ids,
					per_page: 100,
					context: 'view',
				} )
			: [];
		if ( ! terms || ( ids === last?.ids && terms === last?.terms ) ) {
			return;
		}
		last = { ids, terms };

		const names = ids
			.map( ( id ) => terms.find( ( term ) => term.id === id )?.name )
			.filter( Boolean );
		if ( names.length < ids.length ) {
			return;
		}
		const next = split( names.map( decodeEntities ).join( comma ) );
		const added = next.filter( ( name ) => ! synced.includes( name ) );
		const removed = synced.filter( ( name ) => ! next.includes( name ) );
		if ( ! added.length && ! removed.length ) {
			return;
		}

		const current = split( field.value );
		const value = isTouched()
			? [
					...current.filter( ( name ) => ! removed.includes( name ) ),
					...added.filter( ( name ) => ! current.includes( name ) ),
				]
			: next;
		synced = next;
		field.value = value.join( comma );
		window.tagBox?.quickClicks( box );
	}, coreStore );

	return { name: field.name, isTouched };
}

/**
 * Unsaved changes of the editor, for `Admin\Metabox::save()`. Only what
 * changed: a value the editor did not touch is never written back.
 *
 * @param {number} postId Movie id.
 * @return {{meta: Object, terms: Object}} Meta by key, term ids by taxonomy key.
 */
function changes( postId ) {
	const store = select( coreStore );
	const saved = store.getEntityRecord( ...MOVIE, postId ) || {};
	const edits = store.getEntityRecordEdits( ...MOVIE, postId ) || {};
	const meta = Object.fromEntries(
		Object.entries( edits.meta || {} ).filter(
			( [ key, value ] ) => ! same( value, saved.meta?.[ key ] )
		)
	);
	const terms = Object.fromEntries(
		Object.entries( TAXONOMIES )
			.filter( ( [ , { rest } ] ) => Array.isArray( edits[ rest ] ) )
			.map( ( [ key, { rest } ] ) => [ key, edits[ rest ] ] )
	);
	return { meta, terms };
}

/**
 * Send the editor's changes with the form.
 *
 * @param {HTMLFormElement} form   The classic editor's form.
 * @param {number}          postId Movie id.
 * @param {Object}          boxes  Synced term boxes by taxonomy key.
 */
function sendWithForm( form, postId, boxes ) {
	// Fired however the form is sent (buttons, preview), after core flushed
	// the terms being typed into their fields.
	form.addEventListener( 'formdata', ( { formData } ) => {
		const { meta, terms } = changes( postId );

		/*
		 * A box the user changed is sent as core does, with the editor's
		 * changes in it. The others are not: their term names would replace
		 * the terms by name, which breaks names holding a comma and
		 * homonyms. The editor's changes go by id.
		 */
		for ( const [ key, box ] of Object.entries( boxes ) ) {
			if ( ! formData.has( box.name ) ) {
				continue;
			}
			if ( box.isTouched() ) {
				delete terms[ key ];
			} else {
				formData.delete( box.name );
			}
		}

		const poster = select( coreStore ).getEntityRecordEdits(
			...MOVIE,
			postId
		)?.featured_media;
		if ( undefined !== poster ) {
			// The box may still be loading the image.
			formData.set( '_thumbnail_id', String( poster || -1 ) );
		}

		formData.set(
			'wpmovielibrary_movie',
			JSON.stringify( { meta, terms } )
		);
	} );

	let leaving = false;
	form.addEventListener( 'submit', ( event ) => {
		leaving = ! event.defaultPrevented;
	} );
	window.addEventListener( 'beforeunload', ( event ) => {
		const { meta, terms } = changes( postId );
		if (
			! leaving &&
			( Object.keys( meta ).length || Object.keys( terms ).length )
		) {
			event.preventDefault();
		}
	} );
}

/**
 * Hold the form while the editor writes the movie through the plugin's
 * routes.
 *
 * @param {HTMLFormElement} form The classic editor's form.
 * @return {function(boolean): void} Lock or unlock. Locks add up: the form is
 *         released when every one is.
 */
function saveLock( form ) {
	const BUTTONS = '#publish, #save-post, #post-preview';
	let locks = 0;
	const hold = ( event ) => {
		if ( locks ) {
			event.preventDefault();
			event.stopImmediatePropagation();
		}
	};

	// Capture, on the document: before core's own handlers. The autosave
	// enables the buttons again, so disabling them is not enough.
	document.addEventListener(
		'submit',
		( event ) => event.target === form && hold( event ),
		true
	);
	document.addEventListener(
		'click',
		( event ) => event.target.closest?.( BUTTONS ) && hold( event ),
		true
	);

	return ( lock ) => {
		locks = Math.max( 0, locks + ( lock ? 1 : -1 ) );
		document.querySelectorAll( BUTTONS ).forEach( ( button ) => {
			button.classList.toggle( 'disabled', locks > 0 );
			button.setAttribute( 'aria-disabled', String( locks > 0 ) );
		} );
	};
}

domReady( async () => {
	const container = document.getElementById( 'wpmovielibrary-movie-metabox' );
	const form = document.getElementById( 'post' );
	const postId = Number( container?.dataset.postId );
	if ( ! postId || ! form ) {
		return;
	}

	const details = document.getElementById( 'wpmovielibrary-details-metabox' );

	// Enter in a field of the editor must not send the form around it. On the
	// parents: the components must see the event first, a token field ignores
	// a prevented one.
	for ( const element of [ container, details ] ) {
		element?.parentElement.addEventListener( 'keydown', ( event ) => {
			if ( 'Enter' === event.key && 'INPUT' === event.target.tagName ) {
				event.preventDefault();
			}
		} );
	}

	const root = createRoot( container );
	root.render( <Spinner /> );

	let movie = null;
	try {
		movie = await resolveSelect( coreStore ).getEntityRecord(
			...MOVIE,
			postId
		);
	} catch {}
	if ( ! movie ) {
		root.render(
			<Notice status="error" isDismissible={ false }>
				{ __(
					'The movie could not be loaded from the REST API. Reload the page to try again.',
					'wpmovielibrary'
				) }
			</Notice>
		);
		return;
	}

	syncTitle( postId );
	syncPoster( postId );
	const boxes = {};
	for ( const [ key, taxonomy ] of Object.entries( TAXONOMIES ) ) {
		const box = syncTerms( postId, taxonomy );
		if ( box ) {
			boxes[ key ] = box;
		}
	}
	sendWithForm( form, postId, boxes );

	const lock = saveLock( form );
	root.render( <MovieEditor postId={ postId } onBusy={ lock } /> );
	if ( details ) {
		createRoot( details ).render(
			<MyDetails postId={ postId } onBusy={ lock } />
		);
	}
} );
