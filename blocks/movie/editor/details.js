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
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';

import * as format from './format';
import { COUNTRY, TAXONOMIES } from './settings';
import TermsField from './terms-field';
import { useTerms } from './use-movie';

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
		local: true,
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
		local: true,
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

// The country a local value is from. A code, not a flag emoji: Windows
// browsers do not draw those.
function Country( { code } ) {
	if ( ! code ) {
		return null;
	}
	const name = format.country( code );
	const text =
		COUNTRY && code !== COUNTRY
			? sprintf(
					/* translators: 1: country the value is from, 2: country in the settings */
					__(
						'%1$s release (country in the settings: %2$s)',
						'wpmovielibrary'
					),
					name,
					format.country( COUNTRY )
				)
			: name;
	return (
		<Tooltip text={ text }>
			<span className="wpmovielibrary-details__country">
				<span aria-hidden="true">{ code }</span>
				<span className="screen-reader-text">{ text }</span>
			</span>
		</Tooltip>
	);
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

function Field( { field, value, tmdb, releaseCountry, editing, onChange } ) {
	const edited = undefined !== tmdb && ! same( value, tmdb );
	// TMDb's value may be another country's; one typed by the user is meant
	// for the country in the settings.
	const country =
		field.local && value ? (
			<Country
				code={
					undefined !== tmdb && ! edited && releaseCountry
						? releaseCountry
						: COUNTRY
				}
			/>
		) : null;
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
				{ country }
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
				{ country }
			</div>
		</div>
	);
}

// Whether the movie has any of the details above.
export const hasDetails = ( meta ) =>
	FIELDS().some( ( { key } ) => ! same( meta[ key ], '' ) );

// Taxonomies filled from TMDb, in order. `large`: too many terms to list.
const TERMS = [
	{ key: 'director', large: true },
	{ key: 'genre' },
	{ key: 'production_company', large: true },
	{ key: 'production_country' },
	{ key: 'keyword', large: true },
];

function Chips( { label, names, className } ) {
	return names.length ? (
		<div className={ `wpmovielibrary-details__field ${ className }` }>
			<div className="wpmovielibrary-details__label">{ label }</div>
			<div className="wpmovielibrary-details__value">
				<ul className="wpmovielibrary-chips">
					{ names.map( ( name, index ) => (
						<li key={ index }>{ name }</li>
					) ) }
				</ul>
			</div>
		</div>
	) : null;
}

function Terms( { postId, id } ) {
	const { terms } = useTerms( postId, id );
	return (
		<Chips
			label={ TAXONOMIES[ id ].label }
			names={ terms.map( ( term ) => decodeEntities( term.name ) ) }
			className={ `is-${ id }` }
		/>
	);
}

export default function Details( {
	postId,
	meta,
	setMeta,
	values,
	spoken,
	editing,
	onBusy,
} ) {
	const tmdb = values?.meta || null;
	const fields = FIELDS();
	const render = ( field ) => (
		<Field
			key={ field.key }
			field={ field }
			value={ meta[ field.key ] }
			tmdb={ tmdb ? tmdb[ field.key ] : undefined }
			releaseCountry={ values?.release_country }
			editing={ editing }
			onChange={ ( value ) => setMeta( { [ field.key ]: value } ) }
		/>
	);

	return (
		<div
			className={ `wpmovielibrary-details${ editing ? ' is-editing' : '' }` }
		>
			<div className="wpmovielibrary-details__side">
				{ fields.filter( ( f ) => 'main' !== f.column ).map( render ) }
			</div>
			<div className="wpmovielibrary-details__main">
				{ fields.filter( ( f ) => 'main' === f.column ).map( render ) }
				{ TERMS.filter( ( { key } ) => TAXONOMIES[ key ] ).map(
					( { key, large } ) =>
						editing ? (
							<TermsField
								key={ key }
								id={ key }
								postId={ postId }
								taxonomy={ TAXONOMIES[ key ] }
								large={ large }
								onBusy={ onBusy }
							/>
						) : (
							<Terms key={ key } id={ key } postId={ postId } />
						)
				) }
				{ /* From the snapshot, read only: not the user's languages. */ }
				<Chips
					label={ __( 'Spoken languages', 'wpmovielibrary' ) }
					names={ spoken.map( ( { iso_639_1: code, name } ) => {
						const local = format.language( code );
						return local && local !== code ? local : name || code;
					} ) }
					className="is-spoken-languages"
				/>
			</div>
		</div>
	);
}
