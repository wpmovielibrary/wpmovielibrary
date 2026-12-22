/**
 * A token field choosing the terms of a taxonomy a movie grid shows.
 * Existing terms only; the attribute holds their ids.
 */
import { FormTokenField } from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';

const EMPTY = [];

const nameOf = ( term ) => decodeEntities( term.name );

const named = ( name ) => ( term ) =>
	nameOf( term ).toLowerCase() === name.trim().toLowerCase();

/**
 * @param {Object}                  props
 * @param {Object}                  props.taxonomy Taxonomy, from the settings.
 * @param {number[]}                props.ids      Chosen term ids.
 * @param {function(number[]):void} props.onChange
 */
export default function TermFilter( { taxonomy, ids = EMPTY, onChange } ) {
	const [ search, setSearch ] = useState( '' );
	const searchLater = useDebounce( setSearch, 250 );

	const { choices, terms, loading } = useSelect(
		( select ) => {
			const { getEntityRecords, hasFinishedResolution } =
				select( coreStore );
			const chosen = [
				'taxonomy',
				taxonomy.name,
				{ include: ids, per_page: 100, context: 'view' },
			];
			return {
				choices:
					getEntityRecords( 'taxonomy', taxonomy.name, {
						per_page: 100,
						context: 'view',
						...( search ? { search } : {} ),
					} ) || EMPTY,
				terms: ids.length
					? getEntityRecords( ...chosen ) || EMPTY
					: EMPTY,
				loading:
					0 < ids.length &&
					! hasFinishedResolution( 'getEntityRecords', chosen ),
			};
		},
		[ taxonomy.name, search, ids ]
	);

	// Tokens in the order they were chosen; a deleted term has none.
	const tokens = ids
		.map( ( id ) => terms.find( ( term ) => term.id === id ) )
		.filter( Boolean );

	const change = ( names ) => {
		// The chosen terms first: two terms may have the same name.
		const own = [ ...tokens ];
		const next = names.map( ( name ) => {
			const index = own.findIndex( named( name ) );
			return -1 < index
				? own.splice( index, 1 )[ 0 ].id
				: choices.find( named( name ) )?.id;
		} );
		onChange( [ ...new Set( next.filter( Boolean ) ) ] );
	};

	return (
		<FormTokenField
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			__experimentalExpandOnFocus
			__experimentalAutoSelectFirstMatch
			__experimentalShowHowTo={ false }
			label={ taxonomy.label }
			value={ tokens.map( nameOf ) }
			suggestions={ choices.map( nameOf ) }
			maxSuggestions={ 100 }
			onInputChange={ searchLater }
			onChange={ change }
			disabled={ loading }
		/>
	);
}
