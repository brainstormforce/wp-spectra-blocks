/**
 * Default inner block template for the Modal Trigger block.
 *
 * Shared between the editor render (passed as a prop on WP < 7.2) and the block
 * registration (declared in the block type settings on WP 7.2+).
 *
 * @package
 */

const TEMPLATE = [
	[ 'spectra/modal-child-button' ],
	[ 'spectra/modal-child-icon' ],
	[ 'spectra/modal-child-content' ],
];

export default TEMPLATE;
