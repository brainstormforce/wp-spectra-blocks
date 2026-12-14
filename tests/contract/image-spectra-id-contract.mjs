// Contract test for when a markup-backed block (core/image) gets a `spectraId`.
// Run: `npm run test:contract` (plain node, no deps).
//
// Guards the fix for #1280. The editor used to give every responsive-capable
// block an ID on mount. For `core/image` that saved an ID into every image and
// marked every post with one as changed as soon as it was opened, although the
// image's base layer is core's inline output and needs no ID. Now a
// markup-backed block gets its ID only once `usesSpectraId()` says it holds a
// value Spectra paints: a per-device value, or a Spectra-only property in
// `style` such as Pro's Block Position. Spectra's own blocks still get one on
// mount.
//
// `usesSpectraId()` must agree with `ResponsiveControls::block_uses_spectra_id()`
// in PHP: if the editor skips an ID that the renderer needs, the value is
// painted under a random ID with the CSS cache off; if the renderer drops an ID
// the editor created, the value is not painted at all.
//
// The function and the helpers it calls are cut out of the real source and
// evaluated in a VM: helpers.js holds JSX and extensionless imports that plain
// node cannot load, and there is no JS unit harness to hang a normal test off.

import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { runInNewContext } from 'node:vm';

const here = dirname( fileURLToPath( import.meta.url ) );
const plugin = resolve( here, '..', '..' );
const helpersPath = resolve( plugin, 'src/extensions/responsive-controls/utils/helpers.js' );
const source = readFileSync( helpersPath, 'utf8' );

const failures = [];
const check = ( name, pass, detail = '' ) => {
	if ( ! pass ) {
		failures.push( `${ name }${ detail ? `\n    ${ detail }` : '' }` );
	}
};

/**
 * Cut one top-level `const name = …;` declaration out of the source.
 *
 * @param {string} name Declared name.
 * @return {string} The declaration, without `export`.
 */
const declaration = ( name ) => {
	const start = source.search( new RegExp( `^(export )?const ${ name } = `, 'm' ) );
	if ( -1 === start ) {
		throw new Error( `${ name } is not declared in helpers.js` );
	}
	// Top-level declarations end at the first `;` that closes a line at column 0.
	const end = source.indexOf( '\n', source.slice( start ).search( /^(\};|[^\s].*;)$/m ) + start );
	return source.slice( start, end ).replace( /^export /, '' );
};

// The child-layout keys come from the real sources, JS and PHP, which must agree.
const keysIn = ( text ) => [ ...text.matchAll( /'(\w+)'/g ) ].map( ( match ) => match[ 1 ] );
const storeSource = readFileSync( resolve( plugin, 'src/extensions/responsive-controls/utils/style-store.js' ), 'utf8' );
const phpSource = readFileSync( resolve( plugin, 'includes/Extensions/class-responsive-controls.php' ), 'utf8' );
const childLayoutKeys = keysIn( storeSource.match( /export const CORE_CHILD_LAYOUT_KEYS = Object\.freeze\( \[([^\]]*)\]/ )?.[ 1 ] ?? '' );
const phpChildLayoutKeys = keysIn( phpSource.match( /const CORE_CHILD_LAYOUT_KEYS = array\(([^)]*)\)/ )?.[ 1 ] ?? '' );

check( 'CORE_CHILD_LAYOUT_KEYS is read from style-store.js', childLayoutKeys.includes( 'selfStretch' ) && childLayoutKeys.includes( 'columnSpan' ), JSON.stringify( childLayoutKeys ) );
check( 'CORE_CHILD_LAYOUT_KEYS match in JS and PHP', JSON.stringify( childLayoutKeys ) === JSON.stringify( phpChildLayoutKeys ), `${ childLayoutKeys } vs ${ phpChildLayoutKeys }` );

const sandbox = {
	DEVICE_TO_STYLE_STATE: { 'base': '', '@tablet': '@tablet', '@mobile': '@mobile' },
	CORE_CHILD_LAYOUT_KEYS: childLayoutKeys,
};
sandbox.globalThis = sandbox;
runInNewContext(
	[ 'isObject', 'isArray', 'isNil', 'hasValue', 'usesSpectraId' ].map( declaration ).join( '\n' ) +
		'\n;globalThis.usesSpectraId = usesSpectraId;',
	sandbox
);
const { usesSpectraId } = sandbox;

// --- behaviour: the same cases as CoreImageSpectraIdTest in PHP ----------------

const position = { spectraPositioningEnabled: true, spectraPositioningPosition: 'absolute', spectraPositioningTop: '30px' };

