/**
 * Default inner block template for the Accordion Item block.
 *
 * Shared between the editor render (passed as a prop on WP < 7.2) and the block
 * registration (declared in the block type settings on WP 7.2+). The template is
 * only applied on insert — when the inner blocks are empty and attributes are
 * their block.json defaults — so this static array is a faithful equivalent.
 *
 * @package
 */

const TEMPLATE = [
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
];

export default TEMPLATE;
