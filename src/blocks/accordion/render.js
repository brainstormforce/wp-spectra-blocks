/**
 * External dependencies.
 */
import {
	useBlockProps,
	InnerBlocks,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { memo, useMemo, useEffect } from '@wordpress/element';
import { useSelect } from '@wordpress/data';

/**
 * Internal dependencies
 */
import {
	colourVarStyles,
	getResponsivePreviewCss,
} from '@spectra-helpers/responsive-preview';
import { resolvePaletteSlug } from '@spectra-helpers/palette-slug';
import {
	HEADER_COLOUR_VARS_SECONDARY,
	ITEM_HOVER_VARS,
} from '@spectra-helpers/nested-colour-carriers';
import { innerBlockTemplateProps } from '@spectra-helpers/inner-block-template';

// Setting the file based constants.
const accordionCount = 3;

/**
 * The accordion's colours, as selector-scoped style groups.
 *
 * These four values belong to the accordion but are worn by the child items, so
 * they cannot be painted inline on this block's own wrapper the way a colour
 * usually is. `textColor` reaches the items by inheritance; the three hover
 * values have to be scoped to the item, because `:hover` on the accordion would
 * fire anywhere inside it where today it fires on the one item the pointer is
 * over.
 *
 * No fallbacks: an unset value contributes no declaration, which lets the item's
 * own value — still painted inline by `accordion-child-item` — show through, and
 * keeps the band comparison honest, since the preview emits only what differs
 * from base.
 *
 * @since x.x.x
 * @param {Object} attrs The block attributes.
 * @return {Array} Selector-scoped style entries.
 */
const getAccordionColourStyles = ( attrs = {} ) => {
	const groups = [];

	/*
	 * Every carrier rides on this element and reaches the block that reads it
	 * by inheritance, overridden on the way down by any item or header setting
	 * its own. They are plain custom properties, so none of them needs a
	 * selector.
	 *
	 * The three hover carriers are applied by `accordion-child-item`'s
	 * `style.scss`, in the item's own hover states — the value belongs to the
	 * accordion, the state belongs to the item.
	 */
	const carriers = {
		...colourVarStyles( attrs, HEADER_COLOUR_VARS_SECONDARY ),
		...colourVarStyles( attrs, ITEM_HOVER_VARS ),
	};

	// A palette pick is stored as its slug; the band has no `has-*` class to
	// paint it, so it is resolved to the preset property here, as the front
	// end does in `format_colour()`.
	const own = attrs.textColor ? { color: resolvePaletteSlug( attrs.textColor ) } : {};

	if ( Object.keys( carriers ).length || Object.keys( own ).length ) {
		groups.push( { selector: '', styles: { ...carriers, ...own } } );
	}

	return groups;
};

/**
 * The base rules, which `getResponsivePreviewCss()` deliberately does not emit.
 *
 * That helper skips base because for most blocks base is the inline paint the
 * block already applies. Here there is no inline paint to apply — the values
 * land on the items, not on this wrapper — so base needs a rule of its own.
 *
 * Left without `!important`, unlike the bands: an item's OWN colour is painted
 * inline and must still win, exactly as it does on the front end.
 *
 * @since x.x.x
 * @param {string} clientId The block's client id.
 * @param {Object} attrs    The block attributes.
 * @return {string} CSS text, empty when there is nothing to emit.
 */
const getBaseColourCss = ( clientId, attrs ) =>
	getAccordionColourStyles( attrs )
		.map( ( { selector, styles } ) => {
			const declarations = Object.entries( styles )
				.map( ( [ prop, value ] ) => `${ prop.replace( /[A-Z]/g, ( c ) => `-${ c.toLowerCase() }` ) }:${ value };` )
				.join( '' );

			return `[data-block="${ clientId }"]${ selector }{${ declarations }}`;
		} )
		.join( '' );
const allowedBlocks = [
	'spectra/accordion-child-item',
];

/**
 * The Editor Block render.
 *
 * @since x.x.x
 *
 * @param {Object} props The element props.
 * @return {Element} The rendered block.
 */
const Render = ( props ) => {

	const {
		clientId,
		setAttributes,
	} = props;

	// Get currently selected block client ID - optimized version
	const { activeAccordionId } = useSelect( ( select ) => {
		const {
			getSelectedBlockClientId,
			getBlock,
			getBlockParents,
		} = select( blockEditorStore );
		
		// Get the selected block's ID.
		const selectedBlockId = getSelectedBlockClientId();
		
		if ( ! selectedBlockId ) {
			return { activeAccordionId: 0 };
		}

		// If the current selected block is the accordion itself, make the first accordion item active.
		if ( clientId === selectedBlockId ) {
			const accordionBlock = getBlock( clientId );
			const firstAccordionItem = accordionBlock?.innerBlocks?.find( 
				block => block.name === 'spectra/accordion-child-item' 
			);
			return {
				activeAccordionId: firstAccordionItem?.clientId || 0,
			};
		}
		
		// Use getBlockParents for more efficient parent traversal
		const parentIds = getBlockParents( selectedBlockId );
		
		// Check if the selected block or any of its parents belong to this accordion
		if ( parentIds.includes( clientId ) ) {
			// Find the accordion item that contains the selected block
			const accordionBlock = getBlock( clientId );
			const accordionItems = accordionBlock?.innerBlocks?.filter( 
				block => block.name === 'spectra/accordion-child-item' 
			) || [];
			
			// Find which accordion item contains the selected block
			for ( const item of accordionItems ) {
				const itemParents = getBlockParents( selectedBlockId );
				if ( item.clientId === selectedBlockId || itemParents.includes( item.clientId ) ) {
					return { activeAccordionId: item.clientId };
				}
			}
		}

		return { activeAccordionId: 0 };
	}, [ clientId ] );

	// Effect to set the active accordion whenever needed - optimized with early return
	useEffect( () => {
		// Only update if the value actually changed to prevent unnecessary re-renders
		if ( activeAccordionId !== props.attributes.activeAccordion ) {
			setAttributes( { activeAccordion: activeAccordionId } );
		}
	}, [ activeAccordionId, props.attributes.activeAccordion ] );

	// Function to get the accordion template - memoized to prevent recalculation
	const getAccordionChildTemplate = useMemo( () => {
		const childrenAccordions = [];

		for ( let i = 0; i < accordionCount; i++ ) {
			childrenAccordions.push( [ 'spectra/accordion-child-item' ] );
		}

		return childrenAccordions;
	}, [] ); // Empty dependency array since accordionCount is constant

	// Per-device preview for the canvas — see `helpers/responsive-preview.js`.
	const responsivePreviewCss =
		getBaseColourCss( clientId, props.attributes ) +
		getResponsivePreviewCss( {
			clientId,
			attributes: props.attributes,
			blockName: 'spectra/accordion',
			producers: [ getAccordionColourStyles ],
		} );

	// Use the block props, with the added CSS classes.
	const blockProps = useBlockProps();

	return (
		<div
			{ ...blockProps }
			role="tablist"
		>
			{ responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
			<InnerBlocks
				allowedBlocks={ allowedBlocks }
				{ ...innerBlockTemplateProps( getAccordionChildTemplate ) }
			/>
		</div>
	);
};

export default memo( Render );
