/**
 * Display formatting for the movie editor's read mode.
 */
import { dateI18n, getSettings } from '@wordpress/date';
import { __, sprintf } from '@wordpress/i18n';

// The site's locale (`fr_FR` → `fr-FR`), not the browser's.
const LOCALE = ( getSettings().l10n?.locale || 'en_US' ).replace( '_', '-' );

export function runtime( minutes ) {
	const total = Number( minutes ) || 0;
	if ( ! total ) {
		return '';
	}
	const hours = Math.floor( total / 60 );
	const rest = total % 60;
	if ( ! hours ) {
		/* translators: %d: minutes */
		return sprintf( __( '%d min', 'wpmovielibrary' ), rest );
	}
	return sprintf(
		/* translators: 1: hours, 2: minutes */
		__( '%1$d h %2$02d min', 'wpmovielibrary' ),
		hours,
		rest
	);
}

// TMDb budgets and revenues are in US dollars.
export function money( value ) {
	const amount = Number( value ) || 0;
	if ( ! amount ) {
		return '';
	}
	return new Intl.NumberFormat( LOCALE, {
		style: 'currency',
		currency: 'USD',
		maximumFractionDigits: 0,
	} ).format( amount );
}

export function date( value ) {
	if ( ! value ) {
		return '';
	}
	// Noon, so that no timezone moves the day.
	return dateI18n(
		getSettings().formats?.date || 'F j, Y',
		`${ value }T12:00:00`
	);
}

export function language( code ) {
	if ( ! code ) {
		return '';
	}
	try {
		return (
			new Intl.DisplayNames( LOCALE, { type: 'language' } ).of( code ) ||
			code
		);
	} catch {
		return code;
	}
}
