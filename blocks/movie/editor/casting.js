/**
 * The cast from the TMDb snapshot. Actors in the movie's actor taxonomy are
 * shown plainly, the others faded; a click adds or removes one. The
 * taxonomy keeps the billing order; actors added by hand stay after.
 */
import { Button, Notice, Spinner } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { META_PREFIX, TMDB_IMAGES } from './settings';

const SHOWN = 18;

export default function Casting( { cast, actors, actorTerm } ) {
	const [ all, setAll ] = useState( false );
	const [ busy, setBusy ] = useState( 0 );
	const [ error, setError ] = useState( '' );

	const tmdbId = ( term ) =>
		Number( term.meta?.[ META_PREFIX + 'tmdb_id' ] ) || 0;
	const termFor = ( member ) =>
		actors.terms.find(
			( term ) =>
				( tmdbId( term ) && tmdbId( term ) === member.id ) ||
				term.name.toLowerCase() === member.name.toLowerCase()
		);

	// Cast members in billing order, then the actors added by hand.
	const order = ( ids, terms ) => {
		const rank = ( id ) => {
			const term = terms.find( ( t ) => t.id === id );
			const index = term
				? cast.findIndex(
						( member ) =>
							( tmdbId( term ) &&
								tmdbId( term ) === member.id ) ||
							term.name.toLowerCase() ===
								member.name.toLowerCase()
					)
				: -1;
			return -1 === index ? cast.length + ids.indexOf( id ) : index;
		};
		return [ ...ids ].sort( ( a, b ) => rank( a ) - rank( b ) );
	};

	const toggle = async ( member ) => {
		const term = termFor( member );
		setError( '' );
		if ( term ) {
			actors.setIds( actors.ids.filter( ( id ) => id !== term.id ) );
			return;
		}
		setBusy( member.id );
		try {
			const added = await actorTerm( member.name, member.id );
			if ( added && ! actors.ids.includes( added.id ) ) {
				actors.setIds(
					order(
						[ ...actors.ids, added.id ],
						[ ...actors.terms, added ]
					)
				);
			}
		} catch ( failure ) {
			setError( failure.message );
		} finally {
			setBusy( 0 );
		}
	};

	const shown = all ? cast : cast.slice( 0, SHOWN );
	const others = actors.terms.filter(
		( term ) =>
			! cast.some(
				( member ) =>
					( tmdbId( term ) && tmdbId( term ) === member.id ) ||
					term.name.toLowerCase() === member.name.toLowerCase()
			)
	);

	return (
		<div className="wpmovielibrary-casting">
			{ error ? (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) : null }
			<p className="wpmovielibrary-editor-hint">
				{ __(
					"Faded actors are not in the movie's actors. Click an actor to add or remove them.",
					'wpmovielibrary'
				) }
			</p>
			<ul className="wpmovielibrary-casting__grid">
				{ shown.map( ( member, index ) => {
					const listed = !! termFor( member );
					return (
						<li
							// The snapshot drops credit_id: an actor may
							// play two parts with the same name.
							key={ `${ member.id }-${ index }` }
						>
							<button
								type="button"
								className={ `wpmovielibrary-person${
									listed ? ' is-listed' : ''
								}` }
								aria-pressed={ listed }
								onClick={ () => toggle( member ) }
								disabled={ !! busy }
							>
								<span className="wpmovielibrary-person__picture">
									{ member.profile_path ? (
										<img
											src={
												TMDB_IMAGES +
												'w185' +
												member.profile_path
											}
											alt=""
											loading="lazy"
										/>
									) : null }
									{ busy === member.id ? <Spinner /> : null }
								</span>
								<span className="wpmovielibrary-person__name">
									{ member.name }
								</span>
								{ member.character ? (
									<span className="wpmovielibrary-person__role">
										{ member.character }
									</span>
								) : null }
							</button>
						</li>
					);
				} ) }
			</ul>
			{ cast.length > SHOWN ? (
				<Button variant="secondary" onClick={ () => setAll( ! all ) }>
					{ all
						? __( 'Show less', 'wpmovielibrary' )
						: sprintf(
								/* translators: %d: number of cast members */
								__(
									'Show the whole cast (%d)',
									'wpmovielibrary'
								),
								cast.length
							) }
				</Button>
			) : null }
			{ others.length ? (
				<div className="wpmovielibrary-casting__others">
					<span className="wpmovielibrary-details__label">
						{ __( 'Also listed', 'wpmovielibrary' ) }
					</span>
					<ul className="wpmovielibrary-chips">
						{ others.map( ( term ) => (
							<li key={ term.id }>{ term.name }</li>
						) ) }
					</ul>
				</div>
			) : null }
		</div>
	);
}
