/**
 * External dependencies.
 */
import { useBlockProps, useInnerBlocksProps, BlockContextProvider } from '@wordpress/block-editor';
import { memo, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies.
 */
import { spectraClassNames } from '@spectra-helpers';
import { innerBlockTemplateProps } from '@spectra-helpers/inner-block-template';
import { useCountdownStyles } from '../countdown/use-countdown-styles';
import {
	colourVarStyles,
	getResponsivePreviewCss,
} from '@spectra-helpers/responsive-preview';
import TEMPLATE from './template';

/**
 * The Editor Block render.
 *
 * @since x.x.x
 * @param {Object} props The element props.
 * @return {Element} The rendered block.
 */
const Render = ( props ) => {
	const { attributes, context, clientId } = props;
	const countdown = context?.countdown || {};
	const { hours, showHours, hoursLabel, isExpired, showLabels, editorInnerBlocksPreview = false } = countdown;

	// Configuration for the useSpectraStyles hook.
	const config = useMemo(
		() => [
			{ key: 'textColor' },
			{ key: 'textColorHover' },
			{ key: 'backgroundColor' },
			{ key: 'backgroundColorHover' },
			{ key: 'backgroundGradient' },
			{ key: 'backgroundGradientHover' },
		],
		[]
	);

	// Generate styles and class names.
	const { style, classNames } = useCountdownStyles( attributes, config );


	// Use the block props.
	const blockProps = useBlockProps( {
		style,
		className: spectraClassNames( classNames ),
	} );

	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		...innerBlockTemplateProps( TEMPLATE ),
	} );

	// Context for number and label inner blocks.
	const staticContext = useMemo(
		() => ( {
			label: hoursLabel || __( 'Hours', 'spectra-blocks' ),
			showLabels,
		} ),
		[ hoursLabel, showLabels ]
	);

	const blockContext = useMemo(
		() => ( {
			...staticContext,
			number: isExpired ? 0 : hours,
		} ),
		[ staticContext, hours, isExpired ]
	);

	// If not showing hours or expired mode, return null.
	if ( editorInnerBlocksPreview || ! showHours ) {return null;}

	// Per-device preview for the canvas — see `helpers/responsive-preview.js`.
	const responsivePreviewCss = getResponsivePreviewCss( {
		clientId,
		attributes,
		blockName: 'spectra/countdown-child-hour',
		producers: [
			( attrs ) =>
				colourVarStyles( attrs, {
					backgroundColorHover: '--spectra-background-color-hover',
					backgroundGradientHover: '--spectra-background-gradient-hover',
					textColorHover: '--spectra-text-color-hover',
				} ),
		],
	} );

	return (
		<BlockContextProvider value={ blockContext }>
			{ responsivePreviewCss && <style>{ responsivePreviewCss }</style> }
			<div { ...innerBlocksProps } />
		</BlockContextProvider>
	);
};

export default memo( Render );
