<?php
/**
 * Controller for rendering the block.
 *
 * @since 3.0.0
 *
 * @package Spectra\Blocks\AccordionChildHeader
 */

use SpectraBlocks\Helpers\BlockAttributes;

// Set the attributes with fallback if required - either from the parent item, or the parent accordion block.
$allowed_header_elements = array( 'button', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p' );
$raw_header_element      = $attributes['headerElement'] ?? 'button';
$header_element          = in_array( $raw_header_element, $allowed_header_elements, true ) ? $raw_header_element : 'button';

/*
 * The six colour resolutions that stood here are gone, along with the `$config`
 * entries that painted them.
 *
 * Each of the three levels — this header, the item it sits in, the accordion
 * above that — now emits its own value on its OWN element as a
 * `--spectra-header-*` custom property, and the nearest one wins by
 * inheritance. That is the same precedence this chain expressed, and unlike an
 * inline paint it survives being per-device: an inline declaration outranks a
 * stylesheet rule of any specificity, so the base value used to apply at every
 * width.
 *
 * `style.scss` resolves the chain now, including the fallback to the plain
 * `--spectra-text-color` names that kept a header with no Secondary anywhere
 * taking the item's colour.
 *
 * The classes went with the inline paint. The rules that were gated on them are
 * ungated for exactly that reason — see the note in `style.scss`.
 *
 * Only three of the six were ever this block's own: `textColorHover`,
 * `backgroundColorHover` and `backgroundGradientHover`. The rest-state reads
 * named attributes `block.json` never declared, so they always fell straight
 * through to context.
 *
 * @since 1.0.17
 */

// Style and class configurations.
$config = array();

// Get the block wrapper attributes, and extend the styles and classes.
$wrapper_attributes = BlockAttributes::get_wrapper_attributes( $attributes, $config );

// Return the view.
return 'file:./view.php';
