/**
 * Movie block editor: the movie editor (`editor/`), mounted in the block.
 * The block adds nothing to it, so that the same editor can be mounted
 * elsewhere.
 */
import { useBlockProps } from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import MovieEditor from './editor';

export default function Edit( { context: { postId, postType } } ) {
	const blockProps = useBlockProps( {
		className: 'wpmovielibrary-movie-block',
	} );

	// No save nor autosave while the editor writes the movie through the
	// plugin's routes: the save would send the stale meta back.
	const {
		lockPostSaving,
		unlockPostSaving,
		lockPostAutosaving,
		unlockPostAutosaving,
	} = useDispatch( editorStore );
	const onBusy = useCallback(
		( busy ) => {
			if ( busy ) {
				lockPostSaving( 'wpmovielibrary-movie' );
				lockPostAutosaving( 'wpmovielibrary-movie' );
			} else {
				unlockPostSaving( 'wpmovielibrary-movie' );
				unlockPostAutosaving( 'wpmovielibrary-movie' );
			}
		},
		[
			lockPostSaving,
			unlockPostSaving,
			lockPostAutosaving,
			unlockPostAutosaving,
		]
	);

	return (
		<div { ...blockProps }>
			{ 'movie' === postType ? (
				<MovieEditor postId={ postId } onBusy={ onBusy } />
			) : (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'The movie block only works in movies.',
						'wpmovielibrary'
					) }
				</Notice>
			) }
		</div>
	);
}
