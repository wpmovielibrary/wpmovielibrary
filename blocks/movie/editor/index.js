/**
 * The movie editor: everything about a movie in one place (headbox,
 * details, cast, crew, posters, backdrops), after the 3.0.0-beta editor.
 *
 * It only needs a movie id and core-data: no block editor API, so that it
 * can be mounted elsewhere than in the movie block: the classic editor's
 * meta box does (`../metabox.js`).
 */
import { Button, Notice } from '@wordpress/components';
import { humanTimeDiff } from '@wordpress/date';
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import Casting from './casting';
import Crew from './crew';
import Details, { hasDetails } from './details';
import Headbox from './headbox';
import Rating from './rating';
import ImagesSection from './images';
import Search from './search';
import Section from './section';
import { FIELDS, TMDB_IMAGES } from './settings';
import { useMovie } from './use-movie';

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
	original_language: __( 'original language', 'wpmovielibrary' ),
	budget: __( 'budget', 'wpmovielibrary' ),
	revenue: __( 'revenue', 'wpmovielibrary' ),
	homepage: __( 'homepage', 'wpmovielibrary' ),
	imdb_id: __( 'IMDb id', 'wpmovielibrary' ),
	genre: __( 'genres', 'wpmovielibrary' ),
	actor: __( 'actors', 'wpmovielibrary' ),
	director: __( 'directors', 'wpmovielibrary' ),
	production_company: __( 'production companies', 'wpmovielibrary' ),
	production_country: __( 'production countries', 'wpmovielibrary' ),
	spoken_language: __( 'spoken languages', 'wpmovielibrary' ),
	keyword: __( 'keywords', 'wpmovielibrary' ),
} );

/**
 * @param {Object}                  props
 * @param {number}                  props.postId Movie id.
 * @param {function(boolean): void} props.onBusy Called with true while the movie is written
 *                                               outside the editor's store (import, image
 *                                               download), false after: whoever mounts the
 *                                               editor stops saves meanwhile, or a save
 *                                               would write the stale values back.
 */
