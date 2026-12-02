<?php
/**
 * Controller for rendering the block.
 *
 * @since 3.0.0
 *
 * @package Spectra\Blocks\TabsChildTabpanel
 */

use SpectraBlocks\Helpers\BlockAttributes;

// Set the attributes with fallback if required.
$current_tab = $attributes['currentTab'] ?? 0;

/*
 * The six colour resolutions that stood here are gone, along with the `$config`
 * entries that painted them.
 *
 * `spectra/tabs` owns these, shows the only UI for them and publishes them as
 * `…Secondary` context. Resolving the chain here and painting the winner inline
 * is what stopped any of it being per-device: an inline declaration outranks a
 * stylesheet rule of any specificity, so the base value applied at every width.
 *
 * Both levels now emit under `--spectra-panel-*`, each on its own element, and
 * the nearer one wins. `style.scss` reads the carriers, ungated — the classes
 * that gated those rules came from this very paint.
 *
 * Only the three `…Hover` attributes were ever this block's own. The rest-state
 * reads named attributes `block.json` never declared, so they always fell
 * through to context.
 *
 * The `$style_color_text` fallback goes too, and is not missed: it came from
 * the tabs block's own `style.color.text`, which core paints as a real `color`
 * on the tabs element. With nothing else set, `color: var(--spectra-panel-text-color)`
 * is invalid at computed-value time, falls back to `unset`, and inherits that
 * same colour.
 *
 * @since 1.0.17
 */

// Add the contexts required for the tabpanel's interactivity.
$tabpanel_contexts = array(
	'currentTab' => $current_tab,
	'isActive'   => ( 0 === $current_tab ),
);

// Style and class configurations.
$config = array();

// Get the block wrapper attributes, and extend the styles and classes.
$wrapper_attributes = BlockAttributes::get_wrapper_attributes( $attributes, $config );

// Return the view.
return 'file:./view.php';
