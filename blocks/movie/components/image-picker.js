/**
 * Pick the poster or backdrop among the snapshot's images. The chosen image
 * is downloaded into the media library (size from the
 * `wpmovielibrary/import/image_size` filter) and set on the movie.
 */
import { Button, Modal, Notice, Spinner } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { TMDB_IMAGES } from './use-movie';

const TYPES = {
	poster: {
		list: 'posters',
		thumb: 'w185',
		title: () => __( 'Choose the poster', 'wpmovielibrary' ),
	},
	backdrop: {
		list: 'backdrops',
		thumb: 'w300',
		title: () => __( 'Choose the backdrop', 'wpmovielibrary' ),
	},
};

export default function ImagePicker( {
	type,
	snapshot,
	current,
	onPick,
	onClose,
} ) {
	const [ busy, setBusy ] = useState( '' );
	const [ error, setError ] = useState( '' );
	const config = TYPES[ type ];
	const images = snapshot?.images?.[ config.list ] || [];

	const pick = async ( path ) => {
		setBusy( path );
		setError( '' );
		try {
			await onPick( type, path );
			onClose();
		} catch ( failure ) {
			setError( failure.message );
		} finally {
			setBusy( '' );
		}
	};

	return (
		<Modal
			title={ config.title() }
			onRequestClose={ onClose }
			size="large"
			className="wpmovielibrary-image-picker"
		>
			{ error ? (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) : null }
			{ ! images.length ? (
				<p>
					{ __(
						'TMDb has no image of this kind for this movie.',
						'wpmovielibrary'
					) }
				</p>
			) : null }
			<ul className={ `wpmovielibrary-image-picker__grid is-${ type }` }>
				{ images.map( ( image ) => (
					<li key={ image.file_path }>
						<button
							type="button"
							className={
								current === image.file_path ? 'is-current' : ''
							}
							onClick={ () => pick( image.file_path ) }
							disabled={ !! busy }
							aria-label={ `${ image.width }×${ image.height }${ image.iso_639_1 ? ` (${ image.iso_639_1 })` : '' }` }
						>
							<img
								src={
									TMDB_IMAGES + config.thumb + image.file_path
								}
								alt=""
								loading="lazy"
							/>
							<span className="wpmovielibrary-image-picker__meta">
								{ image.width }×{ image.height }
								{ image.iso_639_1
									? ` · ${ image.iso_639_1 }`
									: '' }
							</span>
							{ busy === image.file_path ? <Spinner /> : null }
						</button>
					</li>
				) ) }
			</ul>
			<Button variant="tertiary" onClick={ onClose }>
				{ __( 'Close', 'wpmovielibrary' ) }
			</Button>
		</Modal>
	);
}
