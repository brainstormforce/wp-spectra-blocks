/**
 * Default inner block template for the Accordion Header block.
 *
 * Declared in the block type settings so WP 7.2+ resolves it without the
 * deprecated InnerBlocks `template` prop. The template is only ever applied on
 * insert — when the inner blocks are empty and attributes are their block.json
 * defaults — so the icon's `flipForRTL` must be the block's static default
 * (`true`), matching the accordion's `flipForRTL`/`flipForRTLSecondary` context
 * defaults that the prop-based render fed in. (`flipForRTL` is a persistent
 * setting; the renderer applies the flip only under `is_rtl()`, so it must not
 * be collapsed to the author's insert-time direction via `isRTL()`.)
 *
 * @package
 */

/**
 * WordPress dependencies.
 */
import { __ } from '@wordpress/i18n';

const TEMPLATE = [
	[
		'spectra/accordion-child-header-icon',
		{
			flipForRTL: true,
			flipForRTLSecondary: true,
		},
	],
	[
		'spectra/accordion-child-header-content',
		{
			tagName: 'span',
			placeholder: __( 'Accordion Title', 'spectra-blocks' ),
		},
	],
];

export default TEMPLATE;
