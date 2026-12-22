/**
 * Posters or backdrops from the TMDb snapshot. Images already in the media
 * library are shown plainly, the others faded; the current one is marked.
 * A click on an image selects it, to download several at once; only the
 * button of an image makes it the poster or the backdrop (downloading it
 * first when needed). Disabled while the editor imports the movie (it
 * downloads the poster and backdrop itself).
 */
import {
	Button,
	Icon,
	Notice,
	SelectControl,
	Spinner,
} from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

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

// Images downloaded at the same time: the site also has to resize them.
const PARALLEL = 2;

/**
 * Selected images and their download. Kept by the section, so that it goes
 * on when the section is closed.
 *
 * @param {Object}                            props
 * @param {string}                            props.type          `poster` or `backdrop`.
 * @param {Object}                            props.downloaded    Images in the media library by TMDb path.
 * @param {function(string, string): Promise} props.downloadImage Downloads an image (`type`, `path`).
 * @param {function(boolean): void}           props.onDownload    Called with true before, false after.
 */
function useSelection( { type, downloaded, downloadImage, onDownload } ) {
	const [ paths, setPaths ] = useState( [] );
	const [ active, setActive ] = useState( [] );
	const [ progress, setProgress ] = useState( null );
	const [ error, setError ] = useState( '' );
	const stopped = useRef( false );

	// Nothing is left to follow the download once the editor is gone.
	useEffect( () => {
		stopped.current = false;
		return () => {
			stopped.current = true;
		};
	}, [] );

	// Without those downloaded otherwise since (used as poster).
	const selected = paths.filter( ( path ) => ! downloaded[ path ] );

	const download = async () => {
		const queue = [ ...selected ];
		const total = queue.length;
		const failures = [];
		let done = 0;
		stopped.current = false;
		setError( '' );
		setProgress( { done, total } );
		onDownload( true );

		const work = async () => {
			while ( queue.length && ! stopped.current ) {
				const path = queue.shift();
				setActive( ( now ) => [ ...now, path ] );
				try {
					await downloadImage( type, path );
					setPaths( ( now ) => now.filter( ( p ) => p !== path ) );
				} catch ( failure ) {
					// Stays selected, to try again.
					failures.push( failure.message );
				}
				setActive( ( now ) => now.filter( ( p ) => p !== path ) );
				setProgress( { done: ++done, total } );
			}
		};
		await Promise.all( Array.from( { length: PARALLEL }, work ) );

		if ( failures.length ) {
			setError(
				sprintf(
					/* translators: 1: number of images, 2: error message */
					_n(
						'%1$d image could not be downloaded: %2$s',
						'%1$d images could not be downloaded: %2$s',
						failures.length,
						'wpmovielibrary'
					),
					failures.length,
					failures[ 0 ]
				)
			);
		}
		setProgress( null );
		onDownload( false );
	};

	return {
		selected,
		active,
		progress,
		error,
		setError,
		download,
		toggle: ( path ) =>
			setPaths(
				selected.includes( path )
					? selected.filter( ( p ) => p !== path )
					: [ ...selected, path ]
			),
		clear: () => setPaths( [] ),
		stop: () => {
			stopped.current = true;
			// Shown until the images being downloaded are done.
			setProgress( ( now ) => now && { ...now, stopping: true } );
		},
	};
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
	const selection = useSelection( { type, ...props } );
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
			<Images
				type={ type }
				list={ list }
				shown={ shown }
				selection={ selection }
				{ ...props }
			/>
		</Section>
	);
}

// What is selected and its download, in view while the grid scrolls.
function Toolbar( { selection, disabled } ) {
	const { selected, progress, download, clear, stop } = selection;
	let content = null;
	if ( progress ) {
		content = (
			<>
				<Spinner />
				<span>
					{ progress.stopping
						? __( 'Stopping…', 'wpmovielibrary' )
						: sprintf(
								/* translators: 1: images downloaded, 2: images to download */
								__(
									'Downloading images: %1$d of %2$d done',
									'wpmovielibrary'
								),
								progress.done,
								progress.total
							) }
				</span>
				<Button
					variant="tertiary"
					size="compact"
					onClick={ stop }
					disabled={ progress.stopping }
				>
					{ __( 'Stop', 'wpmovielibrary' ) }
				</Button>
			</>
		);
	} else if ( selected.length ) {
		content = (
			<>
				<span>
					{ sprintf(
						/* translators: %d: number of images */
						_n(
							'%d image selected',
							'%d images selected',
							selected.length,
							'wpmovielibrary'
						),
						selected.length
					) }
				</span>
				<Button
					variant="primary"
					size="compact"
					onClick={ download }
					disabled={ disabled }
				>
					{ __( 'Download', 'wpmovielibrary' ) }
				</Button>
				<Button variant="tertiary" size="compact" onClick={ clear }>
					{ __( 'Clear selection', 'wpmovielibrary' ) }
				</Button>
			</>
		);
	}
	return (
		<div
			className={ `wpmovielibrary-images__toolbar${
				content ? ' is-shown' : ''
			}` }
			role="status"
		>
			{ content }
		</div>
	);
}

