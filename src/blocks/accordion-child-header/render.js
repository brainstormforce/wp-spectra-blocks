/**
 * External dependencies.
 */
import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InnerBlocks,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { memo, useMemo } from '@wordpress/element';
import { useSelect } from '@wordpress/data';

/**
 * Internal dependencies.
 */
import { spectraClassNames } from '@spectra-helpers';
import { innerBlockTemplateProps } from '@spectra-helpers/inner-block-template';
import { useSpectraStyles } from '@spectra-hooks';
import {
	colourVarStyles,
	getResponsivePreviewCss,
} from '@spectra-helpers/responsive-preview';
import { HEADER_COLOUR_VARS_OWN } from '@spectra-helpers/nested-colour-carriers';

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
		context: {
			// Context from the parent item child in the accordion.
			'spectra/accordion/item/isActiveInEditor': isActiveInEditor,
			// Contexts from the rool level accordion.
			'spectra/accordion/flipForRTL': templateFlipForRTL,
			'spectra/accordion/flipForRTLSecondary': templateFlipForRTLSecondary,
			/*
			 * The twelve `…Secondary` contexts this block used to read are no
			 * longer taken. Reading them here only ever served the inline paint
			 * that has been removed: the accordion and the item each emit their
			 * own value under the `--spectra-header-*` names now, and it reaches
			 * this header by inheritance with nothing to resolve.
			 *
			 * `block.json` still declares them in `usesContext`. Pruning that is
			 * its own cleanup, tracked with the dead context keys in #1025.
			 */
		},
		attributes,
	} = props;


	// Use useSelect hook for better performance instead of direct select() call
	const { hasChildBlocks } = useSelect( ( select ) => {
		const { getBlockOrder } = select( blockEditorStore );
		return {
			hasChildBlocks: getBlockOrder( clientId ).length > 0,
		};
	}, [ clientId ] );

	/*
	 * The six colour entries that stood here are gone.
	 *
	 * They resolved this header's colour chain — own, then the item's
	 * `…Secondary`, then the accordion's — and painted the winner inline. An
	 * inline declaration outranks a stylesheet rule of any specificity, so the
	 * base value would apply at every width and no band could ever show.
	 *
	 * Each level emits its own value under the `--spectra-header-*` names now
	 * and the nearest one wins by inheritance, which is the same precedence.
	 * `style.scss` resolves the chain, including the fallback to the plain
	 * `--spectra-text-color` names.
	 *
	 * Only the three below were ever this block's own. The rest-state three
	 * named attributes `block.json` never declared, so they always fell
	 * straight through to context and there is nothing here to replace them.
	 */
	const config = useMemo( () => [], [] );

	// Custom class names.
	const customClassNames = [
		isActiveInEditor && 'is-active',
	].filter( Boolean );

	// Generate styles and class names.
	const { style, classNames } = useSpectraStyles( attributes, config, customClassNames );

	// Per-device preview for the canvas — see `helpers/responsive-preview.js`.
	const responsivePreviewCss = getResponsivePreviewCss( {
		clientId,
		attributes,
		blockName: 'spectra/accordion-child-header',
		producers: [ ( attrs ) => colourVarStyles( attrs, HEADER_COLOUR_VARS_OWN ) ],
	} );

	// Use the block props, with the added CSS variables and their related classes.
	const blockProps = useBlockProps( {
		style: {
			...style,
			// Base. The bands above out-rank it with `!important`, and an
			// ancestor's carrier is out-ranked by it, which is the precedence
			// this chain has always had.
			...colourVarStyles( attributes, HEADER_COLOUR_VARS_OWN ),
		},
		className: spectraClassNames( classNames ),
	} );

	// Memoize the template to prevent unnecessary re-creation
	const headerTemplate = useMemo( () => [
		[
			'spectra/accordion-child-header-icon',
			{
				flipForRTL: templateFlipForRTL,
				flipForRTLSecondary: templateFlipForRTLSecondary,
			},
		],
		[
			'spectra/accordion-child-header-content',
			{
				tagName: 'span',
				placeholder: __( 'Accordion Title', 'spectra-blocks' ),
			},
		],
	], [ templateFlipForRTL, templateFlipForRTLSecondary ] );

	// Note: On the front-end this element is a button. In the editor it needs to be a div so that the block appender can render inside it.
	return (
		<div { ...blockProps }>
			{ responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
			<InnerBlocks
				orientation="horizontal"
				{ ...innerBlockTemplateProps( headerTemplate ) }
				renderAppender={ hasChildBlocks ? undefined : InnerBlocks.ButtonBlockAppender }
			/>
		</div>
	);
};

export default memo( Render );
