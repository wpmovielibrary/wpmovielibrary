/**
 * Movie data for the block: the edited record, its meta, its TMDb snapshot
 * and the plugin's import and image routes.
 */
import apiFetch from '@wordpress/api-fetch';
import { useEntityProp, store as coreStore } from '@wordpress/core-data';
import { useSelect, useDispatch, useRegistry } from '@wordpress/data';
import { useCallback } from '@wordpress/element';

export const TMDB_IMAGES = 'https://image.tmdb.org/t/p/';

// Meta are registered as `_wpmovielibrary_{key}` (`Post_Meta::key()`); the
// block works with the unprefixed keys, as the importer and mapper do.
const PREFIX = '_wpmovielibrary_';

export function useMovie( postId ) {
	const [ rawMeta, setRawMeta ] = useEntityProp(
		'postType',
		'movie',
		'meta',
		postId
	);
	const [ title, setTitle ] = useEntityProp(
		'postType',
		'movie',
		'title',
		postId
	);

	const { record, featuredUrl } = useSelect(
		( select ) => {
			const store = select( coreStore );
			const current = store.getEntityRecord(
				'postType',
				'movie',
				postId
			);
			const mediaId = store.getEditedEntityRecord(
				'postType',
				'movie',
				postId
			)?.featured_media;
			const media = mediaId
				? store.getEntityRecord( 'postType', 'attachment', mediaId )
				: null;
			return {
				record: current,
				featuredUrl:
					media?.media_details?.sizes?.medium?.source_url ||
					media?.source_url ||
					'',
			};
		},
		[ postId ]
	);

	const { receiveEntityRecords, editEntityRecord } = useDispatch( coreStore );
	const registry = useRegistry();

	/*
	 * The import and image routes write meta, terms and the featured image
	 * outside the editor's store: load the saved record again, or the next
	 * save writes stale values back. Meta edits made in the editor are kept,
	 * but only the fields the user actually changed: a meta edit holds every
	 * key, stale ones included.
	 */
	const reload = useCallback( async () => {
		const before = record?.meta || {};
		const edits = registry
			.select( coreStore )
			.getEntityRecordEdits( 'postType', 'movie', postId );
		const fresh = await apiFetch( {
			path: `/wp/v2/movies/${ postId }?context=edit`,
		} );

		receiveEntityRecords( 'postType', 'movie', fresh, undefined, true );

		if ( edits?.meta ) {
			const changed = Object.fromEntries(
				Object.entries( edits.meta ).filter(
					( [ key, value ] ) => value !== before[ key ]
				)
			);
			editEntityRecord( 'postType', 'movie', postId, {
				meta: { ...fresh.meta, ...changed },
			} );
		}

		return fresh;
	}, [ postId, record, registry, receiveEntityRecords, editEntityRecord ] );

	const importMovie = useCallback(
		async ( tmdbId, refresh = false ) => {
			const result = await apiFetch( {
				path: `/wpmovielibrary/v1/movies/${ postId }/import`,
				method: 'POST',
				data: { tmdb_id: tmdbId, refresh },
			} );
			const fresh = await reload();

			/*
			 * The poster is always the featured image (2.1 imported it too); the
			 * backdrop comes along. Only what the movie lacks is downloaded; an
			 * image that fails does not fail the import.
			 */
			const missing = [
				[ 'poster', ! fresh.featured_media ],
				[ 'backdrop', ! fresh.meta?.[ PREFIX + 'backdrop_id' ] ],
			].filter( ( [ type, lacks ] ) => lacks && result.images?.[ type ] );
			for ( const [ type ] of missing ) {
				try {
					await apiFetch( {
						path: `/wpmovielibrary/v1/movies/${ postId }/images`,
						method: 'POST',
						data: { type, path: result.images[ type ] },
					} );
				} catch ( failure ) {
					result.imageError = failure.message;
				}
			}
			if ( missing.length ) {
				await reload();
			}

			// The editor owns the post title: fill it only when empty.
			if ( ! title && result.meta?.title ) {
				setTitle( result.meta.title );
			}
			return result;
		},
		[ postId, reload, title, setTitle ]
	);

	const downloadImage = useCallback(
		async ( type, path ) => {
			const result = await apiFetch( {
				path: `/wpmovielibrary/v1/movies/${ postId }/images`,
				method: 'POST',
				data: { type, path, featured: true },
			} );
			await reload();
			return result;
		},
		[ postId, reload ]
	);

	const meta = Object.fromEntries(
		Object.entries( rawMeta || {} )
			.filter( ( [ key ] ) => key.startsWith( PREFIX ) )
			.map( ( [ key, value ] ) => [ key.slice( PREFIX.length ), value ] )
	);
	const setMeta = ( next ) =>
		setRawMeta( {
			...rawMeta,
			...Object.fromEntries(
				Object.entries( next ).map( ( [ key, value ] ) => [
					PREFIX + key,
					value,
				] )
			),
		} );

	return {
		record,
		meta,
		setMeta,
		title,
		snapshot: record?.tmdb_snapshot || null,
		values: record?.tmdb_values || null,
		featuredUrl,
		importMovie,
		downloadImage,
	};
}