function Image( {
	type,
	image,
	label,
	downloaded,
	current,
	selected,
	busy,
	disabled,
	onToggle,
	onUse,
} ) {
	const poster = 'poster' === type;
	const use = poster
		? __( 'Use as poster', 'wpmovielibrary' )
		: __( 'Use as backdrop', 'wpmovielibrary' );
	const picture = (
		<img
			src={ TMDB_IMAGES + ( poster ? 'w185' : 'w300' ) + image.file_path }
			alt={ downloaded ? label : '' }
			loading="lazy"
		/>
	);

	return (
		<div
			className={ [
				'wpmovielibrary-image',
				downloaded ? 'is-downloaded' : '',
				current ? 'is-current' : '',
				selected ? 'is-selected' : '',
			].join( ' ' ) }
		>
			<div className="wpmovielibrary-image__frame">
				{ downloaded ? (
					<span className="wpmovielibrary-image__thumb">
						{ picture }
					</span>
				) : (
					<button
						type="button"
						className="wpmovielibrary-image__thumb"
						aria-pressed={ selected }
						aria-label={ label }
						onClick={ onToggle }
						disabled={ disabled || busy }
					>
						{ picture }
						<span className="wpmovielibrary-image__check">
							{ selected ? <Icon icon="yes" /> : null }
						</span>
					</button>
				) }
				{ busy ? <Spinner /> : null }
				{ current ? (
					<span className="wpmovielibrary-image__badge">
						{ poster
							? __( 'Poster', 'wpmovielibrary' )
							: __( 'Backdrop', 'wpmovielibrary' ) }
					</span>
				) : (
					<Button
						className="wpmovielibrary-image__use"
						size="small"
						aria-label={ `${ use } (${ label })` }
						onClick={ onUse }
						disabled={ disabled || busy }
					>
						{ use }
					</Button>
				) }
			</div>
			<span className="wpmovielibrary-image__meta">
				<span>
					{ image.width }×{ image.height }
				</span>
				<span>
					{ image.iso_639_1
						? language( image.iso_639_1 )
						: __( 'No text', 'wpmovielibrary' ) }
				</span>
			</span>
		</div>
	);
}

function Images( {
	type,
	list,
	shown,
	selection,
	downloaded,
	currentId,
	chooseImage,
	onDownload,
	disabled = false,
} ) {
	const [ using, setUsing ] = useState( '' );
	const { selected, active, error, setError, toggle } = selection;

	const use = async ( path ) => {
		setUsing( path );
		setError( '' );
		onDownload( true );
		try {
			await chooseImage( type, path );
		} catch ( failure ) {
			setError( failure.message );
		} finally {
			setUsing( '' );
			onDownload( false );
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
			<p className="wpmovielibrary-editor-hint">
				{ __(
					'Faded images are not in the media library yet: click those you want, then download them together.',
					'wpmovielibrary'
				) }{ ' ' }
				{ 'poster' === type
					? __(
							'The poster only changes with the "Use as poster" button of an image.',
							'wpmovielibrary'
						)
					: __(
							'The backdrop only changes with the "Use as backdrop" button of an image.',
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
					const path = image.file_path;
					const attachment = downloaded[ path ];
					return (
						<li key={ path }>
							<Image
								type={ type }
								image={ image }
								label={ imageLabel(
									type,
									image,
									index,
									shown.length
								) }
								downloaded={ !! attachment }
								current={
									!! attachment && attachment.id === currentId
								}
								selected={ selected.includes( path ) }
								busy={
									using === path || active.includes( path )
								}
								disabled={ disabled || !! using }
								onToggle={ () => toggle( path ) }
								onUse={ () => use( path ) }
							/>
						</li>
					);
				} ) }
			</ul>
			{ error ? (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) : null }
			<Toolbar selection={ selection } disabled={ disabled } />
		</div>
	);
}
