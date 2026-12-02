/**
 * External dependencies.
 */
import { useBlockProps, InnerBlocks } from '@wordpress/block-editor';
import { memo } from '@wordpress/element';

/**
 * Internal dependencies.
 */
import { spectraClassNames } from '@spectra-helpers';
import { useSpectraStyles } from '@spectra-hooks';
import {
	colourVarStyles,
	getResponsivePreviewCss,
} from '@spectra-helpers/responsive-preview';
import {
	PANEL_COLOUR_VARS_SECONDARY,
	TAB_COLOUR_VARS,
} from '@spectra-helpers/nested-colour-carriers';
import { getOverallBackgroundStyles } from './overall-background';

/**
 * The Editor Block render.
 *
 * @since x.x.x
 *
 * @param {Object} props The element props.
 * @return {Element}     The rendered block.
 */
/*
 * The tab surfaces a border colour applies to, per state.
 *
 * Kept in step with `TAB_SURFACES_*` in `class-responsive-attribute-css.php`,
 * which emits the same selectors on the front end.
 */
const TAB_SURFACES = {
	borderColorHover: [
		' .wp-block-spectra-tabs-child-tab-button:hover',
		' .wp-block-spectra-tabs-child-tab-button:focus-visible',
		' .wp-block-spectra-tabs-child-tab-trigger:hover',
		' .wp-block-spectra-tabs-child-tab-trigger:focus-visible',
	],
	borderColorActive: [
		' .wp-block-spectra-tabs-child-tab-button.spectra-block-is-active',
		' .wp-block-spectra-tabs-child-tab-trigger.spectra-block-is-active',
	],
	borderColorActiveHover: [
		' .wp-block-spectra-tabs-child-tab-button.spectra-block-is-active:hover',
		' .wp-block-spectra-tabs-child-tab-button.spectra-block-is-active:focus-visible',
		' .wp-block-spectra-tabs-child-tab-trigger.spectra-block-is-active:hover',
		' .wp-block-spectra-tabs-child-tab-trigger.spectra-block-is-active:focus-visible',
	],
};

/**
 * One border colour, applied to each surface that wears it.
 *
 * These three are the only colours in this family that are NOT carriers.
 * `border-color` is not inherited, so there is no resting value for a `var()`
 * chain to fall back to — an unset chain would resolve to `currentcolor` and
 * clobber the border colour core paints from block supports. They are emitted
 * as the real property under the surfaces that wear them instead.
 *
 * @since x.x.x
 * @param {Array}  selectors The surfaces to paint.
 * @param {string} value     The colour, or a falsy value to paint nothing.
 * @return {Array} Selector-scoped style entries.
 */
const paintBorder = ( selectors, value ) =>
	value ? selectors.map( ( selector ) => ( { selector, styles: { borderColor: value } } ) ) : [];

/**
 * The tabs' border colours, as selector-scoped style groups.
 *
 * @since x.x.x
 * @param {Object} attrs The block attributes.
 * @return {Array} Selector-scoped style entries.
 */
const getTabBorderStyles = ( attrs = {} ) => [
	...paintBorder( TAB_SURFACES.borderColorHover, attrs.borderColorHover ),
	...paintBorder( TAB_SURFACES.borderColorActive, attrs.borderColorActive ),
	...paintBorder( TAB_SURFACES.borderColorActiveHover, attrs.borderColorActiveHover ),
];

const Render = ( props ) => {
	const { attributes, clientId } = props;

	// Generate styles and class names. The Overall Background is painted by
	// `getOverallBackgroundStyles()` instead of through a carrier variable.
	const { style, classNames } = useSpectraStyles( attributes, [] );

	// Per-device preview for the canvas — see `helpers/responsive-preview.js`.
	const responsivePreviewCss = getResponsivePreviewCss( {
		clientId,
		attributes,
		blockName: 'spectra/tabs',
		producers: [
			getTabBorderStyles,
			( attrs ) => ( {
				...getOverallBackgroundStyles( attrs ),

				/*
				 * The panel's carriers. They ride on this element and reach the
				 * tab panels by inheritance, overridden by any panel that sets
				 * its own. They need their own names because this element also
				 * publishes the primary set that the buttons and triggers wear,
				 * and both subtrees inherit from here.
				 */
				...colourVarStyles( attrs, PANEL_COLOUR_VARS_SECONDARY ),

				/*
				 * The buttons' and triggers' colours. No carrier needed — they
				 * already read these names, and the panel reads its own.
				 */
				...colourVarStyles( attrs, TAB_COLOUR_VARS ),
			} ),
		],
	} );

	// Use the block props, with the added CSS variables and their related classes.
	const blockProps = useBlockProps( {
		style: {
			...style,
			...getOverallBackgroundStyles( attributes ),

			/*
			 * The panel's carriers, base layer. This block never wears them
			 * itself — they are for the tab panels inside it, which read them
			 * in preference to the primary names they would otherwise inherit
			 * from this element. The bands above out-rank this with
			 * `!important`, and a panel's own value out-ranks it by nesting.
			 */
			...colourVarStyles( attributes, PANEL_COLOUR_VARS_SECONDARY ),
			...colourVarStyles( attributes, TAB_COLOUR_VARS ),
		},
		className: spectraClassNames( classNames ),
	} );

	return (
		<div { ...blockProps }>
			{ responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
			<InnerBlocks renderAppender={ false } />
		</div>
	);
};

export default memo( Render );
