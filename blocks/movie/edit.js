/**
 * Movie block editor: the movie editor (`editor/`), mounted in the block,
 * and the user's details in the block inspector (they are in the movie
 * inspector too, `index.js`). The block adds nothing to them, so that they
 * can be mounted elsewhere.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Notice, PanelBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import MovieEditor from './editor';
import MyDetails from './editor/my-details';
import useSaveLock from './use-save-lock';

export default function Edit( { context: { postId, postType } } ) {
	const blockProps = useBlockProps( {
		className: 'wpmovielibrary-movie-block',
	} );
	const lockMovie = useSaveLock( 'wpmovielibrary-movie' );
	const lockDetails = useSaveLock( 'wpmovielibrary-block-details' );

	if ( 'movie' !== postType ) {
		return (
			<div { ...blockProps }>
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'The movie block only works in movies.',
						'wpmovielibrary'
					) }
				</Notice>
			</div>
		);
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'My details', 'wpmovielibrary' ) }>
					<MyDetails postId={ postId } onBusy={ lockDetails } />
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<MovieEditor postId={ postId } onBusy={ lockMovie } />
			</div>
		</>
	);
}
