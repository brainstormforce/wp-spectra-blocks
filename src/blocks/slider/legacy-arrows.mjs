/**
 * Fold the retired `displayArrows` attribute into `navigation`.
 *
 * The Slider used to have two arrow switches: `navigation` (the panel's "Show
 * Navigation Arrows") and `displayArrows`, which had no control. The
 * create-slider ability wrote `displayArrows: false`, and that hid the arrows
 * for good: the panel still said they were on, and turning it off and on again
 * could not bring them back (#1242).
 *
 * `displayArrows` is no longer registered, so the editor drops it when it
 * parses the block. This runs first, on `blocks.getBlockAttributes`, and turns
 * a stored `displayArrows: false` into `navigation: false`. The arrows stay
 * hidden, as before, and the panel now says so and can turn them back on.
 * Parsing is not a change, so the post isn't marked dirty; the next save
 * stores `navigation: false` and drops `displayArrows`. Until then the render
 * file folds it the same way.
 *
 * Framework-free so the contract test can import it.
 *
 * @since x.x.x
 * @param {Object} attributes    Attributes parsed for the registered schema.
 * @param {Object} rawAttributes Attributes as stored in the block comment.
 * @return {Object} The attributes, with `navigation: false` when the stored
 *                  block had `displayArrows: false`.
 */
export const foldLegacyArrows = ( attributes, rawAttributes ) => {
	if ( false !== rawAttributes?.displayArrows || false === attributes?.navigation ) {
		return attributes;
	}

	return { ...attributes, navigation: false };
};
