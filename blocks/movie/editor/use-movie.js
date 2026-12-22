/**
 * Movie data for the movie editor, through core-data only (no block editor
 * API), so that the editor can be mounted outside a block: the edited
 * record, its meta, terms and images, the TMDb snapshot, and the plugin's
 * import and image routes.
 */
import apiFetch from '@wordpress/api-fetch';
import { useEntityProp, store as coreStore } from '@wordpress/core-data';
import { useDispatch, useRegistry, useSelect } from '@wordpress/data';
import { useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { META_PREFIX, TAXONOMIES } from './settings';

const EMPTY = [];

// Terms of one taxonomy on the edited movie: ids (edited) and their records.
export function useTerms( postId, key ) {
	const taxonomy = TAXONOMIES[ key ] || {};
	const [ ids, setIds ] = useEntityProp(
		'postType',
		'movie',
		taxonomy.rest || `wpmoly_${ key }`,
		postId
	);
	const terms = useSelect(
		( select ) =>
			ids?.length && taxonomy.name
				? select( coreStore ).getEntityRecords(
						'taxonomy',
						taxonomy.name,
						// Every one: some movies have over 100 keywords.
						{ include: ids, per_page: -1, context: 'view' }
					)
				: EMPTY,
		[ ids, taxonomy.name ]
	);

	// In the order of the ids: actors are sorted.
	const ordered = ( ids || EMPTY )
		.map( ( id ) => terms?.find( ( term ) => term.id === id ) )
		.filter( Boolean );

	return {
		ids: ids || EMPTY,
		terms: ordered,
		setIds,
		taxonomy: taxonomy.name,
	};
}

// The movie's meta by unprefixed key, and their setter (changed keys only).
export function useMeta( postId ) {
	const [ rawMeta, setRawMeta ] = useEntityProp(
		'postType',
		'movie',
		'meta',
		postId
	);

	// Meta are registered prefixed; the editor works with unprefixed keys,
	// as the importer and mapper do.
	const meta = Object.fromEntries(
		Object.entries( rawMeta || {} )
			.filter( ( [ key ] ) => key.startsWith( META_PREFIX ) )
			.map( ( [ key, value ] ) => [
				key.slice( META_PREFIX.length ),
				value,
			] )
	);
	const setMeta = ( next ) =>
		setRawMeta( {
			...rawMeta,
			...Object.fromEntries(
				Object.entries( next ).map( ( [ key, value ] ) => [
					META_PREFIX + key,
					value,
				] )
			),
		} );

	return [ meta, setMeta ];
}

export function useMovie( postId ) {
	const [ meta, setMeta ] = useMeta( postId );
	const [ title, setTitle ] = useEntityProp(
		'postType',
		'movie',
		'title',
		postId
	);
	const [ featuredId, setFeaturedId ] = useEntityProp(
		'postType',
		'movie',
		'featured_media',
		postId
	);

	const actors = useTerms( postId, 'actor' );
	const directors = useTerms( postId, 'director' );

	const backdropId = Number( meta.backdrop_id ) || 0;

	const { record, posterUrl, backdropUrl } = useSelect(
		( select ) => {
			const store = select( coreStore );
			const url = ( id, size ) => {
				const media = id
					? store.getEntityRecord( 'postType', 'attachment', id )
					: null;
				return (
					media?.media_details?.sizes?.[ size ]?.source_url ||
					media?.source_url ||
					''
				);
			};
			return {
				record: store.getEntityRecord( 'postType', 'movie', postId ),
				posterUrl: url( featuredId, 'medium_large' ),
				backdropUrl: url( backdropId, 'large' ),
			};
		},
		[ postId, featuredId, backdropId ]
	);

	const { receiveEntityRecords, editEntityRecord } = useDispatch( coreStore );
	const registry = useRegistry();

	/*
	 * The import and image routes write meta, terms and images outside the
	 * editor's store: load the saved record again, or the next save writes
	 * stale values back. Meta edits made in the editor are kept, but only
	 * the fields the user actually changed: a meta edit holds every key,
	 * stale ones included. Term edits, whole lists too, are replayed on the
	 * fresh terms: what the user added or removed, nothing else.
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

		const rebased = {};
		if ( edits?.meta ) {
			const changed = Object.fromEntries(
				Object.entries( edits.meta ).filter(
					( [ key, value ] ) => value !== before[ key ]
				)
			);
			rebased.meta = { ...fresh.meta, ...changed };
		}
		for ( const { rest } of Object.values( TAXONOMIES ) ) {
			if ( ! rest || ! Array.isArray( edits?.[ rest ] ) ) {
				continue;
			}
			const was = record?.[ rest ] || [];
			const now = fresh[ rest ] || [];
			const added = edits[ rest ].filter(
				( id ) => ! was.includes( id )
			);
			const removed = was.filter(
				( id ) => ! edits[ rest ].includes( id )
			);
			rebased[ rest ] = [
				...now.filter( ( id ) => ! removed.includes( id ) ),
				...added.filter( ( id ) => ! now.includes( id ) ),
			];
		}
		if ( Object.keys( rebased ).length ) {
			editEntityRecord( 'postType', 'movie', postId, rebased );
		}

		return fresh;
	}, [ postId, record, registry, receiveEntityRecords, editEntityRecord ] );

	/*
	 * Reload after the server wrote the movie, tried twice. When it still
	 * fails, the store holds the movie as it was before the write: saving
	 * it would write that back. The error says so (`written`), and the
	 * editor keeps saving locked.
	 */
	const reloadAfterWrite = useCallback( async () => {
		try {
			return await reload();
		} catch {
			try {
				return await reload();
			} catch ( failure ) {
				const error = new Error(
					__(
						'The movie was saved from TMDb, but the editor could not load it again. Reload the page before editing it: saving now would bring back the old values.',
						'wpmovielibrary'
					)
				);
				error.written = true;
				error.cause = failure;
				throw error;
			}
		}
	}, [ reload ] );

	const importMovie = useCallback(
		async ( tmdbId, refresh = false ) => {
			const previousId = Number( meta.tmdb_id ) || 0;
			const result = await apiFetch( {
				path: `/wpmovielibrary/v1/movies/${ postId }/import`,
				method: 'POST',
				data: { tmdb_id: tmdbId, refresh },
			} );
			const fresh = await reloadAfterWrite();

			/*
			 * The poster is always the featured image (2.1 imported it
			 * too); the backdrop comes along. Only what the movie lacks is
			 * downloaded, unless another movie was picked: its images then
			 * replace the previous movie's. An image that fails does not
			 * fail the import.
			 */
			const changed = previousId > 0 && previousId !== tmdbId;
			const missing = [
				[ 'poster', changed || ! fresh.featured_media ],
				[
					'backdrop',
					changed || ! fresh.meta?.[ META_PREFIX + 'backdrop_id' ],
				],
			].filter( ( [ type, lacks ] ) => lacks && result.images?.[ type ] );
			for ( const [ type ] of missing ) {
				try {
					await apiFetch( {
						path: `/wpmovielibrary/v1/movies/${ postId }/images`,
						method: 'POST',
						data: {
							type,
							path: result.images[ type ],
							featured: true,
						},
					} );
				} catch ( failure ) {
					result.imageError = failure.message;
				}
			}
			if ( missing.length ) {
				await reloadAfterWrite();
			}

			/*
			 * The editor owns the post title: fill it only when empty, as it
			 * is now (the user may have typed one while TMDb answered).
			 */
			const current = registry
				.select( coreStore )
				.getEditedEntityRecord( 'postType', 'movie', postId )?.title;
			if ( ! current && result.meta?.title ) {
				setTitle( result.meta.title );
			}
			return result;
		},
		[ postId, reloadAfterWrite, registry, setTitle, meta.tmdb_id ]
	);

	/*
	 * Download a TMDb image into the media library, unless the movie has it
	 * already. The movie itself is not written: the image is only added to
	 * the stored record's list, no need to load it again.
	 */
	const downloadImage = useCallback(
		async ( type, path ) => {
			const saved = () =>
				registry
					.select( coreStore )
					.getEntityRecord( 'postType', 'movie', postId );
			const known = saved()?.tmdb_images?.[ path ]?.id;
			if ( known ) {
				return known;
			}
			const { attachment_id: id, url } = await apiFetch( {
				path: `/wpmovielibrary/v1/movies/${ postId }/images`,
				method: 'POST',
				data: { type, path, featured: false },
			} );
			// The record as it is now: other images may have come meanwhile.
			const movie = saved();
			receiveEntityRecords( 'postType', 'movie', {
				...movie,
				tmdb_images: {
					...movie.tmdb_images,
					[ path ]: { id, type, url },
				},
			} );
			return id;
		},
		[ postId, registry, receiveEntityRecords ]
	);

	/*
	 * Use a TMDb image as the poster or the backdrop, downloaded first when
	 * needed: an edit of the movie, saved with it.
	 */
	const chooseImage = useCallback(
		async ( type, path ) => {
			const id = await downloadImage( type, path );
			if ( 'poster' === type ) {
				setFeaturedId( id );
				return;
			}
			// The meta as they are now, not as before the download.
			const current = registry
				.select( coreStore )
				.getEditedEntityRecord( 'postType', 'movie', postId ).meta;
			editEntityRecord( 'postType', 'movie', postId, {
				meta: { ...current, [ META_PREFIX + 'backdrop_id' ]: id },
			} );
		},
		[ postId, registry, downloadImage, setFeaturedId, editEntityRecord ]
	);

	// Find or create an actor term; created terms carry their TMDb id.
	const actorTerm = useCallback(
		async ( name, tmdbId ) => {
			if ( ! actors.taxonomy ) {
				return null;
			}
			const found = await apiFetch( {
				path: `/wp/v2/${ TAXONOMIES.actor.rest }?search=${ encodeURIComponent(
					name
				) }&per_page=20&context=view`,
			} );
			const match = found.find(
				( term ) =>
					( tmdbId &&
						Number( term.meta?.[ META_PREFIX + 'tmdb_id' ] ) ===
							tmdbId ) ||
					term.name.toLowerCase() === name.toLowerCase()
			);
			if ( match ) {
				return match;
			}
			/*
			 * Created by the plugin's route, not the core term endpoint:
			 * authors may add an actor of the movie's TMDb cast without
			 * the right to create terms.
			 */
			return apiFetch( {
				path: `/wpmovielibrary/v1/movies/${ postId }/actors`,
				method: 'POST',
				data: { person_id: tmdbId },
			} );
		},
		[ actors.taxonomy, postId ]
	);

	return {
		record,
		meta,
		setMeta,
		title,
		setTitle,
		snapshot: record?.tmdb_snapshot || null,
		values: record?.tmdb_values || null,
		images: record?.tmdb_images || {},
		featuredId,
		backdropId,
		posterUrl,
		backdropUrl,
		actors,
		directors,
		importMovie,
		downloadImage,
		chooseImage,
		actorTerm,
	};
}
