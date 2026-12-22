/**
 * Posters or backdrops from the TMDb snapshot. Images already in the media
 * library are shown plainly, the others faded; the current one is marked.
 * A click makes an image the poster or the backdrop, downloading it first
 * when needed. Disabled while the editor imports the movie (it downloads the
 * poster and backdrop itself).
 */
import { Notice, SelectControl, Spinner } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { language } from './format';
import Section from './section';
import { TMDB_IMAGES } from './settings';

// TMDb marks images without text with no language.
const NONE = 'none';

// The button name: which image, its size and language (the thumbnail
// itself has no text).
function imageLabel( type, image, index, total ) {
	const place =
		'poster' === type
			? sprintf(
					/* translators: 1: position, 2: number of posters */
					__( 'Poster %1$s of %2$s', 'wpmovielibrary' ),
					index + 1,
					total
				)
			: sprintf(
					/* translators: 1: position, 2: number of backdrops */
					__( 'Backdrop %1$s of %2$s', 'wpmovielibrary' ),
					index + 1,
					total
				);
	return [
		place,
		`${ image.width }×${ image.height }`,
		image.iso_639_1
			? language( image.iso_639_1 )
			: __( 'No text', 'wpmovielibrary' ),
	].join( ', ' );
}

function languages( list ) {
	const codes = [
		...new Set( list.map( ( image ) => image.iso_639_1 || NONE ) ),
	];
	return [
		{ value: '', label: __( 'All languages', 'wpmovielibrary' ) },
		...codes.map( ( code ) => ( {
			value: code,
			label:
				NONE === code
					? __( 'No text', 'wpmovielibrary' )
					: language( code ),
		} ) ),
	];
}

// Minimum widths worth telling apart.
const WIDTHS = {
	poster: [ 1000, 2000 ],
	backdrop: [ 1920, 3840 ],
};

function widths( type, list ) {
	return [
		{ value: '', label: __( 'All sizes', 'wpmovielibrary' ) },
		...WIDTHS[ type ]
			.filter(
				( width ) =>
					list.some( ( image ) => image.width >= width ) &&
					list.some( ( image ) => image.width < width )
			)
			.map( ( width ) => ( {
				value: String( width ),
				label: sprintf(
					/* translators: %d: width in pixels */
					__( '%d px wide or more', 'wpmovielibrary' ),
					width
				),
			} ) ),
	];
}

const RATIOS = {
	'2:3': 2 / 3,
	'27:40': 27 / 40,
	'5:7': 5 / 7,
	'3:4': 3 / 4,
	'1:1': 1,
	'4:3': 4 / 3,
	'16:9': 16 / 9,
};
const OTHER = 'other';

// Nearly equal: a few pixels are often cropped.
function ratio( image ) {
	const value = image.width / image.height;
	return (
		Object.keys( RATIOS ).find(
			( key ) => Math.abs( value / RATIOS[ key ] - 1 ) < 0.006
		) || OTHER
	);
}

function ratios( list ) {
	const found = new Set( list.map( ratio ) );
	return [
		{ value: '', label: __( 'All ratios', 'wpmovielibrary' ) },
		...[ ...Object.keys( RATIOS ), OTHER ]
			.filter( ( key ) => found.has( key ) )
			.map( ( key ) => ( {
				value: key,
				label:
					OTHER === key
						? __( 'Other ratios', 'wpmovielibrary' )
						: key,
			} ) ),
	];
}

// Shown only when it can tell images apart: "all" and one choice cannot,
// but for sizes, whose choices are thresholds.
function Filter( { label, value, options, least = 3, onChange } ) {
	if ( options.length < least ) {
		return null;
	}
	return (
		<SelectControl
			__nextHasNoMarginBottom
			hideLabelFromVision
			size="small"
			variant="minimal"
			label={ label }
			value={ value }
			options={ options }
			onChange={ onChange }
		/>
	);
}

/**
 * The posters or backdrops section, with its filters.
 *
 * @param {Object} props
 * @param {string} props.type  `poster` or `backdrop`.
 * @param {string} props.title Section title.
 * @param {Array}  props.list  Images of the snapshot.
 */
