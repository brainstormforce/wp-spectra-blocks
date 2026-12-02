/**
 * The Tabs block's own Overall Background, as real properties.
 *
 * It used to be painted through `--spectra-background-color` and
 * `--spectra-background-gradient` on the Tabs element. Those names also carry
 * the Tab Background down to the tab buttons and triggers (`TAB_COLOUR_VARS`),
 * and that carrier is applied after, so with both set the whole tab bar took
 * the Tab Background in the editor. The front end never had the clash: Overall
 * Background is a registered per-device attribute there, emitted as
 * `background-color` / `background-image` by `ResponsiveAttributeCSS`, so the
 * editor does the same.
 *
 * Kept free of imports so `tests/contract/tabs-overall-background-editor-contract.mjs`
 * can load it in plain node.
 *
 * @since 1.0.17
 * @param {Object} attrs The block attributes.
 * @return {Object} Style declarations, empty when neither value is set.
 */
export const getOverallBackgroundStyles = ( attrs = {} ) => ( {
	...( attrs.backgroundColorTertiary ? { backgroundColor: attrs.backgroundColorTertiary } : {} ),
	...( attrs.backgroundGradientTertiary ? { backgroundImage: attrs.backgroundGradientTertiary } : {} ),
} );
