/**
 * WordPress dependencies
 */
import { BlockControls, useBlockProps, useInnerBlocksProps, store as blockEditorStore } from '@wordpress/block-editor';
import { ToolbarButton } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { createBlock } from '@wordpress/blocks';
import { useDispatch, useSelect } from '@wordpress/data';
import { useCallback } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { spectraClassNames } from '@spectra-helpers';
import { innerBlockTemplateProps } from '@spectra-helpers/inner-block-template';
import { useSpectraStyles } from '@spectra-hooks';
import {
	colourVarStyles,
	getResponsivePreviewCss,
} from '@spectra-helpers/responsive-preview';
import { helperIcons } from '../../helpers/block-icons';
import { hasIconSetting } from './icon-setting';
import TEMPLATE from './template';

/**
 * Hook for outdenting a list.
 *
 * @param {string} clientId The client ID of the block.
 * @return {Function} The outdent function.
 */
function useOutdentList( clientId ) {
	const { replaceBlocks, selectionChange } = useDispatch( blockEditorStore );
	const { getBlockRootClientId, getBlockAttributes, getBlock, getBlockName } = useSelect(
		( select ) => select( blockEditorStore ),
		[]
	);

	return useCallback( () => {
		const parentBlockId = getBlockRootClientId( clientId );
		if ( !parentBlockId ) {return;}

		const parentBlockName = getBlockName( parentBlockId );

		if ( parentBlockName === 'spectra/list-child-item' ) {
			const parentBlockAttributes = getBlockAttributes( parentBlockId );
			const newParentBlock = createBlock(
					'spectra/list-child-item',
					parentBlockAttributes
			);
			const { innerBlocks } = getBlock( clientId );

			replaceBlocks( [ parentBlockId ], [ newParentBlock, ...innerBlocks ] );

			if ( innerBlocks.length > 0 ) {
					selectionChange( innerBlocks[ innerBlocks.length - 1 ].clientId );
			}
		} else if ( parentBlockName === 'spectra/list' ) {
			const { innerBlocks } = getBlock( clientId );
			replaceBlocks( [ clientId ], innerBlocks );
			if ( innerBlocks.length > 0 ) {
				selectionChange( innerBlocks[ innerBlocks.length - 1 ].clientId );
			}
		}
	}, [ clientId, getBlockRootClientId, getBlockAttributes, getBlock, getBlockName, replaceBlocks, selectionChange ] );
}

/**
 * Outdent UI component.
 *
 * @param {Object} props          Component props.
 * @param {string} props.clientId Block client ID.
 * @return {JSX.Element} Component to render.
 */
function OutdentUI( { clientId } ) {
	const isRTL = '1' === window?.spectra_blocks_info?.is_rtl;
	const outdentList = useOutdentList( clientId );
	const canOutdent = useSelect(
		( select ) => {
			const { getBlockRootClientId, getBlockName } = select( blockEditorStore );
			const parentId = getBlockRootClientId( clientId );
			if ( !parentId ) {return false;}
			const parentName = getBlockName( parentId );
			return parentName === 'spectra/list-child-item' || parentName === 'spectra/list';
		},
		[ clientId ]
	);
	
	return (
		<ToolbarButton
			icon={ isRTL ? helperIcons.list.outdentRTL( canOutdent ) : helperIcons.list.outdent( canOutdent ) }
			title={ __( 'Outdent', 'spectra-blocks' ) }
			description={ __( 'Outdent list', 'spectra-blocks' ) }
			disabled={ !canOutdent }
			onClick={ outdentList }
		/>
	);
}


/**
 * The render function for the List block.
 *
 * @param {Object} props The element props.
 * @since 1.0.16
 * @return {Element} Element to render.
 */
/**
 * The hover text colour, shared down the list chain.
 *
 * `spectra/list` > `list-child-item` > `list-child-icon` can each supply it.
 * Each level emits it on its OWN element and the nearest one wins, which is
 * the precedence the controllers' `own ?? context` resolution expressed — and
 * unlike the inline paint it replaces, it survives being per-device.
 *
 * @since x.x.x
 * @type {Object}
 */
