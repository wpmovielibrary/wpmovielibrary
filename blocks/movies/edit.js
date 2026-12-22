/**
 * Movie grid block, in the editor: its settings, and the movies as the
 * site shows them.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	Flex,
	PanelBody,
	RadioControl,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import metadata from './block.json';
import TermFilter from './term-filter';

// Printed by `Registrars\Blocks::grid_settings()`.
const { taxonomies = [] } = window.wpmovielibraryMovieGrid || {};

const ORDERS = [
	[ 'date/desc', __( 'Latest additions first', 'wpmovielibrary' ) ],
	[ 'date/asc', __( 'Oldest additions first', 'wpmovielibrary' ) ],
	[ 'title/asc', __( 'Title, A to Z', 'wpmovielibrary' ) ],
	[ 'title/desc', __( 'Title, Z to A', 'wpmovielibrary' ) ],
	[ 'year/desc', __( 'Year, newest first', 'wpmovielibrary' ) ],
	[ 'year/asc', __( 'Year, oldest first', 'wpmovielibrary' ) ],
	[ 'rating/desc', __( 'My rating, best first', 'wpmovielibrary' ) ],
	[ 'rating/asc', __( 'My rating, lowest first', 'wpmovielibrary' ) ],
	[ 'runtime/desc', __( 'Runtime, longest first', 'wpmovielibrary' ) ],
	[ 'runtime/asc', __( 'Runtime, shortest first', 'wpmovielibrary' ) ],
].map( ( [ value, label ] ) => ( { value, label } ) );

// One end of the year range; empty, that end is open.
function YearControl( { label, value, onChange } ) {
	return (
		<TextControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			type="number"
			min={ 1870 }
			max={ 2100 }
			label={ label }
			value={ value ?? '' }
			onChange={ ( year ) =>
				onChange( parseInt( year, 10 ) || undefined )
			}
		/>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		display,
		columns,
		number,
		pagination,
		orderby,
		order,
		terms,
		yearFrom,
		yearTo,
		rating,
	} = attributes;
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );

	const setTerms = ( key, ids ) => {
		const { [ key ]: previous, ...others } = terms;
		setAttributes( {
			terms: ids.length ? { ...others, [ key ]: ids } : others,
		} );
	};

	const filter = ( taxonomy ) => (
		<TermFilter
			key={ taxonomy.key }
			taxonomy={ taxonomy }
			ids={ terms[ taxonomy.key ] }
			onChange={ ( ids ) => setTerms( taxonomy.key, ids ) }
		/>
	);
	const others = taxonomies.filter( ( { main } ) => ! main );

	const toggle = ( key, label ) => (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			checked={ attributes[ key ] }
			onChange={ set( key ) }
		/>
	);

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Display', 'wpmovielibrary' ) }>
					<RadioControl
						label={ __( 'Show movies as', 'wpmovielibrary' ) }
						selected={ display }
						options={ [
							{
								value: 'posters',
								label: __( 'Posters', 'wpmovielibrary' ),
							},
							{
								value: 'cards',
								label: __( 'Cards', 'wpmovielibrary' ),
								description: __(
									'Full movie cards, in the style chosen in the plugin settings.',
									'wpmovielibrary'
								),
							},
						] }
						onChange={ set( 'display' ) }
					/>
					{ 'posters' === display ? (
						<>
							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Columns', 'wpmovielibrary' ) }
								min={ 1 }
								max={ 8 }
								value={ columns }
								onChange={ set( 'columns' ) }
							/>
							{ toggle(
								'showTitle',
								__( 'Show titles', 'wpmovielibrary' )
							) }
							{ toggle(
								'showYear',
								__( 'Show years', 'wpmovielibrary' )
							) }
							{ toggle(
								'showGenres',
								__( 'Show genres', 'wpmovielibrary' )
							) }
							{ toggle(
								'showRating',
								__( 'Show my ratings', 'wpmovielibrary' )
							) }
						</>
					) : null }
				</PanelBody>
				<PanelBody title={ __( 'Movies', 'wpmovielibrary' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Order', 'wpmovielibrary' ) }
						options={ ORDERS }
						value={ `${ orderby }/${ order }` }
						onChange={ ( value ) => {
							const [ by, direction ] = value.split( '/' );
							setAttributes( { orderby: by, order: direction } );
						} }
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={
							pagination
								? __( 'Movies per page', 'wpmovielibrary' )
								: __( 'Number of movies', 'wpmovielibrary' )
						}
						min={ 1 }
						max={ 100 }
						value={ number }
						onChange={ set( 'number' ) }
					/>
					{ toggle(
						'pagination',
						__( 'Split into pages', 'wpmovielibrary' )
					) }
				</PanelBody>
				<PanelBody
					title={ __( 'Filters', 'wpmovielibrary' ) }
					className="wpmovielibrary-grid-filters"
				>
					<Flex direction="column" align="stretch" gap={ 4 }>
						{ taxonomies
							.filter( ( { main } ) => main )
							.map( filter ) }
						<YearControl
							label={ __( 'From year', 'wpmovielibrary' ) }
							value={ yearFrom }
							onChange={ set( 'yearFrom' ) }
						/>
						<YearControl
							label={ __( 'To year', 'wpmovielibrary' ) }
							value={ yearTo }
							onChange={ set( 'yearTo' ) }
						/>
						<RangeControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Lowest rating', 'wpmovielibrary' ) }
							help={ __(
								'My rating, out of 5. 0 also shows the movies not rated.',
								'wpmovielibrary'
							) }
							min={ 0 }
							max={ 5 }
							step={ 0.5 }
							value={ rating }
							onChange={ set( 'rating' ) }
						/>
					</Flex>
				</PanelBody>
				{ others.length ? (
					<PanelBody
						title={ __( 'More filters', 'wpmovielibrary' ) }
						initialOpen={ false }
					>
						<Flex direction="column" align="stretch" gap={ 4 }>
							{ others.map( filter ) }
						</Flex>
					</PanelBody>
				) : null }
			</InspectorControls>
			<Disabled>
				<ServerSideRender
					block={ metadata.name }
					attributes={ attributes }
					skipBlockSupportAttributes
				/>
			</Disabled>
		</div>
	);
}
