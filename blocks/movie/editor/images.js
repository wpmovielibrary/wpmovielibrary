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

export function languages( list ) {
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

export function LanguageFilter( { list, value, onChange } ) {
	return (
		<SelectControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			hideLabelFromVision
			label={ __( 'Language', 'wpmovielibrary' ) }
			value={ value }
			options={ languages( list ) }
			onChange={ onChange }
		/>
	);
}

export default function Images( {
	type,
	list,
	filter,
	downloaded,
	currentId,
	pickImage,
	disabled = false,
} ) {
	const [ busy, setBusy ] = useState( '' );
	const [ error, setError ] = useState( '' );

	const shown = filter
		? list.filter( ( image ) => ( image.iso_639_1 || NONE ) === filter )
		: list;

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
