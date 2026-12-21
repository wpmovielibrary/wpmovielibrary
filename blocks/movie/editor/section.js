/**
 * A collapsible section of the movie editor, with tools in its header.
 */
import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export default function Section( {
	title,
	count,
	tools,
	initialOpen = true,
	className = '',
	children,
} ) {
	const [ open, setOpen ] = useState( initialOpen );

	return (
		<section
			className={ `wpmovielibrary-editor-section ${ className } ${
				open ? 'is-open' : 'is-closed'
			}` }
		>
			<header className="wpmovielibrary-editor-section__header">
				<button
					type="button"
					className="wpmovielibrary-editor-section__title"
					aria-expanded={ open }
					onClick={ () => setOpen( ! open ) }
				>
					{ title }
					{ undefined !== count ? (
						<span className="wpmovielibrary-editor-section__count">
							{ count }
						</span>
					) : null }
				</button>
				{ open && tools ? (
					<div className="wpmovielibrary-editor-section__tools">
						{ tools }
					</div>
				) : null }
				{ /* The title is the toggle for keyboards and screen readers; this one is a pointer shortcut. */ }
				<Button
					size="small"
					tabIndex={ -1 }
					aria-hidden="true"
					icon={ open ? 'arrow-up-alt2' : 'arrow-down-alt2' }
					label={
						open
							? __( 'Collapse', 'wpmovielibrary' )
							: __( 'Expand', 'wpmovielibrary' )
					}
					onClick={ () => setOpen( ! open ) }
				/>
			</header>
			{ open ? (
				<div className="wpmovielibrary-editor-section__body">
					{ children }
				</div>
			) : null }
		</section>
	);
}
