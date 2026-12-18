/**
 * Movie fields in the block inspector, on the movie's meta. Each TMDb field
 * says whether it holds TMDb's value or was edited, and an edited field can
 * go back to TMDb's value.
 */
import {
	Button,
	PanelBody,
	RangeControl,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const FIELDS = () => [
	{ key: 'title', label: __( 'Title', 'wpmovielibrary' ) },
	{ key: 'original_title', label: __( 'Original title', 'wpmovielibrary' ) },
	{ key: 'tagline', label: __( 'Tagline', 'wpmovielibrary' ) },
	{
		key: 'overview',
		label: __( 'Overview', 'wpmovielibrary' ),
		textarea: true,
	},
	{
		key: 'release_date',
		label: __( 'Release date', 'wpmovielibrary' ),
		type: 'date',
	},
	{
		key: 'local_release_date',
		label: __( 'Local release date', 'wpmovielibrary' ),
		type: 'date',
	},
	{ key: 'year', label: __( 'Year', 'wpmovielibrary' ), type: 'number' },
	{
		key: 'runtime',
		label: __( 'Runtime (minutes)', 'wpmovielibrary' ),
		type: 'number',
	},
	{ key: 'certification', label: __( 'Certification', 'wpmovielibrary' ) },
	{
		key: 'original_language',
		label: __( 'Original language', 'wpmovielibrary' ),
	},
	{ key: 'budget', label: __( 'Budget', 'wpmovielibrary' ), type: 'number' },
	{
		key: 'revenue',
		label: __( 'Revenue', 'wpmovielibrary' ),
		type: 'number',
	},
	{ key: 'homepage', label: __( 'Homepage', 'wpmovielibrary' ), type: 'url' },
	{ key: 'imdb_id', label: __( 'IMDb id', 'wpmovielibrary' ) },
];

// Meta come back typed from REST, TMDb values from the mapper: compare as
// numbers when both are, else as strings; empty and 0 are both "nothing".
function same( value, tmdb ) {
	const empty = ( v ) => null === v || undefined === v || '' === v || 0 === v;
	if ( empty( value ) && empty( tmdb ) ) {
		return true;
	}
	if ( '' !== value && '' !== tmdb && ! isNaN( value ) && ! isNaN( tmdb ) ) {
		return Number( value ) === Number( tmdb );
	}
	return String( value ?? '' ) === String( tmdb ?? '' );
}

function Status( { value, tmdb, onRevert } ) {
	if ( undefined === tmdb ) {
		return null;
	}
	if ( same( value, tmdb ) ) {
		return (
			<span className="wpmovielibrary-field-status is-tmdb">
				{ __( 'From TMDb', 'wpmovielibrary' ) }
			</span>
		);
	}
	return (
		<span className="wpmovielibrary-field-status is-edited">
			{ __( 'Edited', 'wpmovielibrary' ) }
			<Button
				variant="link"
				onClick={ onRevert }
				label={ __( 'Use the TMDb value', 'wpmovielibrary' ) }
			>
				{ __( 'Revert', 'wpmovielibrary' ) }
			</Button>
		</span>
	);
}

export default function Fields( { meta, setMeta, values } ) {
	const tmdb = values?.meta || null;
	const update = ( key, value ) => setMeta( { [ key ]: value } );
	const cast = ( type, value ) => {
		if ( 'number' !== type ) {
			return value;
		}
		return '' === value ? 0 : Number( value );
	};

	return (
		<>
			<PanelBody title={ __( 'Your rating', 'wpmovielibrary' ) }>
				<RangeControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Rating', 'wpmovielibrary' ) }
					help={ __(
						"Your own rating, out of 5. TMDb's rating is kept apart.",
						'wpmovielibrary'
					) }
					value={ meta.rating || undefined }
					min={ 0 }
					max={ 5 }
					step={ 0.5 }
					initialPosition={ 0 }
					withInputField
					allowReset
					resetFallbackValue={ undefined }
					onChange={ ( value ) => update( 'rating', value ?? null ) }
				/>
				{ meta.tmdb_rating ? (
					<p className="wpmovielibrary-field-note">
						{ __( 'TMDb rating:', 'wpmovielibrary' ) }{ ' ' }
						{ Number( meta.tmdb_rating ).toFixed( 1 ) } / 10
					</p>
				) : null }
			</PanelBody>
			<PanelBody
				title={ __( 'Movie details', 'wpmovielibrary' ) }
				initialOpen={ false }
			>
				{ FIELDS().map( ( field ) => {
					const Control = field.textarea
						? TextareaControl
						: TextControl;
					const value = meta[ field.key ] ?? '';
					return (
						<div className="wpmovielibrary-field" key={ field.key }>
							<Control
								__nextHasNoMarginBottom
								__next40pxDefaultSize={
									! field.textarea || undefined
								}
								label={ field.label }
								type={ field.type || 'text' }
								value={
									'number' === field.type && 0 === value
										? ''
										: value
								}
								onChange={ ( next ) =>
									update(
										field.key,
										cast( field.type, next )
									)
								}
							/>
							{ tmdb ? (
								<Status
									value={ value }
									tmdb={ tmdb[ field.key ] }
									onRevert={ () =>
										update( field.key, tmdb[ field.key ] )
									}
								/>
							) : null }
						</div>
					);
				} ) }
			</PanelBody>
		</>
	);
}
