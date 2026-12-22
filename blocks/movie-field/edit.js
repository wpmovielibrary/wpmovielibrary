/**
 * Movie data block, in the editor: the name of the data stands for its
 * value, which depends on the movie shown.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { FIELDS } from './settings';

// Data that may hold links to terms.
const LINKED = [
	'year',
	'release_date',
	'director',
	'cast',
	'genres',
	'collection',
	'status',
	'media',
	'format',
	'language',
	'subtitles',
	'certification',
	'production_countries',
	'production_companies',
	'spoken_languages',
];

export default function Edit( { attributes, setAttributes } ) {
	const { field, showLabel, links } = attributes;
	const label = FIELDS.find( ( { key } ) => key === field )?.label || field;
	const isBackdrop = 'backdrop' === field;

	return (
		<div { ...useBlockProps( { className: `is-field-${ field }` } ) }>
			<InspectorControls>
				<PanelBody title={ __( 'Movie data', 'wpmovielibrary' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Data', 'wpmovielibrary' ) }
						help={ __(
							'A movie without it shows nothing here.',
							'wpmovielibrary'
						) }
						options={ FIELDS.map( ( choice ) => ( {
							value: choice.key,
							label: choice.label,
						} ) ) }
						value={ field }
						onChange={ ( value ) =>
							setAttributes( { field: value } )
						}
					/>
					{ ! isBackdrop ? (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Show the name', 'wpmovielibrary' ) }
							checked={ showLabel }
							onChange={ ( value ) =>
								setAttributes( { showLabel: value } )
							}
						/>
					) : null }
					{ LINKED.includes( field ) ? (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Link to the archives',
								'wpmovielibrary'
							) }
							checked={ links }
							onChange={ ( value ) =>
								setAttributes( { links: value } )
							}
						/>
					) : null }
				</PanelBody>
			</InspectorControls>
			{ showLabel && ! isBackdrop ? (
				<>
					<span className="wpmovielibrary-field-label">
						{ label }
					</span>{ ' ' }
				</>
			) : null }
			<span
				className={
					isBackdrop
						? 'wpmovielibrary-field-value is-image'
						: 'wpmovielibrary-field-value'
				}
			>
				{ showLabel && ! isBackdrop ? '…' : label }
			</span>
		</div>
	);
}
