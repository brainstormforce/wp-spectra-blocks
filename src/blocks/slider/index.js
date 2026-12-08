/*
 * External dependencies.
 */
import { registerBlockType } from '@wordpress/blocks';
import blockIcons from '@spectra-helpers/block-icons';

/*
 * Internal dependencies.
 */
import { withBlockTypeTemplate } from '@spectra-helpers/inner-block-template';
import edit from './edit';
import save from './save';
import metadata from './block.json';
import TEMPLATE from './template';
import './style.scss';

registerBlockType(
	metadata.name,
	withBlockTypeTemplate(
		{
			icon: blockIcons.slider(),
			edit,
			save,
		},
		TEMPLATE,
		{ templateInsertUpdatesSelection: false }
	)
);
