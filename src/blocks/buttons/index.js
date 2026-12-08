/**
 * External dependencies.
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * All files containing `style` keyword are bundled together. The code used
 * gets applied both to the front of your site and to the editor.
 */
import './style.scss';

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
 * Register the Buttons block.
 *
 * The inner block template is declared in the block type settings so WP 7.2+
 * resolves it without the deprecated InnerBlocks `template` prop (see
 * `@spectra-helpers/inner-block-template`).
 */
registerBlockType(
	metadata.name,
	withBlockTypeTemplate(
		{
			icon: blockIcons.buttons(),
			edit,
			save,
		},
		TEMPLATE
	)
);
