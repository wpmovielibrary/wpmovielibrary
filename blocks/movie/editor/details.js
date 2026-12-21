/**
 * The movie's details: values when reading, fields when editing. Each field
 * fed by TMDb says whether it holds TMDb's value or was edited, and an
 * edited field can go back to TMDb's value.
 */
import {
	Button,
	TextControl,
	TextareaControl,
	Tooltip,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import * as format from './format';

const FIELDS = () => [
	// Main column.
	{ key: 'title', label: __( 'Title', 'wpmovielibrary' ), column: 'main' },
	{
		key: 'original_title',
		label: __( 'Original title', 'wpmovielibrary' ),
		column: 'main',
	},
	{
		key: 'tagline',
		label: __( 'Tagline', 'wpmovielibrary' ),
		column: 'main',
	},
	{
		key: 'overview',
		label: __( 'Overview', 'wpmovielibrary' ),
		column: 'main',
		textarea: true,
	},
	// Side column.
	{
		key: 'release_date',
		label: __( 'Release date', 'wpmovielibrary' ),
		type: 'date',
		display: format.date,
	},
	{
		key: 'local_release_date',
		label: __( 'Local release date', 'wpmovielibrary' ),
		type: 'date',
		display: format.date,
	},
	{ key: 'year', label: __( 'Year', 'wpmovielibrary' ), type: 'number' },
	{
		key: 'runtime',
		label: __( 'Runtime', 'wpmovielibrary' ),
		help: __( 'In minutes.', 'wpmovielibrary' ),
		type: 'number',
		display: format.runtime,
	},
	{
		key: 'certification',
		label: __( 'Certification', 'wpmovielibrary' ),
	},
	{
		key: 'original_language',
		label: __( 'Original language', 'wpmovielibrary' ),
		display: format.language,
	},
	{
		key: 'budget',
		label: __( 'Budget', 'wpmovielibrary' ),
		type: 'number',
		display: format.money,
	},
	{
		key: 'revenue',
		label: __( 'Revenue', 'wpmovielibrary' ),
		type: 'number',
		display: format.money,
	},
	{
		key: 'imdb_id',
		label: __( 'IMDb id', 'wpmovielibrary' ),
		link: ( value ) => `https://www.imdb.com/title/${ value }/`,
	},
	{
		key: 'homepage',
		label: __( 'Homepage', 'wpmovielibrary' ),
		type: 'url',
		// Web addresses only: never a `javascript:` link.
		link: ( value ) => ( /^https?:\/\//i.test( value ) ? value : '' ),
		display: ( value ) => value.replace( /^https?:\/\/(www\.)?/, '' ),
	},
];

// Meta come back typed from REST, TMDb values from the mapper: compare as
// numbers when both are, else as strings; empty and 0 are both "nothing".
export function same( value, tmdb ) {
	const empty = ( v ) => null === v || undefined === v || '' === v || 0 === v;
	if ( empty( value ) && empty( tmdb ) ) {
		return true;
	}
	if ( '' !== value && '' !== tmdb && ! isNaN( value ) && ! isNaN( tmdb ) ) {
		return Number( value ) === Number( tmdb );
	}
	return String( value ?? '' ) === String( tmdb ?? '' );
}

// A cleared number is deleted (null), not stored as 0: an empty field
// stays empty, and a later first sync fills it from TMDb.
function cast( type, value ) {
	if ( 'number' !== type ) {
		return value;
	}
	return '' === value ? null : Number( value );
}

function Value( { field, value } ) {
	if (
		null === value ||
		undefined === value ||
		'' === value ||
		0 === value
	) {
		return <span className="wpmovielibrary-details__empty">—</span>;
	}
	const text = field.display ? field.display( String( value ) ) : value;
	const href = field.link ? field.link( String( value ) ) : '';
	if ( href ) {
		return (
			<a href={ href } target="_blank" rel="noreferrer noopener">
				{ text }
			</a>
		);
	}
	return text;
}

function Field( { field, value, tmdb, editing, onChange } ) {
	const edited = undefined !== tmdb && ! same( value, tmdb );
	const status =
		undefined === tmdb ? null : (
			<span
				className={ `wpmovielibrary-details__status ${
					edited ? 'is-edited' : 'is-tmdb'
				}` }
			>
				{ edited
					? __( 'Edited', 'wpmovielibrary' )
					: __( 'From TMDb', 'wpmovielibrary' ) }
				{ edited ? (
					<Button
						variant="link"
						onClick={ () => onChange( tmdb ) }
						label={ __( 'Use the TMDb value', 'wpmovielibrary' ) }
						showTooltip
					>
						{ __( 'Revert', 'wpmovielibrary' ) }
					</Button>
				) : null }
			</span>
		);

	if ( editing ) {
		const Control = field.textarea ? TextareaControl : TextControl;
		return (
			<div
				className={ `wpmovielibrary-details__field is-${ field.key }` }
			>
				<Control
					__nextHasNoMarginBottom
					__next40pxDefaultSize={ ! field.textarea || undefined }
					label={ field.label }
					help={ field.help }
					type={ field.type || 'text' }
					rows={ field.textarea ? 6 : undefined }
					value={
						'number' === field.type && 0 === value
							? ''
							: ( value ?? '' )
					}
					onChange={ ( next ) =>
						onChange( cast( field.type, next ) )
					}
				/>
				{ status }
			</div>
		);
	}

	return (
		<div
			className={ `wpmovielibrary-details__field is-${ field.key }${
				edited ? ' is-edited' : ''
			}` }
		>
			<div className="wpmovielibrary-details__label">
				{ field.label }
				{ edited ? (
					<Tooltip
						text={ __(
							'Edited: differs from TMDb',
							'wpmovielibrary'
						) }
					>
						<span className="wpmovielibrary-details__marker" />
					</Tooltip>
				) : null }
			</div>
			<div className="wpmovielibrary-details__value">
				<Value field={ field } value={ value } />
			</div>
		</div>
	);
}

export default function Details( { meta, setMeta, values, genres, editing } ) {
	const tmdb = values?.meta || null;
	const fields = FIELDS();
	const render = ( field ) => (
		<Field
			key={ field.key }
			field={ field }
			value={ meta[ field.key ] }
			tmdb={ tmdb ? tmdb[ field.key ] : undefined }
			editing={ editing }
			onChange={ ( value ) => setMeta( { [ field.key ]: value } ) }
		/>
	);

	return (
		<div
			className={ `wpmovielibrary-details${ editing ? ' is-editing' : '' }` }
		>
			<div className="wpmovielibrary-details__main">
				{ fields.filter( ( f ) => 'main' === f.column ).map( render ) }
				{ ! editing && genres.length ? (
					<div className="wpmovielibrary-details__field is-genres">
						<div className="wpmovielibrary-details__label">
							{ __( 'Genres', 'wpmovielibrary' ) }
						</div>
						<div className="wpmovielibrary-details__value">
							<ul className="wpmovielibrary-chips">
								{ genres.map( ( term ) => (
									<li key={ term.id }>{ term.name }</li>
								) ) }
							</ul>
						</div>
					</div>
				) : null }
			</div>
			<div className="wpmovielibrary-details__side">
				{ fields.filter( ( f ) => 'main' !== f.column ).map( render ) }
			</div>
		</div>
	);
}
