/**
 * External dependencies.
 */
import { useBlockProps, InnerBlocks, store as blockEditorStore } from '@wordpress/block-editor';
import { memo, useEffect, useMemo } from '@wordpress/element';
import { useSelect } from '@wordpress/data';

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
	HEADER_COLOUR_VARS_SECONDARY,
	ITEM_HOVER_VARS,
} from '@spectra-helpers/nested-colour-carriers';

/**
 * Allowed blocks.
 */
const allowedBlocks = [ 'spectra/accordion-child-header', 'spectra/accordion-child-details' ];

/**
 * The Editor Block render.
 *
 * @param {Object} props The element props.
 * @since x.x.x
 * @return {Element} The rendered block.
 */
const Render = ( props ) => {
	const {
		clientId,
		setAttributes,
		attributes,
		context: {
			'spectra/accordion/activeAccordion': activeAccordion,
			'spectra/accordion/backgroundColor': inheritedBackgroundColor,
		},
	} = props;

	/*
	 * Four of these no longer fall back to the accordion's value.
	 *
	 * `textColor`, `textColorHover`, `backgroundColorHover` and
	 * `backgroundGradientHover` are per-device on `spectra/accordion` now, and
	 * it paints them itself — as real CSS, scoped to these items. Taking the
	 * accordion's value here as well would paint the BASE value inline on this
	 * item, and inline outranks a stylesheet rule of any specificity, so the
	 * bands would never show.
	 *
	 * On the front end the same thing happens without any code:
	 * `remove_conflicting_core_attributes()` strips a per-device attribute
	 * before `WP_Block` resolves `providesContext`, so `controller.php` already
	 * sees nothing to paint. This keeps the canvas honest to that.
	 *
	 * This item's OWN values are untouched and still win, exactly as before —
	 * they are painted inline from an attribute this block really has.
	 *
	 * `backgroundColor` and `backgroundGradient` keep their fallbacks: the
	 * accordion publishes those two context keys but declares no such
	 * attributes, so they are always undefined. They are on the
	 * dead-context-key list in #1025 rather than part of this change.
	 */
	const {
		textColor,
		// Still read, but only to decide the `has-text-color` class below —
		// the value itself now rides a carrier, emitted further down.
		textColorHover,
		backgroundColor = inheritedBackgroundColor,
		backgroundGradient,
	} = attributes;

	// Effect to set the current accordion item as active whenever required - optimized
	useEffect( () => {
		const isCurrentlyActive = clientId === activeAccordion || !! attributes.openByDefault;
		// Only update if the state actually changed to prevent unnecessary re-renders
		if ( attributes.isActiveInEditor !== isCurrentlyActive ) {
			setAttributes( { isActiveInEditor: isCurrentlyActive } );
		}
	}, [ activeAccordion, clientId, attributes.isActiveInEditor, attributes.openByDefault, setAttributes ] );

	// Configuration for the useSpectraStyles hook - memoized to prevent recalculation
	/*
	 * The three hover entries are gone. They painted this item's own hover
	 * colours inline, and an inline declaration outranks a stylesheet rule of
	 * any specificity, so the base value would have applied at every width.
	 *
	 * They are per-device now and ride the same carriers the accordion
	 * publishes, emitted below on this element — one level nearer than the
	 * accordion, so this item's own value still wins for this item.
	 *
	 * `textColor`, `backgroundColor` and `backgroundGradient` stay: they are
	 * this item's rest colours, and the item declares no attributes for them,
	 * so they resolve to the accordion's context and paint nothing when it is
	 * unset. Their `…Hover` siblings had real attributes behind them, which is
	 * the whole reason they had to move.
	 */
	const config = useMemo( () => [
		{ key: 'textColor', value: textColor },
		{ key: 'backgroundColor', value: backgroundColor },
		{ key: 'backgroundGradient', value: backgroundGradient },
	], [ textColor, backgroundColor, backgroundGradient ] );

	// Custom class names.
	const customClassNames = [
		( textColor || textColorHover ) && 'has-text-color',
		attributes.isActiveInEditor && 'is-active',
	].filter( Boolean ); // Filter out falsy values.

	// Generate styles and class names.
	const { style, classNames } = useSpectraStyles( attributes, config, customClassNames );

	// Check if the current block has children using useSelect for better performance.
	const { hasChildBlocks } = useSelect( ( select ) => {
		const { getBlockOrder } = select( blockEditorStore );
		return {
			hasChildBlocks: getBlockOrder( clientId ).length > 0,
		};
	}, [ clientId ] );

	// Per-device preview for the canvas — see `helpers/responsive-preview.js`.
	const responsivePreviewCss = getResponsivePreviewCss( {
		clientId,
		attributes,
		blockName: 'spectra/accordion-child-item',
		producers: [
			( attrs ) => ( {
				...colourVarStyles( attrs, HEADER_COLOUR_VARS_SECONDARY ),
				...colourVarStyles( attrs, ITEM_HOVER_VARS ),
			} ),
		],
	} );

	// Use the block props, with the added CSS variables and their related classes.
	const blockProps = useBlockProps( {
		style: {
			...style,
			/*
			 * The header's carriers, base layer. This item never wears these
			 * itself — they are for the header inside it, which reads them in
			 * preference to the plain `--spectra-text-color` names it would
			 * otherwise inherit from this element.
			 *
			 * Setting them inline here is safe in a way it is not for a colour
			 * the block wears: the header's OWN value sits on the header
			 * element and still out-ranks this by nesting, and this item's
			 * bands out-rank it with `!important`.
			 */
			...colourVarStyles( attributes, HEADER_COLOUR_VARS_SECONDARY ),

			/*
			 * This item's own hover colours, base layer. `style.scss` applies
			 * them in the item's hover states; the bands above out-rank this
			 * with `!important`.
			 */
			...colourVarStyles( attributes, ITEM_HOVER_VARS ),
		},
		className: spectraClassNames( classNames ),
	} );

	return (
		<div { ...blockProps }>
			{ responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
			<InnerBlocks
				allowedBlocks={ allowedBlocks }
				template={ [
					[
						'spectra/accordion-child-header',
						{
							style: {
								spacing: {
									padding: {
										top: 'var:preset|spacing|20',
										right: 'var:preset|spacing|20',
										bottom: 'var:preset|spacing|20',
										left: 'var:preset|spacing|20',
									},
									blockGap: 'var:preset|spacing|20',
								},
							},
						},
					],
					[
						'spectra/accordion-child-details',
						{
							style: {
								spacing: {
									padding: {
										top: 'var:preset|spacing|20',
										right: 'var:preset|spacing|20',
										bottom: 'var:preset|spacing|20',
										left: 'var:preset|spacing|20',
									},
									blockGap: 'var:preset|spacing|20',
								},
							},
						},
					],
				] }
				renderAppender={ hasChildBlocks ? undefined : InnerBlocks.ButtonBlockAppender }
			/>
		</div>
	);
};

export default memo( Render );
