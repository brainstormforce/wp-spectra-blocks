<?php
/**
 * View for rendering the block.
 *
 * @since 3.0.0
 *
 * @package Spectra\Blocks\TabsChildTabButton
 */

use SpectraBlocks\Helpers\BlockAttributes;
use SpectraBlocks\Helpers\Core;

// Ensure attributes exist.
$current_tab = $attributes['currentTab'] ?? 0;
$show_text   = $attributes['showText'] ?? true;

// Strict compare: empty('0') is true in PHP, so a tab labelled "0" was replaced
// by the placeholder. Only a truly empty string falls back.
$text = $attributes['text'] ?? '';
// `"0"` is falsy and a boolean `false` is not a string — normalise BEFORE the
// strict compare, or `false` passes it and `wp_kses( false )` renders empty
// instead of falling back to the placeholder.
$text = is_scalar( $text ) ? (string) $text : '';
$text = '' !== $text ? $text : ( $attributes['placeholder'] ?? __( 'Tab', 'spectra-blocks' ) );

// The label must never contain an anchor: view.php always wraps it in a <button>,
// and an anchor nested inside a button is invalid, conflicting interactive HTML.
// Strip <a> tags (keeping inner text and all other formatting) via a kses
// allowlist, which also neutralizes malformed anchors that a regex would miss.
// Editor-side counterpart: removeAnchorTag() in @spectra-helpers.
if ( '' !== $text ) {
	$allowed_label_tags = wp_kses_allowed_html( 'post' );
	unset( $allowed_label_tags['a'] );
	$text = wp_kses( $text, $allowed_label_tags );
}
$icon = $attributes['icon'] ?? $block->context['spectra/tabs/icon'] ?? '';
// `iconPosition` in this block's block.json carries an `enum` but DELIBERATELY
// NO `default` — unlike its button / modal-trigger siblings. A default would make
// core's prepare_attributes_for_render() refill the attribute on every render, so
// the `??` below would never fall through and per-tabs inheritance from
// `spectra/tabs/iconPosition` would break silently. Do not "harmonize" it.
$icon_position = $attributes['iconPosition'] ?? $block->context['spectra/tabs/iconPosition'] ?? 'after'; // block.json enums validate both sources.
$flip_for_rtl  = $attributes['flipForRTL'] ?? false;
// Strict compare: an icon-only tab labelled "0" shipped with NO accessible
// name, because `empty('0')` is true. The label itself is fixed above; this is
// the same bug 17 lines down.
$aria_label = ( ! $show_text && '' !== $text ) ? $text : ''; // Aria label is only required when the text is not shown.

/*
 * Define text and background colours.
 *
 * Each resolves nearest first: this button's palette pick, then this button's
 * CUSTOM pick, then the tabs block's palette pick, then the tabs block's
 * custom pick. The button's own custom pick (`style.color.*`, which is where
 * core's colour support stores a non-palette colour) used to be missing from
 * the chain, so the carrier this paints — `--spectra-text-color` and friends —
 * held the PARENT's value even on a button that had chosen its own. At rest
 * nothing showed, because core also paints the custom pick inline and that
 * won; but the active and hover rules in `style.scss` read the carrier with
 * `!important`, so the current tab, and any tab under the pointer, took the
 * parent's colour instead of its own.
 *
 * `spectra/tabs/styleColorText` is the tabs block's whole `style` attribute,
 * so its custom text colour comes from the same place.
 *
 * @since 1.0.17
 */
$own_style    = $attributes['style']['color'] ?? array();
$parent_style = $block->context['spectra/tabs/styleColorText'] ?? array();
$parent_style = is_array( $parent_style ) ? ( $parent_style['color'] ?? array() ) : array();
$custom_pick  = static function ( $style, $key ) {
	return ( is_array( $style ) && isset( $style[ $key ] ) && is_string( $style[ $key ] ) && '' !== $style[ $key ] ) ? $style[ $key ] : null;
};

$text_color                       = $attributes['textColor'] ?? $custom_pick( $own_style, 'text' ) ?? $block->context['spectra/tabs/textColor'] ?? $custom_pick( $parent_style, 'text' ) ?? '';
$text_color_hover                 = $attributes['textColorHover'] ?? $block->context['spectra/tabs/textColorHover'] ?? '';
$text_color_active                = $attributes['textColorActive'] ?? $block->context['spectra/tabs/textColorActive'] ?? '';
$text_color_active_hover          = $attributes['textColorActiveHover'] ?? $block->context['spectra/tabs/textColorActiveHover'] ?? '';
$icon_color                       = $attributes['iconColor'] ?? $block->context['spectra/tabs/iconColor'] ?? '';
$icon_color_hover                 = $attributes['iconColorHover'] ?? $block->context['spectra/tabs/iconColorHover'] ?? '';
$icon_color_active                = $attributes['iconColorActive'] ?? $block->context['spectra/tabs/iconColorActive'] ?? '';
$icon_color_active_hover          = $attributes['iconColorActiveHover'] ?? $block->context['spectra/tabs/iconColorActiveHover'] ?? '';
$background_color                 = $attributes['backgroundColor'] ?? $custom_pick( $own_style, 'background' ) ?? $block->context['spectra/tabs/backgroundColor'] ?? '';
$background_color_hover           = $attributes['backgroundColorHover'] ?? $block->context['spectra/tabs/backgroundColorHover'] ?? '';
$background_color_active          = $attributes['backgroundColorActive'] ?? $block->context['spectra/tabs/backgroundColorActive'] ?? '';
$background_color_active_hover    = $attributes['backgroundColorActiveHover'] ?? $block->context['spectra/tabs/backgroundColorActiveHover'] ?? '';
$background_gradient              = $attributes['backgroundGradient'] ?? $custom_pick( $own_style, 'gradient' ) ?? $block->context['spectra/tabs/backgroundGradient'] ?? '';
$background_gradient_hover        = $attributes['backgroundGradientHover'] ?? $block->context['spectra/tabs/backgroundGradientHover'] ?? '';
$background_gradient_active       = $attributes['backgroundGradientActive'] ?? $block->context['spectra/tabs/backgroundGradientActive'] ?? '';
$background_gradient_active_hover = $attributes['backgroundGradientActiveHover'] ?? $block->context['spectra/tabs/backgroundGradientActiveHover'] ?? '';
$border_color_hover               = $attributes['borderColorHover'] ?? $block->context['spectra/tabs/borderColorHover'] ?? '';
$border_color_active              = $attributes['borderColorActive'] ?? $block->context['spectra/tabs/borderColorActive'] ?? '';
$border_color_active_hover        = $attributes['borderColorActiveHover'] ?? $block->context['spectra/tabs/borderColorActiveHover'] ?? '';

