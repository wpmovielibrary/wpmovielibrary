/**
 * Movie block: the movie editor (`docs/data-model-3.0.md`, appendix).
 */
import { registerBlockType, createBlock } from '@wordpress/blocks';
import { useDispatch, useRegistry, useSelect } from '@wordpress/data';
import {
	PluginDocumentSettingPanel,
	store as editorStore,
} from '@wordpress/editor';
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';

import metadata from './block.json';
import Edit from './edit';
import MyDetails from './editor/my-details';
import { DETAILS, FIELDS } from './editor/settings';
import useSaveLock from './use-save-lock';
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

/*
 * The user's details in the movie inspector, in place of core's panels for
 * their taxonomies. Those of the taxonomies the movie editor has fields for
 * are removed too.
 */
function Details() {
	const { postId, postType } = useSelect( ( select ) => {
		// The widgets and customizer editors have no core/editor store.
		const editor = select( 'core/editor' );
		return {
			postId: editor?.getCurrentPostId(),
			postType: editor?.getCurrentPostType(),
		};
	}, [] );
	const isMovie = 'movie' === postType;
	const { removeEditorPanel } = useDispatch( editorStore );
	const lock = useSaveLock( 'wpmovielibrary-movie-details' );

	useEffect( () => {
		if ( isMovie ) {
			[ ...DETAILS, ...FIELDS ].forEach( ( { name } ) =>
				removeEditorPanel( `taxonomy-panel-${ name }` )
			);
		}
	}, [ isMovie, removeEditorPanel ] );

	return isMovie ? (
		<PluginDocumentSettingPanel
			name="wpmovielibrary-my-details"
			title={ __( 'My details', 'wpmovielibrary' ) }
		>
			<MyDetails postId={ postId } onBusy={ lock } />
		</PluginDocumentSettingPanel>
	) : null;
}

registerPlugin( 'wpmovielibrary-my-details', { render: Details } );
