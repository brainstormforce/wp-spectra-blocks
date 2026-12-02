<?php
/**
 * Controller for rendering the counter progress bar block.
 *
 * @since 3.0.0
 *
 * @package Spectra\Blocks\CounterChildProgressBar
 */

use SpectraBlocks\Helpers\BlockAttributes;

// Get context from parent counter block.
$counter_style                     = $block->context['spectra/counter/counterStyle'] ?? 'simple';
$raw_start_number                  = $block->context['spectra/counter/startNumber'] ?? 0;
$raw_end_number                    = $block->context['spectra/counter/endNumber'] ?? 100;
$total_number                      = $block->context['spectra/counter/totalNumber'] ?? 100;
$prefix                            = $block->context['spectra/counter/prefix'] ?? '';
$suffix                            = $block->context['spectra/counter/suffix'] ?? '';
$thousand_separator                = $block->context['spectra/counter/thousandSeparator'] ?? '';
$decimal_places                    = $block->context['spectra/counter/decimalPlaces'] ?? 0;
$progress_size                     = $block->context['spectra/counter/progressSize'] ?? '300px';
$progress_stroke_width             = $block->context['spectra/counter/progressStrokeWidth'] ?? 8;
$context_progress_color            = $block->context['spectra/counter/progressColor'] ?? '';
$context_progress_background_color = $block->context['spectra/counter/progressBackgroundColor'] ?? '';
$context_prefix_color              = $block->context['spectra/counter/prefixColor'] ?? '';
$context_suffix_color              = $block->context['spectra/counter/suffixColor'] ?? '';

// Get child block's own attributes.
$child_progress_color            = $attributes['progressColor'] ?? '';
$child_progress_background_color = $attributes['progressBackgroundColor'] ?? '';
$child_prefix_color              = $attributes['prefixColor'] ?? '';
$child_suffix_color              = $attributes['suffixColor'] ?? '';
$text_color                      = $attributes['textColor'] ?? '';

// Use context colors from parent if available, otherwise use child's own colors.

/*
 * Still resolved, for the CIRCULAR style only: `view.php` paints these two as
 * SVG `stroke` PRESENTATION attributes. A presentation attribute sits below
 * every CSS rule in the cascade, so the banded declarations still win over it —
 * it is a fallback, not a pin, and is safe to keep alongside the bands.
 */
$progress_color            = $context_progress_color ? $context_progress_color : ( $child_progress_color ? $child_progress_color : '#4A90E2' );
$progress_background_color = $context_progress_background_color ? $context_progress_background_color : ( $child_progress_background_color ? $child_progress_background_color : '#E6E6E6' );
// Prefix/suffix: Child takes priority over parent context (reversed priority).
$prefix_color = $child_prefix_color ? $child_prefix_color : $context_prefix_color;
$suffix_color = $child_suffix_color ? $child_suffix_color : $context_suffix_color;

// Support reverse counting: allow start > end for decrement animation.
// Ensure values are numbers to prevent NaN issues.
$start_number = is_numeric( $raw_start_number ) ? floatval( $raw_start_number ) : 0;
$end_number   = is_numeric( $raw_end_number ) ? floatval( $raw_end_number ) : 100;

// Format the initial number display.
$formatted_number = number_format( $start_number, $decimal_places, '.', $thousand_separator );

// Additional classes.
$custom_classes = array(
	'wp-block-spectra-counter-child-progress-bar',
	'spectra-counter-progress-bar--' . $counter_style,
);

// Style and class configurations.
$config = array(

	/*
	 * `progressColor` and `progressBackgroundColor` are NOT set inline here.
	 *
	 * Both are owned by the parent `spectra/counter`, which declares them, shows
	 * the only UI for them and publishes them here as context. They are
	 * per-device now, so `ResponsiveAttributeCSS` emits each custom property per
	 * band on the counter; custom properties inherit, so the value reaches this
	 * block with no child-side resolution at all.
	 *
	 * Setting either inline here would outrank every band — an inline
	 * declaration beats a stylesheet rule of any specificity — and pin the base
	 * value at all widths. That is the same trap the `barHeight` note below
	 * records, and both colours had to leave the inline path for the same
	 * reason.
	 *
	 * Nothing is lost with them. This block's own `progressColor` /
	 * `progressBackgroundColor` attributes exist in `block.json` but have no UI
	 * on either block and nothing writes them, so they were always empty; and
	 * the `#4A90E2` / `#E6E6E6` defaults they used to apply are repeated in
	 * `style.scss` as `var()` fallbacks, which now supply them.
	 *
	 * @since 1.0.17
	 */

	/*
	 * `barHeight` and `barBorderRadius` is per-device (responsive-controls) — the responsive CSS extension
	 * emits its custom property per band, so it must NOT be set inline here. An
	 * inline declaration outranks a stylesheet rule of any specificity, and the
	 * desktop value would apply at every width.
	 *
	 * Legacy content that stored it only on the root attribute is bridged onto
	 * the base layer by `backward_compatibility_block_attributes()`.
	 */
);

// Add prefix/suffix colors if set.
if ( ! empty( $prefix_color ) ) {
	$config[] = array(
		'key'        => 'prefixColor',
		'css_var'    => '--spectra-prefix-color',
		'class_name' => null,
		'value'      => $prefix_color,
	);
}

if ( ! empty( $suffix_color ) ) {
	$config[] = array(
		'key'        => 'suffixColor',
		'css_var'    => '--spectra-suffix-color',
		'class_name' => null,
		'value'      => $suffix_color,
	);
}

// Get the block wrapper attributes, and extend the styles and classes.
$wrapper_attributes = BlockAttributes::get_wrapper_attributes(
	$attributes,
	$config,
	array(),
	$custom_classes
);

// Render the progress bar block.
return 'file:./view.php';
