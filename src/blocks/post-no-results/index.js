/**
 * Block: Post No Results
 *
 * Displays content when no posts are found in the Post block query.
 * Hidden when posts exist unless the block is selected in the editor.
 *
 * @since x.x.x
 */

/**
 * WordPress dependencies
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Internal dependencies
 */
import edit from './edit';
import save from './save';
import json from './block.json';
import blockIcons from '@spectra-helpers/block-icons';
import { withBlockTypeTemplate } from '@spectra-helpers/inner-block-template';
import TEMPLATE from './template';

/**
 * Register the Post No Results block.
 */
registerBlockType(
	json,
	withBlockTypeTemplate(
		{
			icon: blockIcons.postNoResults(),
			edit,
			save,
		},
		TEMPLATE
	)
);
