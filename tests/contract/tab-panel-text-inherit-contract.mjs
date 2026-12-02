// Tab panel text-inherit contract.
// A tab panel's text colour has to reach the HEADINGS inside it. Themes colour
// headings explicitly (Astra's `h2`, Spectra One's theme.json), so a heading
// only follows the panel when the panel's stylesheet forces its descendants to
// inherit — which the 1.0.14 stylesheet did and the carrier rewrite dropped.
// QA, 2026-11-10: "Panel text hover is not working" — the canvas turned the
// heading orange, the front end kept the theme colour.
//
// Renders the BUILT stylesheets against the markup the front end emits, with a
// theme-like heading rule and core's palette paint in the fixture, and asserts
// the colour the browser lands on for a heading, a paragraph and a child that
// authored a colour of its own — for all four sources of a panel text colour:
// the panel's own hover, the panel's own resting colour (core's paint), and
// the tabs block's Panel Text and Panel Text Hover.
//
// Needs the build (`npm run build`) and Playwright's Chromium; skips with a
// notice where the browser is not installed.

import { readFileSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const here = dirname( fileURLToPath( import.meta.url ) );
const root = resolve( here, '..', '..' );
const NAME = 'tab panel text-inherit contract';
const failures = [];
const check = ( name, ok, hint ) => {
	if ( ! ok ) {
		failures.push( `${ name } — ${ hint }` );
	}
};
const fail = ( reason ) => {
	console.error( `FAIL  ${ NAME }\n\n  - ${ reason }\n` );
	process.exit( 1 );
};

const executable = chromium.executablePath();
if ( ! existsSync( executable ) ) {
	console.warn( `skip  ${ NAME }: Playwright's Chromium is not installed (${ executable }) — run \`npx playwright install chromium\` to run it` );
	process.exit( 0 );
}

const built = [ 'tabs', 'tabs-child-tabpanel', 'content' ]
	.map( ( block ) => {
		const file = resolve( root, 'build', 'blocks', block, 'style-index.css' );
		if ( ! existsSync( file ) ) {
			fail( `${ file } is missing — run \`npm run build\` first` );
		}
		return readFileSync( file, 'utf8' );
	} )
	.join( '\n' );

// The theme: body text one colour, headings another, as Astra and Spectra One
// both do. Core: the palette class a child's own pick paints, `!important`.
const theme = `
	body { margin: 0; padding: 120px 0 200px; font: 16px sans-serif; color: #4b5563; }
	h2, .entry-content :where(h2) { color: #112233; }
	.has-vivid-red-color { color: #cf2e2e !important; }
`;
const children = ( id ) => `
	<h2 id="${ id }-h2" class="wp-block-spectra-content">Heading</h2>
	<p id="${ id }-p" class="wp-block-spectra-content">Text block</p>
	<p id="${ id }-own" class="wp-block-spectra-content has-text-color has-vivid-red-color">Own palette colour</p>
	<p id="${ id }-ownhover" class="wp-block-spectra-content spectra-has-text-color-hover" style="color:#123456">Own hover colour</p>`;
const fixture = `<!doctype html><html><head><style>${ theme }</style><style>${ built }</style></head><body><div class="entry-content">
	<!-- A: the panel's own Text Hover, as the generator and the marker leave it -->
	<div data-spectra-id="tabsA" class="wp-block-spectra-tabs">
		<div data-spectra-id="pA" class="wp-block-spectra-tabs-child-tabpanel spectra-has-text-color-hover" style="--spectra-panel-text-color-hover:#ff6900">${ children( 'a' ) }</div>
	</div>
	<!-- B: the panel's own resting colour, as core paints a palette pick -->
	<div data-spectra-id="tabsB" class="wp-block-spectra-tabs">
		<div data-spectra-id="pB" class="wp-block-spectra-tabs-child-tabpanel has-text-color has-vivid-green-cyan-color" style="color:#00d084">${ children( 'b' ) }</div>
	</div>
	<!-- C: the tabs block's Panel Text and Panel Text Hover, inherited carriers -->
	<div data-spectra-id="tabsC" class="wp-block-spectra-tabs spectra-has-text-color-secondary spectra-has-text-color-hover-secondary" style="--spectra-panel-text-color:#00d084;--spectra-panel-text-color-hover:#ff6900">
		<div data-spectra-id="pC" class="wp-block-spectra-tabs-child-tabpanel">${ children( 'c' ) }</div>
	</div>
</div></body></html>`;

const browser = await chromium.launch();
const page = await browser.newPage( { viewport: { width: 1280, height: 1400 } } );
await page.setContent( fixture );
const park = () => page.mouse.move( 5, 5 );
const colour = ( id ) => page.$eval( `#${ id }`, ( el ) => el.ownerDocument.defaultView.getComputedStyle( el ).color );
const THEME_HEADING = 'rgb(17, 34, 51)';
const ORANGE = 'rgb(255, 105, 0)';
const GREEN = 'rgb(0, 208, 132)';
const RED = 'rgb(207, 46, 46)';
const OWN_HOVER = 'rgb(18, 52, 86)';

// A — own hover.
await park();
check( 'A: with no resting colour the heading keeps the theme colour', ( await colour( 'a-h2' ) ) === THEME_HEADING, `heading at rest is ${ await colour( 'a-h2' ) }` );
await page.hover( '[data-spectra-id="pA"]', { position: { x: 4, y: 4 } } );
check( 'A: the heading takes the panel\'s own hover colour', ( await colour( 'a-h2' ) ) === ORANGE, `heading on hover is ${ await colour( 'a-h2' ) } — the theme heading rule still wins` );
check( 'A: the paragraph takes the panel\'s own hover colour', ( await colour( 'a-p' ) ) === ORANGE, `paragraph on hover is ${ await colour( 'a-p' ) }` );
check( 'A: a child with its own palette colour keeps it on hover', ( await colour( 'a-own' ) ) === RED, `own-coloured child on hover is ${ await colour( 'a-own' ) }` );
check( 'A: a child with its own hover colour is not forced to inherit', ( await colour( 'a-ownhover' ) ) === OWN_HOVER, `own-hover child on hover is ${ await colour( 'a-ownhover' ) }` );
await park();

// B — own resting colour, core's paint.
check( 'B: the heading takes the panel\'s own resting colour', ( await colour( 'b-h2' ) ) === GREEN, `heading is ${ await colour( 'b-h2' ) }` );
check( 'B: a child with its own palette colour keeps it', ( await colour( 'b-own' ) ) === RED, `own-coloured child is ${ await colour( 'b-own' ) }` );

// C — the tabs block's Panel Text and Panel Text Hover.
check( 'C: the heading takes the tabs block\'s Panel Text', ( await colour( 'c-h2' ) ) === GREEN, `heading at rest is ${ await colour( 'c-h2' ) }` );
await page.hover( '[data-spectra-id="pC"]', { position: { x: 4, y: 4 } } );
check( 'C: the heading takes the tabs block\'s Panel Text Hover', ( await colour( 'c-h2' ) ) === ORANGE, `heading on hover is ${ await colour( 'c-h2' ) }` );
check( 'C: a child with its own palette colour keeps it on hover', ( await colour( 'c-own' ) ) === RED, `own-coloured child on hover is ${ await colour( 'c-own' ) }` );
await park();

await browser.close();

if ( failures.length ) {
	console.error( `FAIL  ${ NAME }\n\n  - ${ failures.join( '\n  - ' ) }\n` );
	process.exit( 1 );
}

console.log( `ok    ${ NAME }: headings follow all four panel text colours; a child's own colour still wins` );
