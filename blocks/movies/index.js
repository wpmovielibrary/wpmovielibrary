/**
 * Movie grid block: published movies as posters or cards.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic block: rendered by render.php.
	save: () => null,
} );
