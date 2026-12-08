/**
 * WordPress dependencies
 */
import { useBlockProps, InnerBlocks, useInnerBlocksProps, store as blockEditorStore } from '@wordpress/block-editor';
import { createBlock } from '@wordpress/blocks';
import { useSelect, useDispatch } from '@wordpress/data';
import { useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { spectraClassNames } from '@spectra-helpers';
import { innerBlockTemplateProps, coreSupportsBlockTypeTemplate } from '@spectra-helpers/inner-block-template';
import { useSpectraStyles } from '@spectra-hooks';
import {
        colourVarStyles,
        getResponsivePreviewCss,
} from '@spectra-helpers/responsive-preview';

/**
 * The spacing markers a converted item's container wears (zipwp-credits-saas block-converter
 * `markers.ts`), so an item the owner adds sits like the converted ones beside it.
 *
 * @since 1.0.16
 */
const CONVERTED_CONTAINER_MARKERS = 'spectra-no-padding spectra-no-width spectra-no-block-gap spectra-no-position';

/**
 * Client IDs of items already reconciled this session. Kept at module scope — not in a
 * per-component ref — so it survives a component remount (e.g. leaving the Code editor),
 * where `wasBlockJustInserted` still reports the same clientId as just-inserted and would
 * otherwise re-convert an item the owner had emptied by hand.
 */
const reconciledItemIds = new Set();

/**
 * The render function for the List Item block.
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
                clientId,
                attributes,
                context: {
                        'spectra/list/listType': listType,
                        'spectra/list/rotation': rotation,
                        'spectra/list/flipForRTL': flipForRTL,
                },
        } = props;

        const { 
                level = 0,
                style: blockStyle,
        } = attributes;

        // Extract WordPress core colors to use in Spectra system
        const wpTextColor = blockStyle?.color?.text;
        const wpBackgroundColor = blockStyle?.color?.background;


        const { hasChildBlocks, itemIndex, blockChildren, isNested, isConvertedList, wasJustInserted } = useSelect(
                ( select ) => {
                        const {
                                getBlockOrder,
                                getBlockRootClientId,
                                getBlocks,
                                getBlockParentsByBlockName,
                                getBlockAttributes,
                                wasBlockJustInserted,
                        } = select( blockEditorStore );

                        const parentListIds = getBlockParentsByBlockName( clientId, 'spectra/list' );
                        const isNestedList = parentListIds.length > 1;
                        const parentListClassName = getBlockAttributes( parentListIds[ parentListIds.length - 1 ] )?.className || '';

                        const parentId = getBlockRootClientId( clientId );
                        let index = 0;
                        let total = 0;
                        if ( parentId ) {
                                const siblings = getBlocks( parentId ).filter( ( block ) => block.name === 'spectra/list-child-item' );
                                index = siblings.findIndex( ( block ) => block.clientId === clientId );
                                total = siblings.length;
                        }

                        return {
                                hasChildBlocks: getBlockOrder( clientId ).length > 0,
                                itemIndex: index + 1,
                                blockChildren: getBlocks( clientId ),
                                isNested: isNestedList,
                                totalItems: total,
                                isConvertedList: parentListClassName.split( ' ' ).includes( 'spectra-no-list-icon' ),
                                // True only for an item the user just inserted (appender/paste/programmatic
                                // leave source empty; the block inserter stamps `inserter_menu`). Loaded,
                                // class-toggled and hand-emptied items are all false.
                                wasJustInserted: wasBlockJustInserted( clientId ) || wasBlockJustInserted( clientId, 'inserter_menu' ),
                        };
                },
                [ clientId ]
        );

        const { updateBlockAttributes, replaceInnerBlocks, __unstableMarkNextChangeAsNotPersistent: markNotPersistent } = useDispatch( blockEditorStore );

        // Configuration for the useSpectraStyles hook.
        const config = [
                { key: 'textColor', value: wpTextColor },
                // `textColorHover` is per-device now and rides a carrier,
                // emitted below; `style.scss` applies it ungated.
                { key: 'backgroundColor', value: wpBackgroundColor },
                { key: 'backgroundColorHover' },
                { key: 'backgroundGradient' },
                { key: 'backgroundGradientHover' },
        ];

        // Custom class names.
        const customClassNames = [
                'spectra-list-item',
                `spectra-list-item-${listType || 'unordered'}`,
                `spectra-list-item-level-${level}`
        ];

        // Generate styles and class names.
        const { style, classNames } = useSpectraStyles( attributes, config, customClassNames );

        // Use the block props directly
        // Per-device preview for the canvas — see `helpers/responsive-preview.js`.
        const responsivePreviewCss = getResponsivePreviewCss( {
                clientId,
                attributes,
                blockName: 'spectra/list-child-item',
                producers: [ ( attrs ) => colourVarStyles( attrs, LIST_HOVER_VARS ) ],
        } );

        const blockProps = useBlockProps( {
                className: spectraClassNames( classNames ),
                style: {
                        ...style,
                        ...colourVarStyles( attributes, LIST_HOVER_VARS ),
                        marginLeft: `${level * 20}px`, // Add indentation based on level
                        listStyleType: 'none', // Hide the default marker
                },
        } );

        // Always include list-icon block, it will conditionally render number or icon. An item of a
        // converted list gets the container its siblings have: the spacing markers, and a Text
        // `<span>` to type its words into.
        const template = [
                ['spectra/list-child-icon', { itemIndex, level, rotation, flipForRTL, isNested }],
                isConvertedList
                        ? ['spectra/container', { variationSelected: true, htmlTag: 'div', layout: { type: 'default' }, className: CONVERTED_CONTAINER_MARKERS }, [ ['spectra/content', { tagName: 'span' }] ]]
                        : ['spectra/container', { variationSelected: true }]
        ];

        // Propagate variation selection to inner blocks when required.
        useEffect( () => {
                if ( blockChildren && blockChildren.length > 0 ) {
                        blockChildren.forEach( ( child ) => {
                                // Mark this child as the default selected variation if it is a container.
                                if ( false === child.attributes?.variationSelected && 'spectra/container' === child.name ) {
                                        updateBlockAttributes( child.clientId, { variationSelected: true } );
                                }
                        } );
                }
        }, [ blockChildren, updateBlockAttributes ] );

        // Restore the converted-list branch on WP 7.2+. There core resolves the InnerBlocks
        // template from block-type settings (template.js), which is static and can only carry the
        // normal branch — so a new item in a `spectra-no-list-icon` list comes out as a bare
        // container with no spacing markers and nothing to type into. Reconcile that freshly
        // inserted item, once, to the shape its converted siblings wear. Gating on `wasJustInserted`
        // keeps it off loaded items, items whose list only just got the class, and items the owner
        // emptied by hand (review issues 1, 2, 4). Below 7.2 the dynamic `template` prop still does
        // this, so the effect is a no-op there.
        useEffect( () => {
                if (
                        ! coreSupportsBlockTypeTemplate() ||
                        ! isConvertedList ||
                        ! wasJustInserted || // only an item the user just inserted
                        reconciledItemIds.has( clientId ) // already reconciled this item (survives remounts)
                ) {
                        return;
                }
                const container = ( blockChildren || [] ).find( ( child ) => 'spectra/container' === child.name );
                if ( ! container ) {
                        return;
                }
                const containerClassName = container.attributes?.className || '';
                const isEmpty = 0 === ( container.innerBlocks || [] ).length;
                if ( containerClassName.includes( 'spectra-no-padding' ) || ! isEmpty ) {
                        return;
                }
                reconciledItemIds.add( clientId );
                // Give the bare container the converted shape: the spacing markers ADDED to whatever
                // classes it already carries (never replacing the owner's own class), and a Text
                // <span> seeded inside it. `replaceInnerBlocks` sets the child directly, past the
                // `canInsert` gate the container's picker would otherwise apply. Both are folded into
                // the insert (non-persistent) so one Undo removes the whole item and the effect does
                // not re-fire against a half-undone plain container.
                const mergedClassName = [ containerClassName, CONVERTED_CONTAINER_MARKERS ].filter( Boolean ).join( ' ' );
                markNotPersistent();
                updateBlockAttributes( container.clientId, {
                        htmlTag: 'div',
                        layout: { type: 'default' },
                        className: mergedClassName,
                } );
                markNotPersistent();
                replaceInnerBlocks( container.clientId, [ createBlock( 'spectra/content', { tagName: 'span' } ) ], false );
        }, [ clientId, blockChildren, isConvertedList, wasJustInserted, updateBlockAttributes, replaceInnerBlocks, markNotPersistent ] );

        // Keep list-child-icon attributes in sync with position. A position is derived from the
        // tree, so its sync joins the change that moved the item, never an undo step of its own:
        // an Undo that restored the old value would only see it written again.
        useEffect( () => {
                if ( blockChildren && blockChildren.length > 0 ) {
                        const iconBlock = blockChildren.find( ( child ) => child.name === 'spectra/list-child-icon' );
                        const current = iconBlock?.attributes ?? {};
                        if ( iconBlock && ( current.itemIndex !== itemIndex || current.isNested !== isNested ) ) {
                                markNotPersistent();
                                updateBlockAttributes( iconBlock.clientId, {
                                        itemIndex,
                                        isNested,
                                } );
                        }
                }
        }, [ blockChildren, itemIndex, isNested, updateBlockAttributes, markNotPersistent ] );

        // Persist current index attribute for frontend numbering, as part of the change that moved
        // the item (see the icon sync above).
        useEffect( () => {
                if ( attributes.index !== itemIndex ) {
                        markNotPersistent();
                        updateBlockAttributes( clientId, { index: itemIndex } );
                }
        }, [ attributes.index, itemIndex, clientId, updateBlockAttributes, markNotPersistent ] );

        const innerBlocksProps = useInnerBlocksProps(
                {},
                {
                        ...innerBlockTemplateProps( template ),
                        templateLock: false,
                        orientation: 'horizontal',
                        renderAppender: hasChildBlocks ? undefined : InnerBlocks.ButtonBlockAppender,
                }
        );

        return (
                <li { ...blockProps }>
                        { responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
                        <div { ...innerBlocksProps } />
                </li>
        );
};

export default Render;