export default function MovieEditor( { postId, onBusy } ) {
	const movie = useMovie( postId );
	const [ searching, setSearching ] = useState( false );
	const [ editing, setEditing ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	const tmdbId = Number( movie.meta.tmdb_id ) || 0;
	const snapshot = movie.snapshot;

	/*
	 * A server write the editor could not load again leaves its store
	 * stale: saving stays locked until the page is reloaded.
	 */
	const [ stale, setStale ] = useState( false );
	const release = ( failure ) => {
		if ( failure?.written ) {
			setStale( true );
			return;
		}
		onBusy?.( false );
	};

	/*
	 * Images are downloaded one by one or in batches, posters and backdrops
	 * apart: how many of these are running. Saves wait for them (the classic
	 * form would leave the page), and so does changing the movie.
	 */
	const [ downloads, setDownloads ] = useState( 0 );
	const onDownload = ( running ) => {
		onBusy?.( running );
		setDownloads( ( count ) => count + ( running ? 1 : -1 ) );
	};
	const locked = busy || stale || downloads > 0;

	const run = async ( id, refresh = false ) => {
		let failed = null;
		setBusy( true );
		onBusy?.( true );
		setNotice( null );
		try {
			const result = await movie.importMovie( id, refresh );
			const kept = ( result.kept || [] ).map(
				( key ) => KEPT()[ key ] || key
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
			} else if ( kept.length ) {
				setNotice( {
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
				} );
			} else {
				setNotice( {
					status: 'success',
					message: refresh
						? __( 'Movie refreshed from TMDb.', 'wpmovielibrary' )
						: __( 'Movie imported from TMDb.', 'wpmovielibrary' ),
				} );
			}
			setSearching( false );
		} catch ( failure ) {
			failed = failure;
			setNotice( { status: 'error', message: failure.message } );
		} finally {
			setBusy( false );
			release( failed );
		}
	};

	const message = notice ? (
		<Notice status={ notice.status } onRemove={ () => setNotice( null ) }>
			{ notice.message }
		</Notice>
	) : null;

	const details = (
		<Section
			title={ __( 'Details', 'wpmovielibrary' ) }
			className="is-details"
			tools={
				<Button
					variant={ editing ? 'secondary' : 'tertiary' }
					size="small"
					icon={ editing ? 'yes' : 'edit' }
					onClick={ () => setEditing( ! editing ) }
				>
					{ editing
						? __( 'Done', 'wpmovielibrary' )
						: __( 'Edit', 'wpmovielibrary' ) }
				</Button>
			}
		>
			<Details
				postId={ postId }
				meta={ movie.meta }
				setMeta={ movie.setMeta }
				values={ movie.values }
				editing={ editing }
				onBusy={ onBusy }
			/>
		</Section>
	);

	if ( ! tmdbId || searching ) {
		// Not on TMDb, or not found yet: the movie can be filled in by hand.
		const manual =
			! tmdbId &&
			( editing ||
				hasDetails( movie.meta ) ||
				FIELDS.some( ( { rest } ) => movie.record?.[ rest ]?.length ) );
		return (
			<div className="wpmovielibrary-movie-editor is-searching">
				{ message }
				<Search
					initialQuery={ movie.meta.title || movie.title }
					onImport={ ( id ) => run( id ) }
					onCancel={ tmdbId ? () => setSearching( false ) : null }
					busy={ busy || stale }
				/>
				{ manual ? details : null }
				{ ! manual && ! tmdbId ? (
					<Button
						variant="link"
						onClick={ () => setEditing( true ) }
						disabled={ busy || stale }
					>
						{ __( 'Fill in by hand', 'wpmovielibrary' ) }
					</Button>
				) : null }
			</div>
		);
	}

	const directors =
		movie.directors.terms.map( ( term ) => term.name ).join( ', ' ) ||
		( snapshot?.credits?.crew || [] )
			.filter( ( member ) => 'Director' === member.job )
			.map( ( member ) => member.name )
			.join( ', ' );
	const fetched = snapshot?._fetched || {};
	const posters = snapshot?.images?.posters || [];
	const backdrops = snapshot?.images?.backdrops || [];
	const cast = snapshot?.credits?.cast || [];
	const crew = snapshot?.credits?.crew || [];

	return (
		<div className="wpmovielibrary-movie-editor">
			{ message }
			{ ! snapshot ? (
				<div className="wpmovielibrary-movie-editor__unsynced">
					<p>
						{ __(
							'This movie comes from wpMovieLibrary 2.1 and was never synced with TMDb: cast, images and the TMDb values of its fields are missing. Syncing keeps what you entered yourself.',
							'wpmovielibrary'
						) }
					</p>
					<div className="wpmovielibrary-editor-actions">
						<Button
							variant="primary"
							onClick={ () => run( tmdbId, true ) }
							isBusy={ busy }
							disabled={ busy || stale }
						>
							{ __( 'Sync with TMDb', 'wpmovielibrary' ) }
						</Button>
						<Button
							variant="tertiary"
							onClick={ () => setSearching( true ) }
							disabled={ busy || stale }
						>
							{ __( 'Not this movie?', 'wpmovielibrary' ) }
						</Button>
					</div>
				</div>
			) : null }

			<Headbox
				backdrop={
					movie.backdropUrl ||
					( snapshot?.backdrop_path
						? TMDB_IMAGES + 'w1280' + snapshot.backdrop_path
						: '' )
				}
				poster={
					movie.posterUrl ||
					( snapshot?.poster_path
						? TMDB_IMAGES + 'w342' + snapshot.poster_path
						: '' )
				}
				title={ movie.meta.title || movie.title }
				originalTitle={ movie.meta.original_title }
				year={ movie.meta.year }
				directors={ directors }
				aside={
					<Rating
						value={ movie.meta.rating }
						onChange={ ( rating ) => movie.setMeta( { rating } ) }
					/>
				}
			>
				{ movie.meta.tagline ? (
					<p className="wpmovielibrary-headbox__tagline">
						{ movie.meta.tagline }
					</p>
				) : null }
				{ snapshot ? (
					<p className="wpmovielibrary-headbox__sync">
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
						{ movie.meta.tmdb_rating ? (
							<>
								{ ' · ' }
								{ sprintf(
									/* translators: %s: TMDb rating out of 10 */
									__( 'TMDb rating %s/10', 'wpmovielibrary' ),
									Number( movie.meta.tmdb_rating ).toFixed(
										1
									)
								) }
							</>
						) : null }
						{ ' · ' }
						<Button
							variant="link"
							onClick={ () => run( tmdbId, true ) }
							isBusy={ busy }
							disabled={ locked }
						>
							{ __( 'Refresh', 'wpmovielibrary' ) }
						</Button>
						{ ' · ' }
						<Button
							variant="link"
							onClick={ () => setSearching( true ) }
							disabled={ locked }
						>
							{ __( 'Change movie', 'wpmovielibrary' ) }
						</Button>
					</p>
				) : null }
			</Headbox>

			{ details }

			{ cast.length ? (
				<Section
					title={ __( 'Cast', 'wpmovielibrary' ) }
					count={ cast.length }
					className="is-cast"
				>
					<Casting
						cast={ cast }
						actors={ movie.actors }
						actorTerm={ movie.actorTerm }
					/>
				</Section>
			) : null }

			{ crew.length ? (
				<Section
					title={ __( 'Crew', 'wpmovielibrary' ) }
					className="is-crew"
				>
					<Crew crew={ crew } />
				</Section>
			) : null }

			{ snapshot ? (
				<ImagesSection
					// Another movie, other filters.
					key={ `poster-${ tmdbId }` }
					type="poster"
					title={ __( 'Posters', 'wpmovielibrary' ) }
					list={ posters }
					downloaded={ movie.images }
					currentId={ movie.featuredId }
					downloadImage={ movie.downloadImage }
					chooseImage={ movie.chooseImage }
					onDownload={ onDownload }
					disabled={ busy || stale }
				/>
			) : null }

			{ snapshot ? (
				<ImagesSection
					// Another movie, other filters.
					key={ `backdrop-${ tmdbId }` }
					type="backdrop"
					title={ __( 'Backdrops', 'wpmovielibrary' ) }
					list={ backdrops }
					downloaded={ movie.images }
					currentId={ movie.backdropId }
					downloadImage={ movie.downloadImage }
					chooseImage={ movie.chooseImage }
					onDownload={ onDownload }
					disabled={ busy || stale }
				/>
			) : null }
		</div>
	);
}
