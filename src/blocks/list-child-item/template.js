/**
 * Default inner block template for the List Item block.
 *
 * Declared in the block type settings so WP 7.2+ resolves it without the
 * deprecated InnerBlocks `template` prop. The render builds this dynamically,
 * seeding the list icon with the item's position and the list's RTL/rotation
 * context. The template is only ever applied on insert — when the inner blocks
 * are empty and attributes are their block.json defaults — so the static
 * default-attribute equivalent below (first item, top level, un-nested) is a
 * faithful stand-in; the render keeps re-syncing the icon's live values.
 *
 * @package
 */

const TEMPLATE = [
	[ 'spectra/list-child-icon', { itemIndex: 1, level: 0, isNested: false } ],
	[ 'spectra/container', { variationSelected: true } ],
];

export default TEMPLATE;