export default function ImagesSection( { type, title, list, ...props } ) {
	const [ filters, setFilters ] = useState( {
		language: '',
		width: '',
		ratio: '',
	} );
	const set = ( key ) => ( value ) =>
		setFilters( { ...filters, [ key ]: value } );

	const shown = list.filter(
		( image ) =>
			( ! filters.language ||
				( image.iso_639_1 || NONE ) === filters.language ) &&
			( ! filters.width || image.width >= Number( filters.width ) ) &&
			( ! filters.ratio || ratio( image ) === filters.ratio )
	);

	return (
		<Section
			title={ title }
			count={
				shown.length < list.length
					? `${ shown.length } / ${ list.length }`
					: list.length
			}
			className={ `is-${ type }s` }
			initialOpen={ false }
			tools={
				<>
					<Filter
						label={ __( 'Language', 'wpmovielibrary' ) }
						value={ filters.language }
						options={ languages( list ) }
						onChange={ set( 'language' ) }
					/>
					<Filter
						label={ __( 'Size', 'wpmovielibrary' ) }
						value={ filters.width }
						options={ widths( type, list ) }
						least={ 2 }
						onChange={ set( 'width' ) }
					/>
					<Filter
						label={ __( 'Ratio', 'wpmovielibrary' ) }
						value={ filters.ratio }
						options={ ratios( list ) }
						onChange={ set( 'ratio' ) }
					/>
				</>
			}
		>
			<Images type={ type } list={ list } shown={ shown } { ...props } />
		</Section>
	);
}

function Images( {
	type,
	list,
	shown,
	downloaded,
	currentId,
	pickImage,
	disabled = false,
} ) {
	const [ busy, setBusy ] = useState( '' );
	const [ error, setError ] = useState( '' );

	const pick = async ( path ) => {
		setBusy( path );
		setError( '' );
		try {
			await pickImage( type, path );
		} catch ( failure ) {
			setError( failure.message );
		} finally {
			setBusy( '' );
		}
	};

	if ( ! list.length ) {
		return (
			<p className="wpmovielibrary-editor-hint">
				{ __(
					'TMDb has no image of this kind for this movie.',
					'wpmovielibrary'
				) }
			</p>
		);
	}

	return (
		<div className="wpmovielibrary-images">
			{ error ? (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) : null }
			<p className="wpmovielibrary-editor-hint">
				{ 'poster' === type
					? __(
							'Faded images are not in the media library yet. Click an image to make it the poster.',
							'wpmovielibrary'
						)
					: __(
							'Faded images are not in the media library yet. Click an image to make it the backdrop.',
							'wpmovielibrary'
						) }
			</p>
			{ ! shown.length ? (
				<p>
					{ __(
						'No image matches these filters.',
						'wpmovielibrary'
					) }
				</p>
			) : null }
			<ul className={ `wpmovielibrary-images__grid is-${ type }` }>
				{ shown.map( ( image, index ) => {
					const attachment = downloaded[ image.file_path ];
					const current = attachment && attachment.id === currentId;
					return (
						<li key={ image.file_path }>
							<button
								type="button"
								className={ [
									'wpmovielibrary-image',
									attachment ? 'is-downloaded' : '',
									current ? 'is-current' : '',
								].join( ' ' ) }
								aria-pressed={ current }
								aria-label={ imageLabel(
									type,
									image,
									index,
									shown.length
								) }
								onClick={ () => pick( image.file_path ) }
								disabled={ disabled || !! busy || current }
							>
								<span className="wpmovielibrary-image__thumb">
									<img
										src={
											TMDB_IMAGES +
											( 'poster' === type
												? 'w185'
												: 'w300' ) +
											image.file_path
										}
										alt=""
										loading="lazy"
									/>
									{ busy === image.file_path ? (
										<Spinner />
									) : null }
									{ current ? (
										<span className="wpmovielibrary-image__badge">
											{ 'poster' === type
												? __(
														'Poster',
														'wpmovielibrary'
													)
												: __(
														'Backdrop',
														'wpmovielibrary'
													) }
										</span>
									) : null }
								</span>
								<span className="wpmovielibrary-image__meta">
									<span>
										{ image.width }×{ image.height }
									</span>
									<span>
										{ image.iso_639_1
											? language( image.iso_639_1 )
											: __(
													'No text',
													'wpmovielibrary'
												) }
									</span>
								</span>
							</button>
						</li>
					);
				} ) }
			</ul>
		</div>
	);
}
