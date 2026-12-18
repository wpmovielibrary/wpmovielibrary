/**
 * TMDb search: prefilled from the post title, accepts direct ids
 * (`tt0137523`, `tmdb:550`), shows posters to pick from, then the movie's
 * headbox to confirm.
 */
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import { Button, Notice, SearchControl, Spinner } from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import Headbox from './headbox';
import { TMDB_IMAGES } from './settings';

export default function Search( { initialQuery, onImport, onCancel, busy } ) {
	const [ query, setQuery ] = useState( initialQuery || '' );
	const [ results, setResults ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ loading, setLoading ] = useState( false );
	const [ picked, setPicked ] = useState( null );
	const latest = useRef( 0 );

	// Stable: useDebounce cancels the pending call when its callback changes.
	const run = useCallback( async ( value ) => {
		const term = value.trim();
		if ( ! term ) {
			setResults( null );
			return;
		}
		const request = ++latest.current;
		setLoading( true );
		setError( '' );
		try {
			const response = await apiFetch( {
				path: addQueryArgs( '/wpmovielibrary/v1/tmdb/search', {
					query: term,
				} ),
			} );
			if ( request === latest.current ) {
				setResults( response.results );
			}
		} catch ( failure ) {
			if ( request === latest.current ) {
				setError( failure.message );
				setResults( null );
			}
		} finally {
			if ( request === latest.current ) {
				setLoading( false );
			}
		}
	}, [] );

	const debounced = useDebounce( run, 400 );

	// First search with the post title, without waiting for typing.
	useEffect( () => {
		run( query );
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	if ( picked ) {
		return (
			<div className="wpmovielibrary-search is-preview">
				<Headbox
					backdrop={
						picked.backdrop_path
							? TMDB_IMAGES + 'w1280' + picked.backdrop_path
							: ''
					}
					poster={
						picked.poster_path
							? TMDB_IMAGES + 'w342' + picked.poster_path
							: ''
					}
					title={ picked.title }
					originalTitle={ picked.original_title }
					year={ picked.year }
				>
					<p className="wpmovielibrary-headbox__overview">
						{ picked.overview }
					</p>
					<div className="wpmovielibrary-editor-actions">
						<Button
							variant="primary"
							onClick={ () => onImport( picked.tmdb_id ) }
							isBusy={ busy }
							disabled={ busy }
						>
							{ __( 'Import this movie', 'wpmovielibrary' ) }
						</Button>
						<Button
							variant="tertiary"
							onClick={ () => setPicked( null ) }
							disabled={ busy }
						>
							{ __( 'Back to the results', 'wpmovielibrary' ) }
						</Button>
					</div>
				</Headbox>
			</div>
		);
	}

	return (
		<div className="wpmovielibrary-search">
			<div className="wpmovielibrary-search__form">
				<SearchControl
					__nextHasNoMarginBottom
					label={ __( 'Search TMDb', 'wpmovielibrary' ) }
					placeholder={ __( 'Movie title', 'wpmovielibrary' ) }
					value={ query }
					onChange={ ( value ) => {
						setQuery( value );
						debounced( value );
					} }
				/>
				<p className="wpmovielibrary-editor-hint">
					{ __(
						'Search by title, IMDb id (tt0137523) or TMDb id (tmdb:550).',
						'wpmovielibrary'
					) }
				</p>
				{ onCancel ? (
					<Button variant="tertiary" onClick={ onCancel }>
						{ __( 'Cancel', 'wpmovielibrary' ) }
					</Button>
				) : null }
			</div>
			{ loading ? <Spinner /> : null }
			{ error ? (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) : null }
			{ results && ! results.length ? (
				<p className="wpmovielibrary-search__empty">
					{ __(
						'No movie found. Try another title, or an IMDb or TMDb id.',
						'wpmovielibrary'
					) }
				</p>
			) : null }
			{ results?.length ? (
				<ul className="wpmovielibrary-search__results">
					{ results.map( ( movie ) => (
						<li key={ movie.tmdb_id }>
							<button
								type="button"
								className="wpmovielibrary-search__result"
								onClick={ () => setPicked( movie ) }
							>
								<span className="wpmovielibrary-search__poster">
									{ movie.poster_path ? (
										<img
											src={
												TMDB_IMAGES +
												'w185' +
												movie.poster_path
											}
											alt=""
											loading="lazy"
										/>
									) : null }
								</span>
								<span className="wpmovielibrary-search__title">
									{ movie.title }
								</span>
								<span className="wpmovielibrary-search__year">
									{ movie.year || '—' }
								</span>
							</button>
						</li>
					) ) }
				</ul>
			) : null }
			<p className="wpmovielibrary-editor-credit">
				{ sprintf(
					/* translators: %s: TMDb */
					__( 'Data and images from %s.', 'wpmovielibrary' ),
					'TMDb'
				) }
			</p>
		</div>
	);
}
