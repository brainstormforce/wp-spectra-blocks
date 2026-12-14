/*
 * External dependencies.
 */
import { registerBlockType } from '@wordpress/blocks';
import { addFilter } from '@wordpress/hooks';
import blockIcons from '@spectra-helpers/block-icons';

/*
 * Internal dependencies.
 */
import { withBlockTypeTemplate } from '@spectra-helpers/inner-block-template';
import edit from './edit';
import save from './save';
import metadata from './block.json';
import TEMPLATE from './template';
import { foldLegacyArrows } from './legacy-arrows.mjs';
import './style.scss';

// A stored `displayArrows: false` becomes `navigation: false` as the block is
// parsed, so the panel shows the arrows as off and can turn them back on (#1242).
addFilter(
	'blocks.getBlockAttributes',
	'spectra/slider/fold-legacy-arrows',
	( attributes, blockType, innerHTML, rawAttributes ) =>
		metadata.name === blockType?.name ? foldLegacyArrows( attributes, rawAttributes ) : attributes
);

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
