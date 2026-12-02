// Tabs Overall Background contract — the EDITOR side.
// In 1.0.17 the Tabs block started publishing its Tab Background to the tab
// buttons and triggers through `--spectra-background-color` (`TAB_COLOUR_VARS`).
// The editor still painted the block's own Overall Background through that
// same variable, and the carrier was spread after it, so with both set the
// whole tab bar previewed the Tab Background. The front end was right all
// along: Overall Background is a registered per-device attribute there, emitted
// as `background-color` / `background-image`. (QA, 2026-11-30.)
//
// The editor now paints it the same way through `getOverallBackgroundStyles()`,
// which lives in `overall-background.js` free of imports so it runs here in
// plain node.
//
// Run: `npm run test:contract` (plain node, no deps).

import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname( fileURLToPath( import.meta.url ) );
const free = resolve( here, '..', '..' );
const NAME = 'tabs overall background editor contract';
const failures = [];
const check = ( name, ok, hint ) => {
	if ( ! ok ) {
		failures.push( `${ name } — ${ hint }` );
	}
};
const load = ( file, names ) => {
	const source = readFileSync( resolve( free, file ), 'utf8' );
	return new Function( `${ source.replace( /export const /g, 'const ' ) }\nreturn { ${ names.join( ', ' ) } };` )();
};

const { getOverallBackgroundStyles } = load( 'src/blocks/tabs/overall-background.js', [ 'getOverallBackgroundStyles' ] );
const { TAB_COLOUR_VARS } = load( 'src/helpers/nested-colour-carriers.js', [ 'TAB_COLOUR_VARS' ] );

// The tabs wrapper's style as render.js builds it: own background, then the carriers.
const wrapperStyle = ( attrs ) => {
	const carriers = Object.fromEntries(
		Object.entries( TAB_COLOUR_VARS )
			.filter( ( [ key ] ) => attrs[ key ] )
			.map( ( [ key, cssVar ] ) => [ cssVar, attrs[ key ] ] )
	);
	return { ...getOverallBackgroundStyles( attrs ), ...carriers };
};

const cases = [
	{
		name: 'Overall Background with a Tab Background set keeps its own colour (the reported case)',
		attrs: { backgroundColorTertiary: '#686868', backgroundColor: '#503aa8' },
		expect: { 'backgroundColor': '#686868', '--spectra-background-color': '#503aa8' },
	},
	{
		name: 'Overall gradient with a Tab gradient set keeps its own gradient',
		attrs: { backgroundGradientTertiary: 'linear-gradient(90deg,#000,#fff)', backgroundGradient: 'linear-gradient(0deg,red,blue)' },
		expect: { 'backgroundImage': 'linear-gradient(90deg,#000,#fff)', '--spectra-background-gradient': 'linear-gradient(0deg,red,blue)' },
	},
	{
		name: 'Overall Background alone paints the block and publishes nothing to the buttons',
		attrs: { backgroundColorTertiary: '#686868' },
		expect: { 'backgroundColor': '#686868', '--spectra-background-color': undefined },
	},
	{
		name: 'Tab Background alone leaves the block unpainted',
		attrs: { backgroundColor: '#503aa8' },
		expect: { 'backgroundColor': undefined, 'backgroundImage': undefined, '--spectra-background-color': '#503aa8' },
	},
	{
		name: 'nothing set emits nothing',
		attrs: {},
		expect: { backgroundColor: undefined, backgroundImage: undefined },
	},
];

for ( const { name, attrs, expect } of cases ) {
	const style = wrapperStyle( attrs );
	for ( const [ key, value ] of Object.entries( expect ) ) {
		check( `${ name } [${ key }]`, style[ key ] === value, `got ${ JSON.stringify( style[ key ] ) }, expected ${ JSON.stringify( value ) }` );
	}
}

// The helper writes real properties only — never a name a carrier also uses.
const own = Object.keys( getOverallBackgroundStyles( { backgroundColorTertiary: '#1', backgroundGradientTertiary: '#2' } ) );
check( 'the Overall Background never travels as a custom property', own.every( ( key ) => ! key.startsWith( '--' ) ), `wrote ${ own.join( ', ' ) }` );

// render.js must paint through the helper, in both the base style and the per-device preview.
const render = readFileSync( resolve( free, 'src/blocks/tabs/render.js' ), 'utf8' );
check( 'render.js imports the helper', /import \{ getOverallBackgroundStyles \} from '\.\/overall-background'/.test( render ), 'the helper is not imported' );
check( 'render.js uses the helper for the base style and the per-device preview', ( render.match( /getOverallBackgroundStyles\(/g ) || [] ).length >= 2, 'expected two calls' );
check( 'render.js no longer maps Overall Background to --spectra-background-color', ! /backgroundColorTertiary[^\n]*--spectra-background-color|key: 'backgroundColorTertiary'/.test( render ), 'the clashing carrier mapping is back' );

// The front end must keep emitting the same two properties, or the editor and the site drift apart.
const php = readFileSync( resolve( free, 'includes/Extensions/ResponsiveControls/class-responsive-attribute-css.php' ), 'utf8' );
check( 'PHP paints backgroundColorTertiary as background-color', /'backgroundColorTertiary'\s*=>\s*array\(\s*'property'\s*=>\s*'background-color'/.test( php ), 'the front-end definition changed; update the editor helper to match' );
check( 'PHP paints backgroundGradientTertiary as background-image', /'backgroundGradientTertiary'\s*=>\s*array\(\s*'property'\s*=>\s*'background-image'/.test( php ), 'the front-end definition changed; update the editor helper to match' );

if ( failures.length ) {
	console.error( `FAIL  ${ NAME }\n\n  - ${ failures.join( '\n  - ' ) }\n` );
	process.exit( 1 );
}

console.log( `ok    ${ NAME }: Overall Background paints as real properties and never shares the Tab Background carrier` );
