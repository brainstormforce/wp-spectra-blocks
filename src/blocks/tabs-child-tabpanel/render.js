/**
 * External dependencies.
 */
import {
	useBlockProps,
	InnerBlocks,
} from '@wordpress/block-editor';
import { memo, useEffect } from '@wordpress/element';
import { useSelect, useDispatch } from '@wordpress/data';

/**
 * Internal dependencies.
 */
import { useSpectraStyles } from '@spectra-hooks';
import {
	colourVarStyles,
	getResponsivePreviewCss,
} from '@spectra-helpers/responsive-preview';
import { PANEL_COLOUR_VARS_OWN } from '@spectra-helpers/nested-colour-carriers';
import { spectraClassNames } from '@spectra-helpers';
import { getTabpanelIndex } from '@spectra-blocks/tabs/helpers';
import { RenderFullWidthAppenderWhenEmpty } from '@spectra-components/block-appender';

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
		isSelected,
		clientId,
		setAttributes,
		context: {
			'spectra/tabs/currentTab': currentlyActiveTab,
			'spectra/tabs/textColorSecondary': inheritedTextColor,
			'spectra/tabs/textColorHoverSecondary': inheritedTextColorHover,
			'spectra/tabs/styleColorText': inheritedStyleColorText,
		},
		attributes,
	} = props;

	/*
	 * Only `currentTab` is still resolved here, plus the two colours the
	 * `has-text-color` class below is decided from. The VALUES now ride the
	 * `--spectra-panel-*` carriers, emitted further down, so nothing in this
	 * block resolves the chain any more.
	 */
	const {
		currentTab,
		textColor = inheritedTextColor || inheritedStyleColorText?.color?.text,
		textColorHover = inheritedTextColorHover,
	} = attributes;

	const tabpanelIndex = getTabpanelIndex( clientId );

	const tabParentId = useSelect( ( select ) => {
		if ( ! isSelected ) {
			return null;
		}
		const { getBlockParentsByBlockName } = select( 'core/block-editor' );
		return getBlockParentsByBlockName( clientId, 'spectra/tabs', true )[0];
	}, [ clientId, isSelected ] );

	// 🚨 INFINITE LOOP FIX: Only update currentTab if it's actually different
	useEffect( () => {
		if ( -1 !== tabpanelIndex && tabpanelIndex !== currentTab ) {
			const timeoutId = setTimeout( () => {
				setAttributes( { currentTab: tabpanelIndex } );
			}, 50 );
			return () => clearTimeout( timeoutId );
		}
	}, [ tabpanelIndex, currentTab, setAttributes ] );

	// Get dispatch function using proper useDispatch hook
	const { updateBlockAttributes } = useDispatch( 'core/block-editor' );

	// 🚨 INFINITE LOOP FIX: Only update parent if value is different + debounce
	useEffect( () => {
		if ( isSelected && tabParentId && typeof currentTab !== 'undefined' ) {
			const timeoutId = setTimeout( () => {
				const { select } = wp.data;
				const parentBlock = select( 'core/block-editor' ).getBlock( tabParentId );
				if ( parentBlock && parentBlock.attributes?.currentTab !== currentTab ) {
					updateBlockAttributes( tabParentId, { currentTab } );
				}
			}, 100 );
			return () => clearTimeout( timeoutId );
		}
	}, [ isSelected, tabParentId, currentTab, updateBlockAttributes ] );

	/*
	 * The six colour entries that stood here are gone.
	 *
	 * They resolved this panel's colour chain — own, then the tabs block's
	 * `…Secondary` — and painted the winner inline. An inline declaration
	 * outranks a stylesheet rule of any specificity, so the base value applied
	 * at every width and no band could show.
	 *
	 * Both levels emit under `--spectra-panel-*` now, each on its own element,
	 * and `style.scss` reads them ungated. Only the three `…Hover` attributes
	 * were ever this block's own; the rest-state three name attributes
	 * `block.json` never declared.
	 */
	const config = [];

	// Custom class names
	const customClassNames = [
		( currentTab !== currentlyActiveTab ) && 'spectra-block-is-hidden',
		( textColor || textColorHover ) && 'has-text-color',
	];

	// Generate styles and class names.
	const { style, classNames } = useSpectraStyles( attributes, config, customClassNames );

	// Use the block props, with the added CSS varialbes and their related classes.
	// Per-device preview for the canvas — see `helpers/responsive-preview.js`.
	const responsivePreviewCss = getResponsivePreviewCss( {
		clientId,
		attributes,
		blockName: 'spectra/tabs-child-tabpanel',
		producers: [ ( attrs ) => colourVarStyles( attrs, PANEL_COLOUR_VARS_OWN ) ],
	} );

	const blockProps = useBlockProps( {
		style: {
			...style,
			// Base. The bands above out-rank it with `!important`, and the tabs
			// block's carrier is out-ranked by it, which is the precedence this
			// chain has always had.
			...colourVarStyles( attributes, PANEL_COLOUR_VARS_OWN ),
		},
		className: spectraClassNames( classNames ),
	} );

	return (
		<div { ...blockProps } >
			{ responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
			<InnerBlocks
				templateLock={ false }
				renderAppender={ RenderFullWidthAppenderWhenEmpty( clientId ) }
			/>
		</div>
	);
};

export default memo( Render );
