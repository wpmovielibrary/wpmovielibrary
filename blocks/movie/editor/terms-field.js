/**
 * A token field for the terms of a movie, new terms allowed.
 */
import { FormTokenField, Notice } from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { store as coreStore } from '@wordpress/core-data';
import { useDispatch, useRegistry, useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';

import { useTerms } from './use-movie';

const EMPTY = [];

const lower = ( name ) => name.toLowerCase();

const named = ( name ) => ( term ) =>
	lower( decodeEntities( term.name ) ) === lower( name );

// The terms of a taxonomy, up to 100, or those matching a search.
export function useChoices( taxonomy, search = '' ) {
	return useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords( 'taxonomy', taxonomy.name, {
				per_page: 100,
				context: 'view',
				...( search ? { search } : {} ),
			} ) || EMPTY,
		[ taxonomy.name, search ]
	);
}

/**
 * @param {Object}                   props
 * @param {number}                   props.postId   Movie id.
 * @param {string}                   props.id       Unprefixed taxonomy key.
 * @param {Object}                   props.taxonomy Taxonomy, from the settings.
 * @param {boolean=}                 props.large    Too many terms to list them:
 *                                                  suggestions are searched.
 * @param {function(boolean): void=} props.onBusy   Called with true while a term
 *                                                  is created, false after.
 */
export default function TermsField( {
	postId,
	id,
	taxonomy,
	large = false,
	onBusy,
} ) {
	const { ids, terms, setIds } = useTerms( postId, id );
	const [ search, setSearch ] = useState( '' );
	const searchLater = useDebounce( setSearch, 250 );
	const choices = useChoices( taxonomy, large ? search : '' );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const { saveEntityRecord } = useDispatch( coreStore );
	const registry = useRegistry();

	// Terms being loaded have no name yet: changing the list would lose them.
	const loading = terms.length < ids.length;

	const change = async ( names ) => {
		setError( '' );
		// The movie's own terms first, each used once: two of them may have
		// the same name.
		const own = [ ...terms ];
		const next = names.map( ( name ) => {
			const index = own.findIndex( named( name ) );
			return -1 < index
				? own.splice( index, 1 )[ 0 ].id
				: choices.find( named( name ) )?.id;
		} );
		if ( next.every( Boolean ) ) {
			setIds( [ ...new Set( next ) ] );
			return;
		}

		setBusy( true );
		onBusy?.( true );
		try {
			for ( const [ index, name ] of names.entries() ) {
				if ( next[ index ] ) {
					continue;
				}
				try {
					const term = await saveEntityRecord(
						'taxonomy',
						taxonomy.name,
						{ name },
						{ throwOnError: true }
					);
					next[ index ] = term.id;
				} catch ( failure ) {
					// A term that was not among the suggestions.
					if ( 'term_exists' !== failure.code ) {
						throw failure;
					}
					next[ index ] = failure.data.term_id;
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
				__experimentalExpandOnFocus={ ! large }
				// "Fren" + Enter is French, not a new language. Not in large
				// taxonomies: "Universal" may not be "Universal Pictures".
				__experimentalAutoSelectFirstMatch={ ! large }
				__experimentalShowHowTo={ false }
				label={ taxonomy.label }
				value={ terms.map( ( term ) => decodeEntities( term.name ) ) }
				suggestions={ choices.map( ( term ) =>
					decodeEntities( term.name )
				) }
				maxSuggestions={ large ? 20 : 100 }
				onInputChange={ large ? searchLater : undefined }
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
