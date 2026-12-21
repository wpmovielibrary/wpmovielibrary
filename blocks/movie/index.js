/**
 * Movie block: the movie editor (`docs/data-model-3.0.md`, appendix).
 */
import { registerBlockType, createBlock } from '@wordpress/blocks';
import { useDispatch, useRegistry, useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';
import { registerPlugin } from '@wordpress/plugins';

import metadata from './block.json';
import Edit from './edit';
import './editor.css';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic block: rendered by render.php.
	save: () => null,
} );

/*
 * Movies without the block (migrated 2.1 movies, movies created before it)
 * get it at the top when opened: the only ways in, the block is not in the
 * inserter (it has no use outside a movie; a movie whose block was removed
 * gets it back when opened again). New movies get it from the post type
 * template. Nothing is saved until the user saves the movie.
 *
 * A plugin renders inside the editor's block editor provider: inserting from
 * its effect, after the provider has synced the post's blocks, keeps the
 * insertion from being overwritten by that sync (an `isEditorReady`
 * subscription fires before the provider is even mounted).
 */
function AutoInsert() {
	const postType = useSelect(
		// The widgets and customizer editors have no core/editor store.
		( select ) => select( 'core/editor' )?.getCurrentPostType(),
		[]
	);
	const {
		insertBlocks,
		__unstableMarkNextChangeAsNotPersistent: markNotPersistent,
	} = useDispatch( 'core/block-editor' );
	const registry = useRegistry();

	useEffect( () => {
		if ( 'movie' !== postType ) {
			return;
		}
		// After every effect of this commit, the provider's sync included.
		const timer = setTimeout( () => {
			if (
				registry
					.select( 'core/block-editor' )
					.getBlocksByName( metadata.name ).length
			) {
				return;
			}
			markNotPersistent();
			insertBlocks( createBlock( metadata.name ), 0, undefined, false );
		} );
		return () => clearTimeout( timer );
	}, [ postType ] ); // eslint-disable-line react-hooks/exhaustive-deps

	return null;
}

registerPlugin( 'wpmovielibrary-movie-block', { render: AutoInsert } );
