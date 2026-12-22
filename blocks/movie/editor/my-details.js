/**
 * The user's own details about a movie: rating, status, media, format,
 * language, subtitles. Mounted in several places at once (classic meta box,
 * movie and block inspectors): it holds no value, everything is in the
 * edited record.
 */
import { FormTokenField, Notice, SelectControl } from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useDispatch, useRegistry, useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import Rating from './rating';
import { TAXONOMIES } from './settings';
import { useMeta, useTerms } from './use-movie';

const EMPTY = [];

const lower = ( name ) => name.toLowerCase();

// Every term of a taxonomy, up to 100: details have short lists.
function useChoices( taxonomy ) {
	return useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords( 'taxonomy', taxonomy.name, {
				per_page: 100,
				context: 'view',
			} ) || EMPTY,
		[ taxonomy.name ]
	);
}

// A movie has one status.
function Single( { postId, id, taxonomy } ) {
	const { ids, setIds } = useTerms( postId, id );
	const choices = useChoices( taxonomy );

	return (
		<SelectControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ taxonomy.singular }
			value={ ids[ 0 ] || '' }
			options={ [
				{ value: '', label: '—' },
				...choices.map( ( term ) => ( {
					value: term.id,
					label: decodeEntities( term.name ),
				} ) ),
			] }
			onChange={ ( value ) => setIds( value ? [ Number( value ) ] : [] ) }
			disabled={ ! taxonomy.assign }
		/>
	);
}

function Multiple( { postId, id, taxonomy, onBusy } ) {
	const { ids, terms, setIds } = useTerms( postId, id );
	const choices = useChoices( taxonomy );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const { saveEntityRecord } = useDispatch( coreStore );
	const registry = useRegistry();

	const known = [ ...terms, ...choices ];
	const find = ( name ) =>
		known.find(
			( term ) => lower( decodeEntities( term.name ) ) === lower( name )
		);
	// Terms being loaded have no name yet: changing the list would lose them.
	const loading = terms.length < ids.length;

	const change = async ( names ) => {
		setError( '' );
		const created = names.filter( ( name ) => ! find( name ) );
		const next = names.map( ( name ) => find( name )?.id );
		if ( ! created.length ) {
			setIds( [ ...new Set( next ) ] );
			return;
		}

		setBusy( true );
		onBusy?.( true );
		try {
			for ( const name of created ) {
				try {
					const term = await saveEntityRecord(
						'taxonomy',
						taxonomy.name,
						{ name },
						{ throwOnError: true }
					);
					next[ names.indexOf( name ) ] = term.id;
				} catch ( failure ) {
					// A term beyond the first 100.
					if ( 'term_exists' !== failure.code ) {
						throw failure;
					}
					next[ names.indexOf( name ) ] = failure.data.term_id;
				}
			}
			// The movie may have been loaded again meanwhile (import): only
			// apply this change to its current terms.
			const current =
				registry
					.select( coreStore )
					.getEditedEntityRecord( 'postType', 'movie', postId )?.[
					taxonomy.rest
				] || ids;
			setIds( [
				...new Set( [
					...current.filter(
						( term ) =>
							! ids.includes( term ) || next.includes( term )
					),
					...next,
				] ),
			] );
		} catch ( failure ) {
			setError( failure.message );
		} finally {
			setBusy( false );
			onBusy?.( false );
		}
	};

	return (
		<div>
			<FormTokenField
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				__experimentalExpandOnFocus
				// "Fren" + Enter is French, not a new language.
				__experimentalAutoSelectFirstMatch
				__experimentalShowHowTo={ false }
				label={ taxonomy.label }
				value={ terms.map( ( term ) => decodeEntities( term.name ) ) }
				suggestions={ choices.map( ( term ) =>
					decodeEntities( term.name )
				) }
				maxSuggestions={ 100 }
				onChange={ change }
				disabled={ ! taxonomy.assign || busy || loading }
			/>
			{ error ? (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) : null }
		</div>
	);
}

/**
 * @param {Object}                   props
 * @param {number}                   props.postId Movie id.
 * @param {function(boolean): void=} props.onBusy Called with true while a
 *                                                term is created, false after: the movie
 *                                                must not be saved without it.
 */
export default function MyDetails( { postId, onBusy } ) {
	const [ meta, setMeta ] = useMeta( postId );

	return (
		<div className="wpmovielibrary-my-details">
			<Rating
				value={ meta.rating }
				onChange={ ( rating ) => setMeta( { rating } ) }
			/>
			{ [ 'status', 'media', 'format', 'language', 'subtitles' ]
				.filter( ( key ) => TAXONOMIES[ key ] )
				.map( ( key ) => {
					const Field = 'status' === key ? Single : Multiple;
					return (
						<Field
							key={ key }
							id={ key }
							postId={ postId }
							taxonomy={ TAXONOMIES[ key ] }
							onBusy={ onBusy }
						/>
					);
				} ) }
			<p className="wpmovielibrary-editor-hint">
				{ __(
					'Your own details: TMDb never changes them.',
					'wpmovielibrary'
				) }
			</p>
		</div>
	);
}
