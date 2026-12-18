/**
 * Widget menus: open the chosen link.
 */
document.addEventListener( 'change', ( event ) => {
	const select = event.target.closest(
		'select[data-wpmovielibrary-navigate]'
	);
	if ( select && select.value ) {
		window.location.assign( select.value );
	}
} );
