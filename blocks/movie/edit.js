/**
 * Movie block editor: the movie editor (`editor/`), mounted in the block.
 * The block adds nothing to it, so that the same editor can be mounted
 * elsewhere.
 */
import { useBlockProps } from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import MovieEditor from './editor';

export default function Edit( { context: { postId, postType } } ) {
	const blockProps = useBlockProps( {
		className: 'wpmovielibrary-movie-block',
	} );

	return (
		<div { ...blockProps }>
			{ 'movie' === postType ? (
				<MovieEditor postId={ postId } />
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
