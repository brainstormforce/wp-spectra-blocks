/**
 * Default inner block template for the Counter block.
 *
 * Declared in the block type settings so WP 7.2+ resolves it without the
 * deprecated InnerBlocks `template` prop. This mirrors the template the render
 * computes for the default `counterStyle` ("simple") — the style a block always
 * has on insert, when the template is applied. The progress-bar child for the
 * "bar" style is added/removed at runtime by the render, not via this template.
 *
 * @package
 */

const TEMPLATE = [
	[
		'spectra/counter-child-wrapper',
		{},
		[
			[ 'spectra/icons' ],
			[ 'spectra/counter-child-number' ],
			[ 'spectra/content', { placeholder: 'Add your content...' } ],
		],
	],
];

export default TEMPLATE;
