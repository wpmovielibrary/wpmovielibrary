/**
 * Movie block editor.
 *
 * Three states, from the v3 snapshot editor: search (no TMDb movie yet, or
 * the user changes it), missing snapshot (a migrated 2.1 movie that knows
 * its TMDb id but was never synced), synced (card, "synced n days ago",
 * refresh, images). The movie's fields are in the block inspector.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Button, Notice, Placeholder } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { humanTimeDiff } from '@wordpress/date';

import Fields from './components/fields';
import ImagePicker from './components/image-picker';
import Search, { Poster } from './components/search';
import { useMovie } from './components/use-movie';

// Labels of the fields the refresh rule kept, for the notice.
const KEPT = () => ( {
	post_title: __( 'post title', 'wpmovielibrary' ),
	title: __( 'title', 'wpmovielibrary' ),
	original_title: __( 'original title', 'wpmovielibrary' ),
	tagline: __( 'tagline', 'wpmovielibrary' ),
	overview: __( 'overview', 'wpmovielibrary' ),
	release_date: __( 'release date', 'wpmovielibrary' ),
	local_release_date: __( 'local release date', 'wpmovielibrary' ),
	year: __( 'year', 'wpmovielibrary' ),
	runtime: __( 'runtime', 'wpmovielibrary' ),
	certification: __( 'certification', 'wpmovielibrary' ),
	genre: __( 'genres', 'wpmovielibrary' ),
	actor: __( 'actors', 'wpmovielibrary' ),
	director: __( 'directors', 'wpmovielibrary' ),
} );

export default function Edit( { context: { postId, postType } } ) {
	const blockProps = useBlockProps( {
		className: 'wpmovielibrary-movie-block',
	} );
	const movie = useMovie( postId );
	const [ searching, setSearching ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const [ picker, setPicker ] = useState( '' );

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

	const tmdbId = Number( movie.meta.tmdb_id ) || 0;
	const snapshot = movie.snapshot;

	const run = async ( id, refresh = false ) => {
		setBusy( true );
		setNotice( null );
		try {
			const result = await movie.importMovie( id, refresh );
			const kept = ( result.kept || [] ).map(
				( key ) => KEPT()[ key ] || key
			);
			setNotice(
				kept.length
					? {
							status: 'info',
							message: sprintf(
								/* translators: %s: list of fields */
								_n(
									'Kept because you edited it: %s.',
									'Kept because you edited them: %s.',
									kept.length,
									'wpmovielibrary'
								),
								kept.join( ', ' )
							),
						}
					: {
							status: 'success',
							message: refresh
								? __(
										'Movie refreshed from TMDb.',
										'wpmovielibrary'
									)
								: __(
										'Movie imported from TMDb.',
										'wpmovielibrary'
									),
						}
			);
			if ( result.imageError ) {
				setNotice( {
					status: 'warning',
					message: sprintf(
						/* translators: %s: error message */
						__(
							'The movie was imported, but its images could not be downloaded: %s',
							'wpmovielibrary'
						),
						result.imageError
					),
				} );
			}
			setSearching( false );
		} catch ( failure ) {
			setNotice( { status: 'error', message: failure.message } );
		} finally {
			setBusy( false );
		}
	};

	const inspector = (
		<InspectorControls>
			<Fields
				meta={ movie.meta }
				setMeta={ movie.setMeta }
				values={ movie.values }
			/>
		</InspectorControls>
	);

	const message = notice ? (
		<Notice status={ notice.status } onRemove={ () => setNotice( null ) }>
			{ notice.message }
		</Notice>
	) : null;

	if ( ! tmdbId || searching ) {
		return (
			<div { ...blockProps }>
				{ inspector }
				<Placeholder
					icon="format-video"
					label={ __( 'Movie', 'wpmovielibrary' ) }
					instructions={ __(
						'Find the movie on TMDb to fill its details.',
						'wpmovielibrary'
					) }
				>
					{ message }
					<Search
						initialQuery={ movie.title }
						onImport={ ( id ) => run( id ) }
						onCancel={ tmdbId ? () => setSearching( false ) : null }
						busy={ busy }
					/>
				</Placeholder>
			</div>
		);
	}

	if ( ! snapshot ) {
		return (
			<div { ...blockProps }>
				{ inspector }
				<Placeholder
					icon="format-video"
					label={
						movie.meta.title ||
						movie.title ||
						__( 'Movie', 'wpmovielibrary' )
					}
				>
					{ message }
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'This movie comes from wpMovieLibrary 2.1 and was never synced with TMDb: character names, images and the TMDb values of its fields are missing. Syncing keeps what you entered yourself.',
							'wpmovielibrary'
						) }
					</Notice>
					<div className="wpmovielibrary-movie-block__actions">
						<Button
							variant="primary"
							onClick={ () => run( tmdbId, true ) }
							isBusy={ busy }
							disabled={ busy }
						>
							{ __( 'Sync with TMDb', 'wpmovielibrary' ) }
						</Button>
						<Button
							variant="tertiary"
							onClick={ () => setSearching( true ) }
							disabled={ busy }
						>
							{ __( 'Not this movie?', 'wpmovielibrary' ) }
						</Button>
					</div>
				</Placeholder>
			</div>
		);
	}

	const fetched = snapshot._fetched || {};
	const title = movie.meta.title || snapshot.title;
	const year = movie.meta.year || '';

	return (
		<div { ...blockProps }>
			{ inspector }
			{ message }
			<div className="wpmovielibrary-movie-block__card">
				<div className="wpmovielibrary-movie-block__card-poster">
					{ movie.featuredUrl ? (
						<img src={ movie.featuredUrl } alt="" />
					) : (
						<Poster path={ snapshot.poster_path } size="w185" />
					) }
					<Button
						variant="secondary"
						size="small"
						onClick={ () => setPicker( 'poster' ) }
					>
						{ __( 'Poster', 'wpmovielibrary' ) }
					</Button>
					<Button
						variant="secondary"
						size="small"
						onClick={ () => setPicker( 'backdrop' ) }
					>
						{ __( 'Backdrop', 'wpmovielibrary' ) }
					</Button>
				</div>
				<div className="wpmovielibrary-movie-block__card-body">
					<h3>
						{ title }
						{ year ? (
							<span className="wpmovielibrary-movie-block__year">
								{ ' ' }
								({ year })
							</span>
						) : null }
					</h3>
					{ movie.meta.tagline ? (
						<p className="wpmovielibrary-movie-block__tagline">
							{ movie.meta.tagline }
						</p>
					) : null }
					<p className="wpmovielibrary-movie-block__overview">
						{ movie.meta.overview }
					</p>
					<p className="wpmovielibrary-movie-block__sync">
						{ fetched.date
							? sprintf(
									/* translators: %s: time since, e.g. "3 days ago" */
									__(
										'Synced with TMDb %s',
										'wpmovielibrary'
									),
									humanTimeDiff( fetched.date )
								)
							: __( 'Synced with TMDb', 'wpmovielibrary' ) }
						{ ' · ' }
						<Button
							variant="link"
							onClick={ () => run( tmdbId, true ) }
							isBusy={ busy }
							disabled={ busy }
						>
							{ __( 'Refresh', 'wpmovielibrary' ) }
						</Button>
						{ ' · ' }
						<Button
							variant="link"
							onClick={ () => setSearching( true ) }
							disabled={ busy }
						>
							{ __( 'Change movie', 'wpmovielibrary' ) }
						</Button>
					</p>
				</div>
			</div>
			{ picker ? (
				<ImagePicker
					type={ picker }
					snapshot={ snapshot }
					onPick={ movie.downloadImage }
					onClose={ () => setPicker( '' ) }
				/>
			) : null }
		</div>
	);
}
