/**
 * The colours a tab button paints on its carriers, nearest source first.
 *
 * Mirrors `controller.php`, which the front end uses: the button's own palette
 * pick, then its own CUSTOM pick, then the tabs block's palette pick, then the
 * tabs block's custom pick. Core stores a custom pick in `style.color`, not in
 * `textColor`, so a chain that reads `textColor` alone skips it.
 *
 * The editor used to skip it. A button with a custom colour of its own filled
 * its carrier from the tabs block instead, and because the active-state rule
 * reads that carrier `!important` — which out-ranks the inline paint core gives
 * the custom pick — the current tab previewed the tabs block's colour. The
 * front end was corrected in #1229; this is the same chain for the canvas.
 * (QA, 2026-11-10: "custom color in tab parent and custom color in tab button,
 * it's taking the parent value — still present in editor".)
 *
 * Kept free of editor imports so it can be unit-tested in plain node — see
 * `tests/contract/tab-button-own-colour-editor-contract.mjs`.
 *
 * @since x.x.x
 */

/**
 * A custom pick from a core `style` object, or nothing.
 *
 * @since x.x.x
 * @param {Object|undefined} style The block's `style` attribute.
 * @param {string}           key   `text`, `background` or `gradient`.
 * @return {string|undefined} The custom value when one is set.
 */
const customPick = ( style, key ) => {
	const value = style?.color?.[ key ];

	return typeof value === 'string' && '' !== value ? value : undefined;
};

/**
 * Resolve the text, background and gradient a tab button paints.
 *
 * @since x.x.x
 * @param {Object} attributes The button's attributes.
 * @param {Object} context    The block context the tabs block provides.
 * @return {{textColor: (string|undefined), backgroundColor: (string|undefined), backgroundGradient: (string|undefined)}} The resolved values; `undefined` where nothing applies.
 */
export const resolveTabButtonColours = ( attributes = {}, context = {} ) => {
	const own = attributes.style;
	// Despite its name this context carries the tabs block's whole `style`.
	const parent = context[ 'spectra/tabs/styleColorText' ];

	return {
		textColor:
			attributes.textColor ??
			customPick( own, 'text' ) ??
			context[ 'spectra/tabs/textColor' ] ??
			customPick( parent, 'text' ),
		backgroundColor:
			attributes.backgroundColor ??
			customPick( own, 'background' ) ??
			context[ 'spectra/tabs/backgroundColor' ],
		backgroundGradient:
			attributes.backgroundGradient ??
			customPick( own, 'gradient' ) ??
			context[ 'spectra/tabs/backgroundGradient' ],
	};
};
