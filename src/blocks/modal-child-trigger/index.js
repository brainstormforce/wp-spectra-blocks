/**
 * External dependencies.
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Internal dependencies.
 */
import blockIcons from '@spectra-helpers/block-icons';
import { withBlockTypeTemplate } from '@spectra-helpers/inner-block-template';
import edit from './edit';
import save from './save';
import metadata from './block.json';
import TEMPLATE from './template';
import './style.scss';

/**
 * Register the Modal block.
 */
registerBlockType(
	metadata.name,
	withBlockTypeTemplate(
		{
			icon: blockIcons.modalChildren.modalTrigger(),
			edit,
			save,
		},
		TEMPLATE
	)
);