const LIST_HOVER_VARS = { textColorHover: '--spectra-text-color-hover' };

const Render = ( props ) => {
	const {
		attributes,
		setAttributes,
		clientId
	} = props;
	
	const {
		listType,
		reversed,
		start,
		alignment,
		textColor,
	} = attributes;

	// An item added to a converted list wears the item before it: a converted item keeps its
	// whole look in its classes, so an item without them renders without the page's marker
	// and spacing, as a new Tab copies the one before it.
	const isConverted = ( attributes.className || '' ).split( ' ' ).includes( 'spectra-no-list-icon' );
	const DEFAULT_BLOCK = {
		name: 'spectra/list-child-item',
		...( isConverted ? { attributesToCopy: [ 'className', 'spectraGSClasses', 'layout' ] } : {} ),
	};

	// Configuration for the useSpectraStyles hook.
	const config = [
		{ key: 'textColor', class: 'spectra-text-color', value: textColor },
		// `textColorHover` is per-device now and rides a carrier, emitted
		// below — a captured value here would paint the base at every band.
		{ key: 'backgroundColor' },
		{ key: 'backgroundColorHover' },
		{ key: 'backgroundGradient' },
		{ key: 'backgroundGradientHover' },
	];

	// Generate styles and class names. The List's own icon setting hands every item's marker
	// to Spectra on a converted list; an item's own icon hands over its marker alone (the
	// item icon's render.js).
	const hasListIcon = 'ordered' === attributes.listType || hasIconSetting( attributes );
	const { style, classNames } = useSpectraStyles( attributes, config, [ hasListIcon && 'spectra-list-styled' ] );

	// Add additional props for ordered lists
	const listProps = {};
	if ( listType === 'ordered' ) {
		if ( reversed ) {
			listProps.reversed = true;
		}
		if ( start !== undefined ) {
			listProps.start = start;
		}
	}

	// Per-device preview for the canvas — see `helpers/responsive-preview.js`.
	const responsivePreviewCss = getResponsivePreviewCss( {
		clientId,
		attributes,
		blockName: 'spectra/list',
		producers: [ ( attrs ) => colourVarStyles( attrs, LIST_HOVER_VARS ) ],
	} );

	const blockProps = useBlockProps( {
		className: spectraClassNames( classNames ),
		style: {
			...style,
			// Base. The bands above out-rank it with `!important`, and a
			// nearer level's value out-ranks it by nesting.
			...colourVarStyles( attributes, LIST_HOVER_VARS ),
		},
		...listProps
	} );

	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		defaultBlock: DEFAULT_BLOCK,
		directInsert: true,
		templateLock: false,
		...innerBlockTemplateProps( TEMPLATE, { templateInsertUpdatesSelection: true } ),
		__experimentalCaptureToolbars: true,
	} );

	const controls = (
		<BlockControls group="block">
			<ToolbarButton
				icon={ listType === 'unordered' ? helperIcons.list.unordered( false ) : helperIcons.list.unordered }
				title={ __( 'Unordered', 'spectra-blocks' ) }
				description={ __( 'Convert to unordered list', 'spectra-blocks' ) }
				isActive={ listType === 'unordered' }
				onClick={ () => { setAttributes( { listType: 'unordered' } ) } }
			/>
			<ToolbarButton
				icon={ listType === 'ordered' ? helperIcons.list.ordered( false ) : helperIcons.list.ordered }
				title={ __( 'Ordered', 'spectra-blocks' ) }
				description={ __( 'Convert to ordered list', 'spectra-blocks' ) }
				isActive={ listType === 'ordered' }
				onClick={ () => { setAttributes( { listType: 'ordered' } ) } }
			/>
                       { alignment !== 'horizontal' && (
                               <OutdentUI clientId={ clientId } />
                       ) }
               </BlockControls>
       );

	// Choose the appropriate HTML tag based on list type
	const ListTag = listType === 'ordered' ? 'ol' : 'ul';

	return (
		<>
			{ responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
			<ListTag { ...innerBlocksProps } />
			{ controls }
		</>
	);
};

export default Render;