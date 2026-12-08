/**
 * Default inner block template for the Buttons block.
 *
 * Shared between the editor render (passed as a prop on WP < 7.2) and the block
 * registration (declared in the block type settings on WP 7.2+).
 *
 * @package
 */

/**
 * WordPress dependencies.
 */
import { __ } from '@wordpress/i18n';

const TEMPLATE = [ [ 'spectra/button', { Placeholder: __( 'Add Text…', 'spectra-blocks' ) } ] ];

export default TEMPLATE;
