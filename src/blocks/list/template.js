/**
 * Default inner block template for the List block.
 *
 * Shared between the editor render (passed as a prop on WP < 7.2) and the block
 * registration (declared in the block type settings on WP 7.2+). The template is
 * only applied on insert — when the inner blocks are empty and attributes are
 * their block.json defaults — so this static array is a faithful equivalent.
 *
 * @package
 */

const TEMPLATE = [ [ 'spectra/list-child-item' ] ];

export default TEMPLATE;
