/**
 * Carrier variables for colours a parent publishes and a nested block paints.
 *
 * WHY THIS EXISTS
 *
 * Several blocks declare a colour, show the only UI for it, and hand it to a
 * nested block through `providesContext`. The painter resolved that chain in
 * PHP and applied the winner INLINE, and an inline declaration outranks a
 * stylesheet rule of any specificity — so none of it could ever be per-device.
 *
 * Each level now emits its own value on its OWN element and the nearest one
 * wins by inheritance, which reproduces the precedence exactly and survives
 * being banded.
 *
 * A CARRIER is needed wherever one element has to publish two different values
 * for the same logical property. The accordion's item wears
 * `--spectra-text-color` itself while the header inside it wants the
 * `…Secondary` value; the tabs block publishes one set for its buttons and
 * triggers and another for its panel, and both subtrees inherit from it. In
 * both cases one set of names cannot carry both values, so the second set
 * travels under its own.
 *
 * Shared by the `render.js` files so the canvas cannot drift from
 * `ATTR_DEFINITIONS` in `class-responsive-attribute-css.php`, which emits the
 * same names on the front end.
 *
 * @since x.x.x
 */

/**
 * The six `…Secondary` attributes, as published by the accordion and the item.
 *
 * @since x.x.x
 * @type {Object}
 */
export const HEADER_COLOUR_VARS_SECONDARY = {
	textColorSecondary: '--spectra-header-text-color',
	textColorHoverSecondary: '--spectra-header-text-color-hover',
	backgroundColorSecondary: '--spectra-header-background-color',
	backgroundColorHoverSecondary: '--spectra-header-background-color-hover',
	backgroundGradientSecondary: '--spectra-header-background-gradient',
	backgroundGradientHoverSecondary: '--spectra-header-background-gradient-hover',
};

/**
 * The header's own three, which win over both ancestors by sitting on it.
 *
 * There is no rest-state counterpart because the header declares none — its
 * controller read `textColor` and friends, but `block.json` never declared
 * them, so those reads always fell straight through to context.
 *
 * @since x.x.x
 * @type {Object}
 */
export const HEADER_COLOUR_VARS_OWN = {
	textColorHover: '--spectra-header-text-color-hover',
	backgroundColorHover: '--spectra-header-background-color-hover',
	backgroundGradientHover: '--spectra-header-background-gradient-hover',
};

/**
 * The hover carriers the accordion publishes and an item may override.
 *
 * Emitted by `spectra/accordion` on itself and by `spectra/accordion-child-item`
 * on itself, under the same names. The item sits one level nearer the element
 * that reads them, so its own value wins for that item and only that item.
 *
 * `accordion-child-item/style.scss` applies them in the item's three hover
 * states. Keeping the VALUE here and the STATE there is deliberate: `:hover` on
 * the accordion would mean "anywhere inside it", where it has to mean "on this
 * one item".
 *
 * @since x.x.x
 * @type {Object}
 */
export const ITEM_HOVER_VARS = {
	textColorHover: '--spectra-text-color-hover',
	backgroundColorHover: '--spectra-background-color-hover',
	backgroundGradientHover: '--spectra-background-gradient-hover',
};

/**
 * The carrier variables for `tabs-child-tabpanel`'s colours.
 *
 * `spectra/tabs` publishes TWO colour sets from one element — the primary set
 * the tab buttons and triggers wear, and this `…Secondary` set the panel wears.
 * `tabs > tab-wrapper > tab-trigger` and `tabs > tabpanel` are different
 * subtrees but both inherit from that element, so one set of names cannot carry
 * both values. Hence a carrier, exactly as for the accordion's header.
 *
 * The panel's own three hover colours use the same names, emitted on the panel,
 * so they win for that panel by sitting one level nearer.
 *
 * @since x.x.x
 * @type {Object}
 */
export const PANEL_COLOUR_VARS_SECONDARY = {
	textColorSecondary: '--spectra-panel-text-color',
	textColorHoverSecondary: '--spectra-panel-text-color-hover',
	backgroundColorSecondary: '--spectra-panel-background-color',
	backgroundColorHoverSecondary: '--spectra-panel-background-color-hover',
	backgroundGradientSecondary: '--spectra-panel-background-gradient',
	backgroundGradientHoverSecondary: '--spectra-panel-background-gradient-hover',
};

/**
 * The panel's own three, which win over the tabs block by sitting on the panel.
 *
 * @since x.x.x
 * @type {Object}
 */
export const PANEL_COLOUR_VARS_OWN = {
	textColorHover: '--spectra-panel-text-color-hover',
	backgroundColorHover: '--spectra-panel-background-color-hover',
	backgroundGradientHover: '--spectra-panel-background-gradient-hover',
};

/**
 * The colours the tab buttons and triggers wear, published by `spectra/tabs`.
 *
 * Unlike the panel's set these need no carrier: the consumers already read
 * exactly these names, and the panel — the only other subtree under the tabs
 * element — reads `--spectra-panel-*`, so nothing collides.
 *
 * Emitted on the tabs element rather than under a descendant selector. A
 * descendant rule would score one class higher than a consumer's own rule, so
 * the day a consumer's own colour becomes per-device the precedence would
 * invert. Consumers' own values are inline paints today and still win; banded
 * later, they will win by nesting.
 *
 * Border colours are absent by design — they have no resting value to chain
 * back to; see the note beside them in `class-responsive-attribute-css.php`.
 *
 * @since x.x.x
 * @type {Object}
 */
export const TAB_COLOUR_VARS = {
	textColorHover: '--spectra-text-color-hover',
	textColorActive: '--spectra-text-color-active',
	textColorActiveHover: '--spectra-text-color-active-hover',
	backgroundColor: '--spectra-background-color',
	backgroundColorHover: '--spectra-background-color-hover',
	backgroundColorActive: '--spectra-background-color-active',
	backgroundColorActiveHover: '--spectra-background-color-active-hover',
	backgroundGradient: '--spectra-background-gradient',
	backgroundGradientHover: '--spectra-background-gradient-hover',
	backgroundGradientActive: '--spectra-background-gradient-active',
	backgroundGradientActiveHover: '--spectra-background-gradient-active-hover',
	iconColor: '--spectra-icon-color',
	iconColorHover: '--spectra-icon-color-hover',
	iconColorActive: '--spectra-icon-color-active',
	iconColorActiveHover: '--spectra-icon-color-active-hover',
};
