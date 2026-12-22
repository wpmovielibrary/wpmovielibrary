/**
 * The crew from the TMDb snapshot, by department. Read only: credits are
 * corrected on TMDb, then the movie refreshed. Directors are also a
 * taxonomy, edited as such.
 */
import { __ } from '@wordpress/i18n';

import { TMDB_IMAGES } from './settings';

// The snapshot keeps key jobs only (`wpmovielibrary/snapshot/crew_jobs`);
// jobs a site adds go to "Other".
const DEPARTMENTS = () => [
	{
		label: __( 'Directing', 'wpmovielibrary' ),
		jobs: { Director: __( 'Director', 'wpmovielibrary' ) },
	},
	{
		label: __( 'Writing', 'wpmovielibrary' ),
		jobs: {
			Screenplay: __( 'Screenplay', 'wpmovielibrary' ),
			Writer: __( 'Writer', 'wpmovielibrary' ),
			Story: __( 'Story', 'wpmovielibrary' ),
			Novel: __( 'Novel', 'wpmovielibrary' ),
			Characters: __( 'Characters', 'wpmovielibrary' ),
		},
	},
	{
		label: __( 'Production', 'wpmovielibrary' ),
		jobs: {
			Producer: __( 'Producer', 'wpmovielibrary' ),
			'Executive Producer': __( 'Executive producer', 'wpmovielibrary' ),
			Casting: __( 'Casting', 'wpmovielibrary' ),
		},
	},
	{
		label: __( 'Photography', 'wpmovielibrary' ),
		jobs: {
			'Director of Photography': __(
				'Director of photography',
				'wpmovielibrary'
			),
		},
	},
	{
		label: __( 'Music', 'wpmovielibrary' ),
		jobs: {
			'Original Music Composer': __( 'Composer', 'wpmovielibrary' ),
		},
	},
	{
		label: __( 'Editing', 'wpmovielibrary' ),
		jobs: { Editor: __( 'Editor', 'wpmovielibrary' ) },
	},
	{
		label: __( 'Art and costumes', 'wpmovielibrary' ),
		jobs: {
			'Production Design': __( 'Production design', 'wpmovielibrary' ),
			'Art Direction': __( 'Art direction', 'wpmovielibrary' ),
			'Costume Design': __( 'Costume design', 'wpmovielibrary' ),
		},
	},
];

// One entry per person, with all their jobs in the department.
function people( members, jobs ) {
	const found = new Map();
	for ( const { id, name, job, profile_path: picture } of members ) {
		const person = found.get( id ) || { id, name, picture, jobs: [] };
		const label = jobs[ job ] || job;
		if ( ! person.jobs.includes( label ) ) {
			person.jobs.push( label );
		}
		found.set( id, person );
	}
	return [ ...found.values() ];
}

export default function Crew( { crew } ) {
	const departments = DEPARTMENTS();
	const known = departments.flatMap( ( { jobs } ) => Object.keys( jobs ) );
	const groups = [
		...departments.map( ( { label, jobs } ) => ( {
			label,
			// In the order of the jobs, then TMDb's.
			people: people(
				Object.keys( jobs ).flatMap( ( job ) =>
					crew.filter( ( member ) => job === member.job )
				),
				jobs
			),
		} ) ),
		{
			label: __( 'Other', 'wpmovielibrary' ),
			people: people(
				crew.filter( ( { job } ) => ! known.includes( job ) ),
				{}
			),
		},
	].filter( ( group ) => group.people.length );

	return (
		<div className="wpmovielibrary-crew">
			<p className="wpmovielibrary-editor-hint">
				{ __(
					'Credits come from TMDb. To correct one, edit it on TMDb, then refresh the movie.',
					'wpmovielibrary'
				) }
			</p>
			<div className="wpmovielibrary-crew__departments">
				{ groups.map( ( group ) => (
					<div key={ group.label }>
						<h3 className="wpmovielibrary-details__label">
							{ group.label }
						</h3>
						<ul>
							{ group.people.map( ( person ) => (
								<li
									key={ person.id }
									className="wpmovielibrary-crew__person"
								>
									<span className="wpmovielibrary-crew__picture">
										{ person.picture ? (
											<img
												src={
													TMDB_IMAGES +
													'w185' +
													person.picture
												}
												alt=""
												loading="lazy"
											/>
										) : null }
									</span>
									<span>
										<a
											href={ `https://www.themoviedb.org/person/${ person.id }` }
											target="_blank"
											rel="noreferrer noopener"
										>
											{ person.name }
										</a>
										<span className="wpmovielibrary-person__role">
											{ person.jobs.join( ', ' ) }
										</span>
									</span>
								</li>
							) ) }
						</ul>
					</div>
				) ) }
			</div>
		</div>
	);
}
