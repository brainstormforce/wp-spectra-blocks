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
 * Every block starts by registering a new block type definition.
 *
 * The inner block template is declared in the block type settings so WP 7.2+
 * resolves it without the deprecated InnerBlocks `template` prop.
 */
registerBlockType(
	metadata.name,
	withBlockTypeTemplate(
		{
			icon: blockIcons.countdownChildren.minute(),
			edit,
			save,
		},
		TEMPLATE
	)
);
