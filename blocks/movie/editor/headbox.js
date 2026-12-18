/**
 * The movie's headbox: backdrop, poster, title, year and directors, with
 * room for actions (sync line, rating, preview buttons).
 */
import { __ } from '@wordpress/i18n';

export default function Headbox( {
	backdrop,
	poster,
	title,
	originalTitle,
	year,
	directors,
	aside,
	children,
} ) {
	return (
		<div className="wpmovielibrary-headbox">
			<div
				className={ `wpmovielibrary-headbox__backdrop${
					backdrop ? '' : ' is-empty'
				}` }
			>
				{ backdrop ? <img src={ backdrop } alt="" /> : null }
			</div>
			<div className="wpmovielibrary-headbox__main">
				<div className="wpmovielibrary-headbox__poster">
					{ poster ? (
						<img src={ poster } alt="" />
					) : (
						<span className="wpmovielibrary-headbox__no-poster">
							{ __( 'No poster', 'wpmovielibrary' ) }
						</span>
					) }
				</div>
				<div className="wpmovielibrary-headbox__body">
					<h2 className="wpmovielibrary-headbox__title">
						{ title || __( 'Untitled', 'wpmovielibrary' ) }
						{ year ? (
							<span className="wpmovielibrary-headbox__year">
								{ year }
							</span>
						) : null }
					</h2>
					{ originalTitle && originalTitle !== title ? (
						<p className="wpmovielibrary-headbox__original">
							{ originalTitle }
						</p>
					) : null }
					{ directors ? (
						<p className="wpmovielibrary-headbox__directors">
							<span>
								{ __( 'Directed by', 'wpmovielibrary' ) }
							</span>{ ' ' }
							{ directors }
						</p>
					) : null }
					{ children }
				</div>
				{ aside ? (
					<div className="wpmovielibrary-headbox__aside">
						{ aside }
					</div>
				) : null }
			</div>
		</div>
	);
}
