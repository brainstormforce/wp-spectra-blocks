/**
 * Resolve a palette slug to the preset property the theme defines for it.
 *
 * Core stores a palette pick as its SLUG — `textColor: 'vivid-cyan-blue'` —
 * and paints it with a `has-vivid-cyan-blue-color` class rather than a value.
 * The responsive-controls extension stores a narrower device's pick the same
 * way, in the state layer, and there is no class for that one: the only paint
 * a band gets is the preview CSS the block's producer emits. Emitted as the
 * bare word, `color:vivid-cyan-blue` is not a colour and is dropped, so the
 * canvas kept showing the desktop colour on Tablet and Mobile.
 *
 * Resolved the way core names the property, `--wp--preset--color--<slug>`
 * with the slug kebab-cased (`base2` is declared as `base-2`), and only for a
 * slug the editor's palette declares — anything else, a hex, an `rgb()`, a
 * `var()` or a keyword, passes through as it was. The PHP side does the same
 * in `ResponsiveAttributeCSS::format_colour()` for the front end.
 *
 * @since x.x.x
 */

/**
 * WordPress dependencies.
 */
import { select } from '@wordpress/data';

/**
 * Kebab-case a slug the way `_wp_to_kebab_case()` does: split on case changes
 * and between letters and digits, join with hyphens, lower-case.
 *
 * @since x.x.x
 * @param {string} value The slug.
 * @return {string} The kebab-cased slug.
 */
export const toKebabCase = ( value ) =>
	( value.match( /[A-Z]{2,}(?=[A-Z][a-z]|[0-9]|\b)|[A-Z]?[a-z]+|[A-Z]+|[0-9]+/g ) || [ value ] )
		.join( '-' )
		.toLowerCase();

/**
 * The slugs the editor's palette declares, every origin merged.
 *
 * @since x.x.x
 * @return {Set<string>} The slugs; empty outside the editor.
 */
const paletteSlugs = () => {
	const settings = select( 'core/block-editor' )?.getSettings?.() || {};
	const palette = settings.__experimentalFeatures?.color?.palette;
	const entries = palette && typeof palette === 'object'
		? Object.values( palette ).flat()
		: settings.colors || [];

	return new Set( entries.map( ( entry ) => entry?.slug ).filter( Boolean ) );
};

/**
 * Resolve a stored colour to a preset `var()` when it is a declared palette slug.
 *
 * @since x.x.x
 * @param {*} value The stored value.
 * @return {*} The preset `var()` for a declared slug, otherwise the value unchanged.
 */
export const resolvePaletteSlug = ( value ) => {
	if ( typeof value !== 'string' || ! /^[A-Za-z0-9_-]+$/.test( value ) ) {
		return value;
	}

	return paletteSlugs().has( value ) ? `var(--wp--preset--color--${ toKebabCase( value ) })` : value;
};
