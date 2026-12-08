/**
 * Default inner block template for the Accordion block.
 *
 * Declared in the block type settings so WP 7.2+ resolves it without the
 * deprecated InnerBlocks `template` prop. The render builds the same template
 * dynamically from the fixed `accordionCount`; this mirrors that count with a
 * static array. The template is only ever applied on insert — when the inner
 * blocks are empty and attributes are their block.json defaults — so this
 * static default is a faithful equivalent of what the render computes.
 *
 * @package
 */

// Keep in sync with `accordionCount` in render.js.
const ACCORDION_COUNT = 3;

const TEMPLATE = Array.from( { length: ACCORDION_COUNT }, () => [ 'spectra/accordion-child-item' ] );

export default TEMPLATE;
