/**
 * TMDb search: prefilled from the post title, accepts direct ids
 * (`tt0137523`, `tmdb:550`), shows results to pick from, then a preview to
 * confirm.
 */
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import { Button, Notice, SearchControl, Spinner } from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { TMDB_IMAGES } from './use-movie';

function Poster( { path, size = 'w92', alt = '' } ) {
	return path ? (
		<img
			className="wpmovielibrary-movie-block__poster"
			src={ TMDB_IMAGES + size + path }
			alt={ alt }
			loading="lazy"
		/>
	) : (
		<span
			className="wpmovielibrary-movie-block__poster is-empty"
			aria-hidden="true"
		/>
	);
}

export { Poster };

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
			<div className="wpmovielibrary-movie-block__preview">
				<Poster
					path={ picked.poster_path }
					size="w185"
					alt={ picked.title }
				/>
				<div className="wpmovielibrary-movie-block__preview-body">
					<h3>
						{ picked.title }
						{ picked.year ? (
							<span className="wpmovielibrary-movie-block__year">
								{ ' ' }
								({ picked.year })
							</span>
						) : null }
					</h3>
					{ picked.original_title &&
					picked.original_title !== picked.title ? (
						<p className="wpmovielibrary-movie-block__original">
							{ picked.original_title }
						</p>
					) : null }
					<p className="wpmovielibrary-movie-block__overview">
						{ picked.overview }
					</p>
					<div className="wpmovielibrary-movie-block__actions">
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
				</div>
			</div>
		);
	}

	return (
		<div className="wpmovielibrary-movie-block__search">
			<SearchControl
				__nextHasNoMarginBottom
				label={ __( 'Search TMDb', 'wpmovielibrary' ) }
				placeholder={ __(
					'Title, IMDb id (tt0137523) or TMDb id (tmdb:550)',
					'wpmovielibrary'
				) }
				value={ query }
				onChange={ ( value ) => {
					setQuery( value );
					debounced( value );
				} }
			/>
			{ loading ? <Spinner /> : null }
			{ error ? (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) : null }
			{ results && ! results.length ? (
				<p className="wpmovielibrary-movie-block__empty">
					{ __(
						'No movie found. Try another title, or an IMDb or TMDb id.',
						'wpmovielibrary'
					) }
				</p>
			) : null }
			{ results?.length ? (
				<ul className="wpmovielibrary-movie-block__results">
					{ results.map( ( movie ) => (
						<li key={ movie.tmdb_id }>
							<button
								type="button"
								onClick={ () => setPicked( movie ) }
							>
								<Poster path={ movie.poster_path } alt="" />
								<span className="wpmovielibrary-movie-block__result-title">
									{ movie.title }
									{ movie.year ? (
										<span className="wpmovielibrary-movie-block__year">
											{ ' ' }
											({ movie.year })
										</span>
									) : null }
								</span>
								{ movie.original_title &&
								movie.original_title !== movie.title ? (
									<span className="wpmovielibrary-movie-block__original">
										{ movie.original_title }
									</span>
								) : null }
							</button>
						</li>
					) ) }
				</ul>
			) : null }
			{ onCancel ? (
				<Button variant="tertiary" onClick={ onCancel }>
					{ __( 'Cancel', 'wpmovielibrary' ) }
				</Button>
			) : null }
			<p className="wpmovielibrary-movie-block__credit">
				{ sprintf(
					/* translators: %s: TMDb */
					__( 'Data and images from %s.', 'wpmovielibrary' ),
					'TMDb'
				) }
			</p>
		</div>
	);
}
