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

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * All files containing `style` keyword are bundled together. The code used
 * gets applied both to the front of your site and to the editor.
 */
import './style.scss';

/**
 * Register the Modal block.
 */
registerBlockType(
	metadata.name,
	withBlockTypeTemplate(
		{
			icon: blockIcons.modal(),
			edit,
			save,
		},
		TEMPLATE
	)
);
