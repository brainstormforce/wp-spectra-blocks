// Accordion inherited-colour contract.
// Two colours an accordion hands down stopped reaching their target in 1.0.17
// (package testing, a page built on 1.0.16 and opened on 1.0.17):
//
// 1. The accordion's Text colour (and Text Hover) no longer reached a HEADING in
//    the panel. Themes colour headings explicitly (Astra's `h1`), so a heading
//    only follows the panel when the item's stylesheet forces its descendants to
//    inherit. That rule was gated on `.spectra-text-color`, which the item's
//    controller used to paint for the accordion's colour; 1.0.17 lets the colour
//    reach the item by inheritance, so the class — and the inherit — went away.
//
// 2. In the editor, Astra's
//    `.has-text-color .block-editor-block-list__block:not(…) { color: inherit }`
//    (0,3,0), loaded after the block stylesheets, out-ranked the header's (0,2,0)
//    colour rule, so a header showed the accordion's Text colour instead of its
//    Header Text colour.
//
// Renders the BUILT stylesheets against the markup each surface emits — a theme
// heading rule, core's palette paint, the generator's per-block rule and, for
// the canvas, Astra's editor rule after the block CSS — and asserts the colour
// the browser lands on.
//
// Needs the build (`npm run build`) and Playwright's Chromium; skips with a
// notice where the browser is not installed.

import { readFileSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const here = dirname( fileURLToPath( import.meta.url ) );
const root = resolve( here, '..', '..' );
const NAME = 'accordion inherited-colour contract';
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

const built = [ 'accordion', 'accordion-child-item', 'accordion-child-header', 'accordion-child-header-content', 'accordion-child-header-icon', 'accordion-child-details', 'content' ]
	.map( ( block ) => {
		const file = resolve( root, 'build', 'blocks', block, 'style-index.css' );
		if ( ! existsSync( file ) ) {
			fail( `${ file } is missing — run \`npm run build\` first` );
		}
		return readFileSync( file, 'utf8' );
	} )
	.join( '\n' );

// The theme colours headings and body text apart, as Astra does; core paints a
// palette pick `!important`; the generator scopes a block's own colour as
// `{class}{class}{class}[data-spectra-id]` — a nested accordion's Text colour,
// for one, which the inherit rules must leave alone.
const theme = `
	body { margin: 0; padding: 120px 0 200px; font: 16px sans-serif; color: #4b5563; }
	h1, h2, h3, .entry-content :where(h1, h2, h3) { color: #112233; }
	.has-vivid-red-color { color: #cf2e2e !important; }
	.has-vivid-cyan-blue-color { color: #0693e3 !important; }
	.wp-block-spectra-accordion.wp-block-spectra-accordion.wp-block-spectra-accordion[data-spectra-id='gen'] { color: #654321; }
`;
// Astra's editor stylesheet, which the canvas loads AFTER the block stylesheets.
const astraEditor = `
	.has-text-color .block-editor-block-list__block:not(:is(.wp-block-heading, .wp-block-button, .wp-block-spectra-pro-form-link)) { color: inherit; }
`;

const panel = ( id ) => `
	<div class="wp-block-spectra-accordion-child-details">
		<h2 id="${ id }-h2" class="wp-block-spectra-content">Heading</h2>
		<p id="${ id }-p" class="wp-block-spectra-content">Text block</p>
		<p id="${ id }-own" class="wp-block-spectra-content has-text-color has-vivid-red-color">Own palette colour</p>
		<div id="${ id }-gen" data-spectra-id="gen" class="wp-block-spectra-accordion spectra-has-text-color">A nested accordion with its own Text colour</div>
	</div>`;
const header = ( id, extra = '' ) => `
	<button id="${ id }-header" type="button" class="wp-block-spectra-accordion-child-header ${ extra }">
		<span id="${ id }-label" class="wp-block-spectra-accordion-child-header-content">Header</span>
	</button>`;

const frontEnd = `<!doctype html><html><head><style>${ theme }</style><style>${ built }</style></head><body><div class="entry-content">
	<!-- A: the accordion's Text colour, as the generator paints it, with its author marker -->
	<div class="wp-block-spectra-accordion spectra-has-text-color" style="color:#00d084">
		<div id="a-item" class="wp-block-spectra-accordion-child-item">${ header( 'a' ) }${ panel( 'a' ) }</div>
	</div>
	<!-- B: the accordion's Text Hover only, an inherited carrier -->
	<div class="wp-block-spectra-accordion spectra-has-text-color-hover" style="--spectra-text-color-hover:#ff6900">
		<div id="b-item" class="wp-block-spectra-accordion-child-item">${ header( 'b' ) }${ panel( 'b' ) }</div>
	</div>
	<!-- C: the item's own Text colour, its inline variable paint -->
	<div class="wp-block-spectra-accordion">
		<div id="c-item" class="wp-block-spectra-accordion-child-item spectra-text-color" style="--spectra-text-color:#9b51e0">${ header( 'c' ) }${ panel( 'c' ) }</div>
	</div>
	<!-- D: the expanded item takes the accordion's Text Hover -->
	<div class="wp-block-spectra-accordion spectra-has-text-color spectra-has-text-color-hover" style="color:#00d084;--spectra-text-color-hover:#ff6900">
		<div id="d-item" class="wp-block-spectra-accordion-child-item is-active">${ header( 'd' ) }${ panel( 'd' ) }</div>
	</div>
</div></body></html>`;

// The canvas: core keeps `has-text-color` (and paints inline) on the wrapper,
// every block wears `block-editor-block-list__block`, the header is a div, and
// the accordion's render emits the Header Text carrier on its own element.
const ed = 'block-editor-block-list__block wp-block';
const edPanel = ( id ) => `
	<div class="wp-block-spectra-accordion-child-details ${ ed }">
		<h2 id="${ id }-h2" class="wp-block-spectra-content ${ ed }">Heading</h2>
	</div>`;
const edHeader = ( id, extra = '' ) => `
	<div id="${ id }-header" class="wp-block-spectra-accordion-child-header ${ ed } ${ extra }">
		<span id="${ id }-label" class="wp-block-spectra-accordion-child-header-content ${ ed }">Header</span>
	</div>`;
const editor = `<!doctype html><html><head><style>${ theme }</style><style>${ built }</style><style>${ astraEditor }</style></head><body>
	<!-- E: the accordion's Header Text, with its own Text colour keeping core's has-text-color -->
	<div class="wp-block-spectra-accordion ${ ed } has-text-color has-vivid-red-color spectra-has-text-color spectra-has-text-color-secondary" style="color:#cf2e2e;--spectra-header-text-color:#ffffff">
		<div class="wp-block-spectra-accordion-child-item ${ ed }">${ edHeader( 'e' ) }${ edPanel( 'e' ) }</div>
	</div>
	<!-- F: the item's own Header Text under the same accordion colour -->
	<div class="wp-block-spectra-accordion ${ ed } has-text-color has-vivid-red-color spectra-has-text-color" style="color:#cf2e2e">
		<div class="wp-block-spectra-accordion-child-item ${ ed } spectra-has-text-color-secondary" style="--spectra-header-text-color:#00d084">${ edHeader( 'f' ) }${ edPanel( 'f' ) }</div>
	</div>
	<!-- G: the header's own palette colour still wins over the accordion's Header Text -->
	<div class="wp-block-spectra-accordion ${ ed } has-text-color has-vivid-red-color spectra-has-text-color spectra-has-text-color-secondary" style="color:#cf2e2e;--spectra-header-text-color:#ffffff">
		<div class="wp-block-spectra-accordion-child-item ${ ed }">${ edHeader( 'g', 'has-text-color has-vivid-cyan-blue-color' ) }${ edPanel( 'g' ) }</div>
	</div>
	<!-- H: no Header Text anywhere — the header follows the accordion's Text colour -->
	<div class="wp-block-spectra-accordion ${ ed } has-text-color has-vivid-red-color spectra-has-text-color" style="color:#cf2e2e">
		<div class="wp-block-spectra-accordion-child-item ${ ed }">${ edHeader( 'h' ) }${ edPanel( 'h' ) }</div>
	</div>
</body></html>`;

const THEME_HEADING = 'rgb(17, 34, 51)';
const BODY = 'rgb(75, 85, 99)';
const GREEN = 'rgb(0, 208, 132)';
const ORANGE = 'rgb(255, 105, 0)';
const PURPLE = 'rgb(155, 81, 224)';
const RED = 'rgb(207, 46, 46)';
const GENERATED = 'rgb(101, 67, 33)';
const WHITE = 'rgb(255, 255, 255)';
const BLUE = 'rgb(6, 147, 227)';

const browser = await chromium.launch();
const page = await browser.newPage( { viewport: { width: 1280, height: 1400 } } );
const colour = ( id ) => page.$eval( `#${ id }`, ( el ) => el.ownerDocument.defaultView.getComputedStyle( el ).color );
const park = () => page.mouse.move( 5, 5 );

// ---- Front end.
await page.setContent( frontEnd );
await park();

check( 'A: the heading takes the accordion\'s Text colour', ( await colour( 'a-h2' ) ) === GREEN, `heading is ${ await colour( 'a-h2' ) } — the theme heading rule still wins` );
check( 'A: the paragraph takes the accordion\'s Text colour', ( await colour( 'a-p' ) ) === GREEN, `paragraph is ${ await colour( 'a-p' ) }` );
check( 'A: a child with its own palette colour keeps it', ( await colour( 'a-own' ) ) === RED, `own-coloured child is ${ await colour( 'a-own' ) }` );
check( 'A: a nested accordion keeps its own Text colour', ( await colour( 'a-gen' ) ) === GENERATED, `nested accordion is ${ await colour( 'a-gen' ) } — forced to inherit` );
check( 'A: the header follows the accordion\'s Text colour', ( await colour( 'a-header' ) ) === GREEN, `header is ${ await colour( 'a-header' ) }` );

check( 'B: with no resting colour the heading keeps the theme colour', ( await colour( 'b-h2' ) ) === THEME_HEADING, `heading at rest is ${ await colour( 'b-h2' ) }` );
check( 'B: with no resting colour the paragraph keeps the body colour', ( await colour( 'b-p' ) ) === BODY, `paragraph at rest is ${ await colour( 'b-p' ) }` );
await page.hover( '#b-item', { position: { x: 4, y: 4 } } );
check( 'B: the heading takes the accordion\'s Text Hover', ( await colour( 'b-h2' ) ) === ORANGE, `heading on hover is ${ await colour( 'b-h2' ) } — the theme heading rule still wins` );
check( 'B: a child with its own palette colour keeps it on hover', ( await colour( 'b-own' ) ) === RED, `own-coloured child on hover is ${ await colour( 'b-own' ) }` );
await park();

check( 'C: the heading takes the item\'s own Text colour', ( await colour( 'c-h2' ) ) === PURPLE, `heading is ${ await colour( 'c-h2' ) }` );
check( 'C: a nested accordion keeps its own Text colour inside an item colour', ( await colour( 'c-gen' ) ) === GENERATED, `nested accordion is ${ await colour( 'c-gen' ) } — forced to inherit the item's colour` );

check( 'D: the expanded item\'s heading takes the accordion\'s Text Hover', ( await colour( 'd-h2' ) ) === ORANGE, `heading in the open panel is ${ await colour( 'd-h2' ) }` );

// ---- Editor canvas, Astra's editor rule loaded last.
await page.setContent( editor );
await park();

check( 'E: the header shows the accordion\'s Header Text in the canvas', ( await colour( 'e-header' ) ) === WHITE, `header is ${ await colour( 'e-header' ) } — Astra's editor inherit rule out-ranks the header's colour` );
check( 'E: the header label follows the header', ( await colour( 'e-label' ) ) === WHITE, `label is ${ await colour( 'e-label' ) }` );
check( 'E: the heading in the panel keeps the accordion\'s Text colour', ( await colour( 'e-h2' ) ) === RED, `heading is ${ await colour( 'e-h2' ) }` );
check( 'F: the header shows the item\'s own Header Text in the canvas', ( await colour( 'f-header' ) ) === GREEN, `header is ${ await colour( 'f-header' ) }` );
check( 'G: the header\'s own palette colour still wins', ( await colour( 'g-header' ) ) === BLUE, `header is ${ await colour( 'g-header' ) }` );
check( 'H: with no Header Text the header follows the accordion\'s Text colour', ( await colour( 'h-header' ) ) === RED, `header is ${ await colour( 'h-header' ) }` );

await browser.close();

if ( failures.length ) {
	console.error( `FAIL  ${ NAME }\n\n  - ${ failures.join( '\n  - ' ) }\n` );
	process.exit( 1 );
}

console.log( `ok    ${ NAME }: panel headings follow the accordion's Text and Text Hover; headers keep their Header Text under Astra's editor rule` );
