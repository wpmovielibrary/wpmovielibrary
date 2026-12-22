/**
 * The user's own details about a movie: rating, status, media, format,
 * language, subtitles. Mounted in several places at once (classic meta box,
 * movie and block inspectors): it holds no value, everything is in the
 * edited record.
 */
import { SelectControl } from '@wordpress/components';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import Rating from './rating';
import { TAXONOMIES } from './settings';
import TermsField, { useChoices } from './terms-field';
import { useMeta, useTerms } from './use-movie';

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
					const Field = 'status' === key ? Single : TermsField;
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
