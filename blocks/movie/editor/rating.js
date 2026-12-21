/**
 * The personal rating: five stars by half steps (0.5–5); none = not rated.
 */
import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

const STEPS = [ 0.5, 1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5 ];

// 0.5 → "0,5" in French: the decimal separator of the admin language.
const localized = ( value ) =>
	new Intl.NumberFormat( document.documentElement.lang || undefined, {
		maximumFractionDigits: 1,
	} ).format( value );

export default function Rating( { value, onChange } ) {
	const rating = Number( value ) || 0;
	// The rating a click would give, previewed while hovering.
	const [ hover, setHover ] = useState( 0 );

	return (
		<div className="wpmovielibrary-rating">
			<span className="wpmovielibrary-details__label">
				{ __( 'Your rating', 'wpmovielibrary' ) }
			</span>
			<div
				className="wpmovielibrary-rating__stars"
				role="group"
				aria-label={ __( 'Your rating', 'wpmovielibrary' ) }
				style={ { '--wpmovielibrary-rating': ( hover || rating ) / 5 } }
				onMouseLeave={ () => setHover( 0 ) }
			>
				{ STEPS.map( ( step ) => (
					<button
						key={ step }
						type="button"
						className="wpmovielibrary-rating__step"
						aria-pressed={ step === rating }
						aria-label={ sprintf(
							/* translators: %s: rating */
							__( 'Rate %s out of 5', 'wpmovielibrary' ),
							localized( step )
						) }
						onMouseEnter={ () => setHover( step ) }
						onFocus={ () => setHover( step ) }
						onBlur={ () => setHover( 0 ) }
						onClick={ () => onChange( step ) }
					/>
				) ) }
			</div>
			<span className="wpmovielibrary-rating__value">
				{ rating
					? sprintf(
							/* translators: %s: rating */
							__( '%s / 5', 'wpmovielibrary' ),
							localized( rating )
						)
					: __( 'Not rated', 'wpmovielibrary' ) }
				{ rating ? (
					<Button variant="link" onClick={ () => onChange( null ) }>
						{ __( 'Clear', 'wpmovielibrary' ) }
					</Button>
				) : null }
			</span>
		</div>
	);
}
