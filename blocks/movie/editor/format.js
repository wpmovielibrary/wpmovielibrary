/**
 * Display formatting for the movie editor's read mode.
 */
import { dateI18n, getSettings } from '@wordpress/date';
import { __, sprintf } from '@wordpress/i18n';

/**
 * The site's locale as a BCP 47 tag (`fr_FR` → `fr-FR`), not the browser's.
 *
 * WordPress locales may carry a suffix that is no valid tag (`pt_PT_ao90`,
 * `de_DE_formal`), which makes `Intl` throw: trailing parts are dropped
 * until a tag is accepted, else the browser's locale is used.
 *
 * @param {string} locale WordPress locale.
 * @return {string|undefined} Locale tag, undefined for the browser's.
 */
function toLanguageTag( locale ) {
	const parts = String( locale || '' )
		.split( /[_-]/ )
		.filter( Boolean );
	while ( parts.length ) {
		try {
			return Intl.getCanonicalLocales( parts.join( '-' ) )[ 0 ];
		} catch {
			parts.pop();
		}
	}
	return undefined;
}

const LOCALE = toLanguageTag( getSettings().l10n?.locale );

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

function displayName( type, code ) {
	if ( ! code ) {
		return '';
	}
	try {
		return new Intl.DisplayNames( LOCALE, { type } ).of( code ) || code;
	} catch {
		return code;
	}
}

export const language = ( code ) => displayName( 'language', code );

export const country = ( code ) => displayName( 'region', code );
