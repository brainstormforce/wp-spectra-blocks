<?php
/**
 * Controller for rendering the counter block.
 *
 * @since 3.0.0
 *
 * @package Spectra\Blocks\Counter
 */

use SpectraBlocks\Helpers\BlockAttributes;
use SpectraBlocks\Helpers\Core;

// Set the attributes with fallback if required.
$anchor = $attributes['anchor'] ?? '';

// Get counter-specific attributes.
$counter_style             = $attributes['counterStyle'] ?? 'simple';
$start_number              = $attributes['startNumber'] ?? '';
$end_number                = $attributes['endNumber'] ?? '';
$total_number              = $attributes['totalNumber'] ?? '';
$animation_duration        = $attributes['animationDuration'] ?? 2000;
$prefix                    = $attributes['prefix'] ?? '';
$suffix                    = $attributes['suffix'] ?? '';
$thousand_separator        = $attributes['thousandSeparator'] ?? '';
$decimal_places            = $attributes['decimalPlaces'] ?? 0;
$progress_color            = $attributes['progressColor'] ?? '';
$progress_background_color = $attributes['progressBackgroundColor'] ?? '';
$progress_size             = $attributes['progressSize'] ?? '';
$progress_stroke_width     = $attributes['progressStrokeWidth'] ?? '';
$prefix_color              = $attributes['prefixColor'] ?? '';
$suffix_color              = $attributes['suffixColor'] ?? '';
$prefix_right_margin       = $attributes['prefixRightMargin'] ?? '';
$suffix_left_margin        = $attributes['suffixLeftMargin'] ?? '';

// Extract WordPress core colors to use in Spectra system (like content block).
$wp_text_color       = $attributes['style']['color']['text'] ?? '';
$wp_background_color = $attributes['style']['color']['background'] ?? '';

// Apply defaults only when values are used (following icon block pattern).
// No default conversion here - defaults applied in usage.

// Style and class configurations.
$config = array(
	array(
		'key'   => 'textColor',
		'value' => $attributes['textColor'] ?? $wp_text_color,
	),
	array(
		'key'   => 'backgroundColor',
		'value' => $attributes['backgroundColor'] ?? $wp_background_color,
	),
	array( 'key' => 'backgroundGradient' ),
);

// Add progress-specific CSS variables for circular and bar styles.
if ( 'circular' === $counter_style || 'bar' === $counter_style ) {
	/*
	 * `progressColor` and `progressBackgroundColor` stood here and were painted
	 * inline. Both are per-device (responsive-controls) now, so
	 * `ResponsiveAttributeCSS` emits each custom property per band on this block
	 * instead — the same move, and for the same reason, as `barHeight` below.
	 *
	 * They had to leave the inline path on BOTH blocks at once. This block
	 * publishes them as context to `counter-child-progress-bar`, which painted
	 * them inline too; either inline declaration would have outranked every band
	 * and pinned the base value at all widths.
	 *
	 * The classes go with them and are not missed —
	 * `spectra-counter-progress-color` and `spectra-counter-progress-bg-color`
	 * appear in no selector.
	 *
	 * Both defaults survive as `var()` fallbacks that already match what this
	 * branch applied: `#007cba` / `#e0e0e0` on the circular `stroke` rules in
	 * this block's `style.scss`, and `#4a90e2` / `#e6e6e6` on the bar rules in
	 * the child's. The circular SVG also carries `stroke` PRESENTATION
	 * attributes from the child's `view.php`; those sit below every CSS rule in
	 * the cascade, so the bands still win over them.
	 */

	if ( 'circular' === $counter_style ) {
		$config[] = array(
			'key'        => 'progressSize',
			'css_var'    => '--spectra-counter-progress-size',
			'class_name' => 'spectra-counter-progress-size',
			'value'      => $progress_size ? $progress_size : '300px', // Default applied only when used.
		);
		$config[] = array(
			'key'        => 'progressStrokeWidth',
			'css_var'    => '--spectra-counter-stroke-width',
			'class_name' => 'spectra-counter-stroke-width',
			'value'      => ( $progress_stroke_width ? $progress_stroke_width : 8 ) . 'px', // Default applied only when used.
		);
	}

	/*
	 * The `'bar' === $counter_style` branch that stood here painted `barHeight`
	 * and `barBorderRadius` inline. Both are per-device (responsive-controls)
	 * now, on this block AND on `counter-child-progress-bar`, which paints the
	 * same two custom properties. They had to move off the inline path together:
	 * an inline value here outranks the child's band rules, so banding only the
	 * child would have left the desktop height applying at every width.
	 *
	 * `ResponsiveAttributeCSS` emits both per band instead, and legacy content
	 * that stored them only on the root attribute is bridged onto the base layer
	 * by `backward_compatibility_block_attributes()`.
	 *
	 * The classes go with them and are not missed — `spectra-counter-bar-height`
	 * and `spectra-counter-bar-border-radius` appear in no selector. The bar's
	 * SCSS reads the variables directly, with `32px` / `4px` fallbacks that match
	 * the defaults this branch used to apply.
	 */
}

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

// Note: Prefix/suffix margins are handled by the responsive controls system.
// which generates CSS directly for both main counter and bar progress label.

// Custom classes for counter styles.
$custom_classes = array(
	'wp-block-spectra-counter',
	'spectra-counter--' . $counter_style,
);

// Array of element attributes to extend to the wrapper.
// Apply defaults only when used (following icon block pattern).
// Note: data-counter-start, data-counter-end, data-counter-prefix, data-counter-suffix, and data-counter-separator are added directly in view.php to bypass Spectra helper filtering because empty strings or 0 values might be filtered.
$element_attributes = array(
	'data-counter-total'    => (string) ( isset( $attributes['totalNumber'] ) ? $attributes['totalNumber'] : 100 ),
	'data-counter-duration' => $animation_duration,
	'data-counter-decimals' => $decimal_places,
);

// Store these separately to add directly in view.php (bypass Spectra helper as empty strings or value 0 might be filtered).
$counter_start_value     = isset( $attributes['startNumber'] ) ? $attributes['startNumber'] : 0;
$counter_end_value       = isset( $attributes['endNumber'] ) ? $attributes['endNumber'] : 100;
$counter_prefix_value    = array_key_exists( 'prefix', $attributes ) ? $attributes['prefix'] : '';
$counter_suffix_value    = array_key_exists( 'suffix', $attributes ) ? $attributes['suffix'] : '';
$counter_separator_value = $thousand_separator;

// Support reverse counting: allow start > end for decrement animation.
// No validation needed - let users count backwards (e.g., 3000 to 2000).

// Add progress-specific data attributes for circular and bar styles.
if ( 'circular' === $counter_style || 'bar' === $counter_style ) {
	$element_attributes['data-progress-color']    = $progress_color;
	$element_attributes['data-progress-bg-color'] = $progress_background_color;
	$element_attributes['data-progress-size']     = $progress_size;
	if ( 'circular' === $counter_style ) {
		$element_attributes['data-stroke-width'] = $progress_stroke_width;
	}
}

// Get the block wrapper attributes, and extend the styles and classes.
$wrapper_attributes = BlockAttributes::get_wrapper_attributes( $attributes, $config, $element_attributes, $custom_classes );
// Return the view.
return 'file:./view.php';