// Add the contexts required for the tab button's interactivity.
$tab_button_contexts = array(
	'currentTab' => $current_tab,
	'isActive'   => ( 0 === $current_tab ),
);

/*
 * Define base classes.
 *
 * The four `spectra-icon-color*` classes are gone. They gated the icon rules in
 * `style.scss`, and were computed from values `spectra/tabs` publishes as
 * context — so registering those per-device strips them before this runs and
 * the classes would never appear again.
 *
 * The rules read the custom properties directly now, each chaining back to the
 * state beneath it, which also replaces the two selector rules that used to
 * express "an icon colour is set but no icon hover colour".
 *
 * @since 1.0.17
 */
$icon_classes = array(
	'spectra-button__icon',
	"spectra-button__icon-position-$icon_position",
);

// Check if the icon is a custom SVG (array format or raw SVG string).
$is_custom_svg = ( is_array( $icon ) && isset( $icon['library'] ) && 'svg' === $icon['library'] )
	|| ( is_string( $icon ) && strpos( $icon, '<svg' ) !== false );

// Add the default specific icon props.
$icon_style = array(
	'transform' => ! empty( $attributes['rotation'] ) ? 'rotate(' . $attributes['rotation'] . 'deg)' : '',
);

// For custom SVGs, add fill:currentColor inline so they respect color settings.
// FontAwesome icons get fill from CSS (style.scss).
if ( $is_custom_svg ) {
	$icon_style['fill'] = 'currentColor';
}

$icon_props = array(
	'class'     => Core::concatenate_array( $icon_classes ),
	'focusable' => 'false',
	'style'     => $icon_style,
);

// Style and class configurations.
$config = array(
	array(
		'key'   => 'textColor',
		'value' => $text_color,
	),
	array(
		'key'   => 'textColorHover',
		'value' => $text_color_hover,
	),
	array(
		'key'   => 'textColorActive',
		'value' => $text_color_active,
	),
	array(
		'key'   => 'textColorActiveHover',
		'value' => $text_color_active_hover,
	),
	array(
		'key'     => 'iconColor',
		'css_var' => '--spectra-icon-color',
		'value'   => $icon_color,
	),
	array(
		'key'     => 'iconColorHover',
		'css_var' => '--spectra-icon-color-hover',
		'value'   => $icon_color_hover,
	),
	array(
		'key'     => 'iconColorActive',
		'css_var' => '--spectra-icon-color-active',
		'value'   => $icon_color_active,
	),
	array(
		'key'     => 'iconColorActiveHover',
		'css_var' => '--spectra-icon-color-active-hover',
		'value'   => $icon_color_active_hover,
	),
	array(
		'key'   => 'backgroundColor',
		'value' => $background_color,
	),
	array(
		'key'   => 'backgroundColorHover',
		'value' => $background_color_hover,
	),
	array(
		'key'   => 'backgroundColorActive',
		'value' => $background_color_active,
	),
	array(
		'key'   => 'backgroundColorActiveHover',
		'value' => $background_color_active_hover,
	),
	array(
		'key'   => 'backgroundGradient',
		'value' => $background_gradient,
	),
	array(
		'key'   => 'backgroundGradientHover',
		'value' => $background_gradient_hover,
	),
	array(
		'key'   => 'backgroundGradientActive',
		'value' => $background_gradient_active,
	),
	array(
		'key'   => 'backgroundGradientActiveHover',
		'value' => $background_gradient_active_hover,
	),
	array(
		'key'   => 'borderColorHover',
		'value' => $border_color_hover,
	),
	array(
		'key'   => 'borderColorActive',
		'value' => $border_color_active,
	),
	array(
		'key'   => 'borderColorActiveHover',
		'value' => $border_color_active_hover,
	),
);

// Base classes.
$custom_classes = array( 'wp-block-button', 'wp-block-button__link wp-element-button' );

// Get the block wrapper attributes, and extend the styles and classes.
$wrapper_attributes = BlockAttributes::get_wrapper_attributes( $attributes, $config, array( 'aria-label' => $aria_label ), $custom_classes );

// return the view.
return 'file:./view.php';
