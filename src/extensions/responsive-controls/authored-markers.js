/**
 * Marks, on the editor wrapper, which registered attributes a block has authored.
 *
 * The front end gets the same classes from `authored_marker_classes()` in PHP.
 * Consumer stylesheets gate the rules that read a parent's context carriers on
 * them, so a chain such as `var(--spectra-background-color-hover) !important`
 * only exists where someone set that colour.
 *
 * @since x.x.x
 */

/**
 * WordPress dependencies.
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { addFilter } from '@wordpress/hooks';

/**
 * Internal dependencies.
 */
import { getBlockResponsiveKeys } from './utils/helpers';

const toKebab = ( key ) => key.replace( /([a-z0-9])([A-Z])/g, '$1-$2' ).toLowerCase();

const hasValue = ( value ) => {
	if ( value === undefined || value === null || value === '' ) {
		return false;
	}
	if ( typeof value === 'object' ) {
		return Object.keys( value ).length > 0;
	}
	return true;
};

/**
 * The marker classes for a block, from its root attributes, core's viewport
 * states and the legacy device buckets.
 *
 * @param {string} blockName  The block name.
 * @param {Object} attributes The block's attributes.
 * @return {string[]} The classes, possibly empty.
 */
export const authoredMarkerClasses = ( blockName, attributes = {} ) => {
	const style = attributes.style || {};
	const buckets = attributes.responsiveControls || {};

	return getBlockResponsiveKeys( blockName, true )
		.filter(
			( key ) =>
				hasValue( attributes[ key ] ) ||
				hasValue( style[ '@tablet' ]?.[ key ] ) ||
				hasValue( style[ '@mobile' ]?.[ key ] ) ||
				Object.values( buckets ).some(
					( bucket ) => bucket && typeof bucket === 'object' && hasValue( bucket[ key ] )
				)
		)
		.map( ( key ) => `spectra-has-${ toKebab( key ) }` );
};

const withAuthoredMarkers = createHigherOrderComponent(
	( BlockListBlock ) => ( props ) => {
		const classes = authoredMarkerClasses( props.name, props.attributes );

		if ( ! classes.length ) {
			return <BlockListBlock { ...props } />;
		}

		return (
			<BlockListBlock
				{ ...props }
				className={ [ props.className, ...classes ].filter( Boolean ).join( ' ' ) }
			/>
		);
	},
	'withAuthoredMarkers'
);

addFilter( 'editor.BlockListBlock', 'spectra/responsive-controls/authored-markers', withAuthoredMarkers );
