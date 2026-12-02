// Tab button own-colour contract.
//
// A tab button paints its resolved colours on carriers — `--spectra-text-color`
// and friends — and its stylesheet reads them for the current tab and the
// hovered tab with `!important`, which out-ranks the inline paint core gives a
// custom pick. So whatever the carrier holds is what those two states show.
// The controller now resolves the carrier nearest first (the button's own
// custom pick before the tabs block's); this renders the BUILT stylesheet
// against the markup the controller emits and asserts the computed colour the
// browser lands on, in both states, for a button with its own custom colour
// inside a tabs block that has one too.
//
// Needs the build (`npm run build`) and Playwright's Chromium; skips with a
// notice where the browser is not installed.

import { readFileSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const here = dirname( fileURLToPath( import.meta.url ) );
const root = resolve( here, '..', '..' );
const NAME = 'tab button own-colour contract';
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

const built = [ 'tabs', 'tabs-child-tab-wrapper', 'tabs-child-tab-button' ]
	.map( ( block ) => {
		const file = resolve( root, 'build', 'blocks', block, 'style-index.css' );
		if ( ! existsSync( file ) ) {
			fail( `${ file } is missing — run \`npm run build\` first` );
		}
		return readFileSync( file, 'utf8' );
	} )
	.join( '\n' );

// What core paints for the picks: the tabs block's custom red inline, each
// button's custom pick inline. What the controller paints: the carrier, which
// now holds the button's OWN custom pick, plus the classes the stylesheet gates on.
const button = ( id, colour, active ) => `
	<button data-spectra-id="${ id }" class="wp-block-spectra-tabs-child-tab-button spectra-button spectra-text-color has-text-color${ active ? ' spectra-block-is-active' : '' }" style="--spectra-text-color: ${ colour };color:${ colour }" type="button">Tab ${ id }</button>`;
const fixture = `<!doctype html><html><head><style>body { margin: 0; padding: 120px 0 200px; font: 16px sans-serif; color: #4b5563; }</style><style>${ built }</style></head><body>
	<div data-spectra-id="tabs" class="wp-block-spectra-tabs has-text-color" style="color:#ff0000">
		<div data-spectra-id="wrap" class="wp-block-spectra-tabs-child-tab-wrapper">
			${ button( 'b1', '#00ff37', true ) }
			${ button( 'b2', '#ff69b4', false ) }
			${ button( 'b3', '#ff0000', false ) }
		</div>
	</div>
</body></html>`;

const browser = await chromium.launch();
const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
await page.setContent( fixture );
const park = () => page.mouse.move( 5, 5 );
const colour = ( selector ) => page.$eval( selector, ( el ) => el.ownerDocument.defaultView.getComputedStyle( el ).color );

await park();
check( 'current tab shows its own custom colour', ( await colour( '[data-spectra-id="b1"]' ) ) === 'rgb(0, 255, 55)', `current tab is ${ await colour( '[data-spectra-id="b1"]' ) } — the active rule is painting the parent's colour` );
check( 'a resting tab shows its own custom colour', ( await colour( '[data-spectra-id="b2"]' ) ) === 'rgb(255, 105, 180)', `resting tab is ${ await colour( '[data-spectra-id="b2"]' ) }` );
await page.hover( '[data-spectra-id="b2"]' );
check( 'a hovered tab shows its own custom colour', ( await colour( '[data-spectra-id="b2"]' ) ) === 'rgb(255, 105, 180)', `hovered tab is ${ await colour( '[data-spectra-id="b2"]' ) } — the hover rule is painting the parent's colour` );
await park();
check( 'a tab with no colour of its own takes the parent colour', ( await colour( '[data-spectra-id="b3"]' ) ) === 'rgb(255, 0, 0)', `tab with the parent colour is ${ await colour( '[data-spectra-id="b3"]' ) }` );

await browser.close();

if ( failures.length ) {
	console.error( `FAIL  ${ NAME }\n\n  - ${ failures.join( '\n  - ' ) }\n` );
	process.exit( 1 );
}

console.log( `ok    ${ NAME }: own custom colour holds on the current tab, at rest and on hover` );
