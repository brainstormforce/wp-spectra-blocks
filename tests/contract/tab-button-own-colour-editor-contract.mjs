// Tab button own-colour contract — the EDITOR side.
// `tests/contract/tab-button-own-colour-contract.mjs` renders the built
// stylesheet against the markup controller.php emits, so it covers the front
// end. The canvas resolves the same chain in `render.js`, and it was wrong in
// its own way: it read the button's `textColor` (a palette slug) and fell
// straight through to the tabs block, skipping the button's own CUSTOM pick,
// which core stores in `style.color.text`. The carrier then held the tabs
// block's colour, the active-state rule read it `!important`, and the current
// tab previewed the parent's colour. (QA, 2026-11-10.)
//
// The chain now lives in `resolve-colours.js`, free of editor imports, so it
// can be exercised here in plain node: every combination of own / parent,
// palette / custom, for text, background and gradient, must resolve nearest
// first — exactly the order controller.php uses.
//
// Run: `npm run test:contract` (plain node, no deps).

import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname( fileURLToPath( import.meta.url ) );
const free = resolve( here, '..', '..' );
const NAME = 'tab button own-colour editor contract';
const failures = [];
const check = ( name, ok, hint ) => {
	if ( ! ok ) {
		failures.push( `${ name } — ${ hint }` );
	}
};

// The module is plain ES2020 with one named export and no imports; loaded as a
// function so this runs under the repo's CommonJS package.json.
const source = readFileSync( resolve( free, 'src/blocks/tabs-child-tab-button/resolve-colours.js' ), 'utf8' );
const { resolveTabButtonColours } = new Function( `${ source.replace( /export const /g, 'const ' ) }\nreturn { resolveTabButtonColours };` )();

const parentContext = ( { slug, custom, background, gradient } = {} ) => ( {
	'spectra/tabs/textColor': slug,
	'spectra/tabs/styleColorText': custom ? { color: { text: custom } } : undefined,
	'spectra/tabs/backgroundColor': background,
	'spectra/tabs/backgroundGradient': gradient,
} );

const cases = [
	{ name: 'own custom text beats the parent\'s palette pick (the reported case)', attributes: { style: { color: { text: '#00ff37' } } }, context: parentContext( { slug: 'vivid-red' } ), expect: { textColor: '#00ff37' } },
	{ name: 'own custom text beats the parent\'s custom pick', attributes: { style: { color: { text: '#00ff37' } } }, context: parentContext( { custom: '#ff0000' } ), expect: { textColor: '#00ff37' } },
	{ name: 'own palette pick beats the parent\'s custom pick', attributes: { textColor: 'luminous-vivid-amber', style: { color: { text: '#00ff37' } } }, context: parentContext( { custom: '#ff0000' } ), expect: { textColor: 'luminous-vivid-amber' } },
	{ name: 'no own pick takes the parent\'s palette pick', attributes: {}, context: parentContext( { slug: 'vivid-red' } ), expect: { textColor: 'vivid-red' } },
	{ name: 'no own pick takes the parent\'s custom pick', attributes: {}, context: parentContext( { custom: '#ff0000' } ), expect: { textColor: '#ff0000' } },
	{ name: 'an emptied own custom pick falls through to the parent', attributes: { style: { color: { text: '' } } }, context: parentContext( { custom: '#ff0000' } ), expect: { textColor: '#ff0000' } },
	{ name: 'nothing anywhere resolves to nothing', attributes: {}, context: parentContext(), expect: { textColor: undefined, backgroundColor: undefined, backgroundGradient: undefined } },
	{ name: 'own custom background beats the parent\'s background', attributes: { style: { color: { background: '#123456' } } }, context: parentContext( { background: 'pale-pink' } ), expect: { backgroundColor: '#123456' } },
	{ name: 'own custom gradient beats the parent\'s gradient', attributes: { style: { color: { gradient: 'linear-gradient(90deg,#000,#fff)' } } }, context: parentContext( { gradient: 'vivid-cyan-blue-to-vivid-purple' } ), expect: { backgroundGradient: 'linear-gradient(90deg,#000,#fff)' } },
	{ name: 'a missing context object does not throw', attributes: { style: { color: { text: '#00ff37' } } }, context: undefined, expect: { textColor: '#00ff37' } },
];

for ( const { name, attributes, context, expect } of cases ) {
	let result;
	try {
		result = resolveTabButtonColours( attributes, context );
	} catch ( error ) {
		check( name, false, `threw ${ error.message }` );
		continue;
	}
	for ( const [ key, value ] of Object.entries( expect ) ) {
		check( `${ name } [${ key }]`, result[ key ] === value, `got ${ JSON.stringify( result[ key ] ) }, expected ${ JSON.stringify( value ) }` );
	}
}

// render.js must use the resolver for the three it covers and no longer default them from context.
const render = readFileSync( resolve( free, 'src/blocks/tabs-child-tab-button/render.js' ), 'utf8' );
check( 'render.js resolves text, background and gradient through resolveTabButtonColours', /\{\s*textColor,\s*backgroundColor,\s*backgroundGradient\s*\}\s*=\s*resolveTabButtonColours\(/.test( render ), 'the resolver is not wired into the editor render' );
check( 'render.js no longer defaults textColor from the tabs block directly', ! /textColor\s*=\s*inheritedTextColor/.test( render ), 'the old chain that skipped the own custom pick is back' );

if ( failures.length ) {
	console.error( `FAIL  ${ NAME }\n\n  - ${ failures.join( '\n  - ' ) }\n` );
	process.exit( 1 );
}

console.log( `ok    ${ NAME }: ${ cases.length } precedence cases resolve nearest first, as controller.php does` );