const needsId = {
	'tablet viewport state': { style: { '@tablet': { border: { radius: '12px' } } } },
	'mobile viewport state': { style: { '@mobile': { spacing: { margin: { top: '8px' } } } } },
	'store tablet layer': { responsiveControls: { '@tablet': { width: '200px' } } },
	'store mobile layer': { responsiveControls: { '@mobile': { width: '120px' } } },
	'legacy store tablet layer (md)': { responsiveControls: { md: { width: '200px' } } },
	'legacy store mobile layer (sm)': { responsiveControls: { sm: { width: '120px' } } },
	'Block Position in style': { style: { ...position }, ...position },
	// #1419: core paints child layout only at render time, and Spectra strips
	// `style.layout` first, so a desktop-only value is Spectra's to paint.
	'desktop-only Width: Fixed': { style: { layout: { selfStretch: 'fixedNoShrink', flexSize: '140px' } } },
	'desktop-only Width: Fixed, pre-7.1 value': { style: { layout: { selfStretch: 'fixed', flexSize: '140px' } } },
	'desktop-only Width: Fill': { style: { layout: { selfStretch: 'fill' } } },
	'desktop-only Width: Fit': { style: { layout: { selfStretch: 'fit' } } },
	'desktop-only grid column span': { style: { layout: { columnSpan: 2 } } },
	'desktop-only grid start and row span': { style: { layout: { columnStart: 2, rowSpan: 2 } } },
	'child layout in the store base layer': {
		responsiveControls: { base: { style: { layout: { selfStretch: 'fixedNoShrink', flexSize: '140px' } } } },
	},
};

const noId = {
	'fresh block (defaults only)': { alt: '', caption: '', responsiveControls: {}, spectraAnimationType: '', spectraZIndex: null },
	'image chosen, nothing styled': { id: 893, url: 'x.png', sizeSlug: 'large', responsiveControls: {} },
	'desktop-only border': { style: { border: { radius: '20px' } } },
	'desktop-only margin and shadow': { style: { spacing: { margin: { top: '8px' } }, shadow: 'var:preset|shadow|natural' } },
	'only the base layer of the store': { responsiveControls: { base: { width: '300px' }, lg: { width: '300px' } } },
	'empty viewport state': { style: { '@tablet': {}, '@mobile': { border: {} } } },
	'Spectra key left empty in style': { style: { spectraPositioningTop: '' } },
	'unpainted Spectra feature (animation)': { spectraAnimationType: 'fadeIn' },
	'child layout keys left empty': { style: { layout: { selfStretch: '', flexSize: null } } },
};

Object.entries( needsId ).forEach( ( [ name, attributes ] ) => {
	check( `needs an ID: ${ name }`, true === usesSpectraId( attributes ), JSON.stringify( attributes ) );
} );

Object.entries( noId ).forEach( ( [ name, attributes ] ) => {
	check( `needs no ID: ${ name }`, false === usesSpectraId( attributes ), JSON.stringify( attributes ) );
} );

check( 'tolerates missing attributes', false === usesSpectraId( undefined ) && false === usesSpectraId( {} ) );

// --- source: the ID effect is gated for markup-backed blocks ------------------

const hoc = source.slice( source.indexOf( 'export const withResponsiveControls' ) );

check(
	'a markup-backed block needs an ID only when usesSpectraId() says so',
	/const needsSpectraId = ! markupBacked \|\| usesSpectraId\( attributes \);/.test( hoc ) &&
		/const markupBacked = savesAttributesToMarkup\( name \);/.test( hoc )
);

check(
	'the ID effect does nothing when the ID exists or is not needed',
	/if \( spectraId \|\| ! needsSpectraId \) \{\s*return;\s*\}/.test( hoc )
);

check(
	'a lazily created ID adds no undo step of its own',
	/if \( markupBacked \) \{\s*__unstableMarkNextChangeAsNotPersistent\(\);\s*\}/.test( hoc )
);

check(
	'the ID is no longer created unconditionally on mount',
	! /\}, \[\] \); \/\/ Run once on mount\./.test( hoc.slice( 0, hoc.indexOf( 'const deviceType' ) ) )
);

if ( failures.length ) {
	console.error( `image-spectra-id contract: ${ failures.length } failure(s)\n  - ${ failures.join( '\n  - ' ) }` );
	process.exit( 1 );
}

console.log( `image-spectra-id contract: ${ Object.keys( needsId ).length + Object.keys( noId ).length + 7 } checks passed` );
