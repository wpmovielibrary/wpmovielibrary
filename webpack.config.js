/**
 * The default wp-scripts build (blocks found by their block.json),
 * plus the movie editor for the classic editor's meta box: it belongs to no
 * block, so the default configuration does not find it.
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: () => ( {
		...defaultConfig.entry(),
		'movie/metabox': path.resolve( __dirname, 'blocks/movie/metabox.js' ),
	} ),
};
