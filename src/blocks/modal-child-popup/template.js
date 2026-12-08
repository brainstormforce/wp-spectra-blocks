/**
 * Default inner block template for the Modal Popup block.
 *
 * Shared between the editor render (passed as a prop on WP < 7.2) and the block
 * registration (declared in the block type settings on WP 7.2+).
 *
 * @package
 */

const TEMPLATE = [
	[ 'spectra/modal-child-popup-close-icon' ],
	[ 'spectra/modal-popup-content' ],
];

export default TEMPLATE;
