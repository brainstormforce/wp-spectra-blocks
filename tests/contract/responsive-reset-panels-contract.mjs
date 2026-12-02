// Contract test for the panels the responsive reset handler listens to.
// Run: `npm run test:contract` (plain node, no deps).
//
// THE BUG THIS EXISTS FOR. `ResponsiveControlsClickHandler` recognises a
// reset by the label of the ToolsPanel whose menu was clicked, from
// `RESPONSIVE_CONTROLS_PANELS`. A panel missing from that list is invisible to
// it: "Reset all" there runs core's reset alone, and for a per-device
// attribute that is not enough. Each row's `resetAllFilter` writes
// `{ key: undefined }` through the router from a stale `attributes.style`, so
// every write re-adds the keys the previous one removed, and core's own final
// `{ style }` write restores them all. The root attributes clear, the `style`
// bucket keeps every value, the device projection shows them again, and the
// saved page keeps painting them.
//
// Core's Color panel was missing. Every per-device colour a Spectra block
// registers is reset from there — the rows render into
// `InspectorControls group="color"` through `components/inspector-color` — so
// the login form's eight colours, an SVG Animators hover, a Text block's hover
// colour all survived "Reset all" (QA on #360, 2026-11-09, WP 7.1.4). Nothing
// else catches this: the PHP tests never load the editor, and the panel list
// is a plain array.
//
// So: the list must name the Color panel, and the shared colour control must
// still render into the group that core labels "Color".

import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname( fileURLToPath( import.meta.url ) );
const free = resolve( here, '..', '..' );

const failures = [];
const check = ( name, pass, detail = '' ) => {
	if ( ! pass ) {
		failures.push( `${ name }${ detail ? `\n    ${ detail }` : '' }` );
	}
};

const constants = readFileSync(
	resolve( free, 'src/extensions/responsive-controls/utils/constants.js' ),
	'utf8'
);

// The exported array, as source text.
const match = constants.match( /export const RESPONSIVE_CONTROLS_PANELS = \[([\s\S]*?)\];/ );
check( 'RESPONSIVE_CONTROLS_PANELS is still exported as an array literal', !! match );

const panels = match
	? [ ...match[ 1 ].replace( /\/\*[\s\S]*?\*\//g, '' ).replace( /\/\/.*$/gm, '' ).matchAll( /'([^']+)'/g ) ].map( ( m ) => m[ 1 ] )
	: [];

check(
	'the reset handler listens to core\'s Color panel',
	panels.includes( 'Color' ),
	`panels: ${ panels.join( ', ' ) }`
);

// The panels every other per-device control already relied on must still be there.
for ( const required of [ 'Dimensions', 'Typography', 'Border', 'Layout', 'Background' ] ) {
	check( `the reset handler still listens to the ${ required } panel`, panels.includes( required ) );
}

// The shared colour control renders into the group core labels "Color"; if it
// ever moved, the panel name above would stop matching.
const inspectorColor = readFileSync( resolve( free, 'src/components/inspector-color/index.js' ), 'utf8' );
check(
	'InspectorColor renders into InspectorControls group="color"',
	/<InspectorControls\s+group=["']color["']/.test( inspectorColor )
);

// The handler reads the panel name from the menu group label, which is the
// panel label — this is the DOM contract the list is matched against.
const handler = readFileSync( resolve( free, 'src/extensions/responsive-controls/index.js' ), 'utf8' );
check(
	'the handler matches the panel by its menu group label',
	handler.includes( '.components-menu-group__label' ) && handler.includes( 'RESPONSIVE_CONTROLS_PANELS' )
);

if ( failures.length ) {
	console.error( 'FAIL  responsive reset panels contract:' );
	for ( const failure of failures ) {
		console.error( `  - ${ failure }` );
	}
	process.exit( 1 );
}

console.log( `ok    responsive reset panels contract: Color plus ${ panels.length - 1 } other panels reach processReset()` );
