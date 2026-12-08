/**
 * Default inner block template for the Post No Results block.
 *
 * Shared between the editor render (passed as a prop on WP < 7.2) and the block
 * registration (declared in the block type settings on WP 7.2+).
 *
 * @package
 */

/**
 * WordPress dependencies.
 */
import { __ } from '@wordpress/i18n';

const TEMPLATE = [
	[
		'spectra/content',
		{
			tagName: 'p',
			placeholder: __(
				'Add text or blocks that will display when a query returns no results.',
				'spectra-blocks'
			),
			text: __( 'No results found.', 'spectra-blocks' ),
			style: {
				typography: {
					textAlign: 'center',
				},
			},
		},
	],
];

export default TEMPLATE;
