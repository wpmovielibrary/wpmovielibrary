/**
 * Movie data block: one piece of data of the movie around it.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import { FIELDS, COMPOSE } from './settings';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic block: rendered by render.php.
	save: () => null,
	// Each piece of data under its own name; in the inserter only where cards
	// and templates are made.
	variations: FIELDS.map( ( { key, label } ) => ( {
		name: key,
		title: label,
		attributes: { field: key },
		isActive: [ 'field' ],
		scope: COMPOSE ? [ 'inserter' ] : [],
	} ) ),
} );
