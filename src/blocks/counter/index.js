/**
 * External dependencies
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Internal dependencies
 */
import edit from './edit';
import save from './save';
import metadata from './block.json';
import './style.scss';
import blockIcons from '@spectra-helpers/block-icons';
import { withBlockTypeTemplate } from '@spectra-helpers/inner-block-template';
import TEMPLATE from './template';

/**
 * Register the Counter block.
 *
 * The inner block template is declared in the block type settings so WP 7.2+
 * resolves it without the deprecated InnerBlocks `template` prop.
 */
registerBlockType(
	metadata.name,
	withBlockTypeTemplate(
		{
			icon: blockIcons.counter(),
			edit,
			save,
		},
		TEMPLATE,
		{ templateInsertUpdatesSelection: false }
	)
);
