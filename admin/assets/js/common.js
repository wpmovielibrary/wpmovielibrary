document.addEventListener( 'DOMContentLoaded', function() {
	// Keep the Library menu open on the plugin's taxonomy screens. Plugin
	// taxonomies are all named wpmoly_{key}.
	if ( 'string' !== typeof pagenow || ! pagenow.startsWith( 'edit-wpmoly_' ) ) {
		return;
	}

	const taxonomy = pagenow.slice( 'edit-'.length );

	document.querySelectorAll( '.toplevel_page_wpmovielibrary' ).forEach( ( el ) => {
		el.classList.remove( 'wp-not-current-submenu' );
		el.classList.add( 'wp-has-current-submenu', 'wp-menu-open' );
	} );
	document.querySelectorAll( `.wp-submenu [href*="edit-tags.php?taxonomy=${ taxonomy }&post_type=movie"]` ).forEach( ( el ) => {
		el.classList.add( 'current' );
		el.parentElement.classList.add( 'current' );
	} );
} );
