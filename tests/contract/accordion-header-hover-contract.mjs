// Accordion header hover contract.
//
// Three colour chains meet on an accordion header: its own values, the item's
// Secondary values and the accordion's, resolved in the header's stylesheet
// through `--spectra-header-*` carriers. What stands in their way is not in
// any Spectra file: core paints a palette pick as `.has-<slug>-color { … !important }`
// and a custom pick INLINE, and either beats a plain rule of any specificity.
//
// Phase 2 of the responsive attributes removed the header's inline paint, and
// with it the classes three things were keyed on — the `!important` the item's
// stylesheet supplied for the hovered header, the exclusion that kept the
// item's inherit rule off the header, and the slug resolution the item's paint
// did for the accordion's palette pick. Every one of those is a cascade fact:
// a PHP assertion on the emitted string passes while the browser lands on the
// wrong colour. So this renders the BUILT stylesheets against the markup the
// front end emits, with core's rules in the way, and asserts the computed
// colour at rest and on hover for each way a value can reach the header.
//
// Needs the build (`npm run build`) and Playwright's Chromium
// (`npx playwright install chromium`). Where the browser is not installed —
// CI's runner image is ahead of what Playwright can install on — the contract
// skips with a notice rather than failing, so it guards every machine that can
// run it and costs the others nothing.

import { readFileSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const here = dirname( fileURLToPath( import.meta.url ) );
const root = resolve( here, '..', '..' );
const NAME = 'accordion header hover contract';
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

const built = [ 'accordion', 'accordion-child-item', 'accordion-child-header', 'accordion-child-header-content', 'accordion-child-header-icon' ]
	.map( ( block ) => {
		const file = resolve( root, 'build', 'blocks', block, 'style-index.css' );
		if ( ! existsSync( file ) ) {
			fail( `${ file } is missing — run \`npm run build\` first` );
		}
		return readFileSync( file, 'utf8' );
	} )
	.join( '\n' );

// What the theme and core put on the page: the preset properties, the palette
// classes core adds for a palette pick, and the body colour a header inherits
// when nothing sets one. Values are core's defaults.
const coreCss = `
:root {
	--wp--preset--color--luminous-vivid-orange: #ff6900;
	--wp--preset--color--vivid-cyan-blue: #0693e3;
	--wp--preset--color--vivid-green-cyan: #00d084;
	--wp--preset--color--black: #000000;
	--wp--preset--gradient--blush-light-purple: linear-gradient(135deg, rgb(255,206,236) 0%, rgb(152,150,240) 100%);
}
body { margin: 0; padding: 120px 0 200px; color: #4b5563; font: 16px sans-serif; }
.has-luminous-vivid-orange-color { color: var(--wp--preset--color--luminous-vivid-orange) !important; }
.has-vivid-cyan-blue-color { color: var(--wp--preset--color--vivid-cyan-blue) !important; }
.has-black-background-color { background-color: var(--wp--preset--color--black) !important; }
.has-vivid-green-cyan-background-color { background-color: var(--wp--preset--color--vivid-green-cyan) !important; }
.has-blush-light-purple-gradient-background { background: var(--wp--preset--gradient--blush-light-purple) !important; }
`;

// What the responsive generator emits for the fixture below: each level's
// value on its OWN element as a carrier, and the accordion's palette pick as
// the preset property (not the bare slug). Selectors as the generator writes
// them.
const acc = ( id ) => `.wp-block-spectra-accordion.wp-block-spectra-accordion.wp-block-spectra-accordion[data-spectra-id='${ id }']`;
const item = ( id ) => `.wp-block-spectra-accordion-child-item.wp-block-spectra-accordion-child-item.wp-block-spectra-accordion-child-item[data-spectra-id='${ id }']`;
const header = ( id ) => `.wp-block-spectra-accordion-child-header.wp-block-spectra-accordion-child-header.wp-block-spectra-accordion-child-header[data-spectra-id='${ id }']`;
const generatedCss = `
${ acc( 'acc1' ) }{color:var(--wp--preset--color--luminous-vivid-orange);}
${ acc( 'acc1' ) }{--spectra-background-color-hover:#f78da7;}
${ acc( 'acc1' ) }{--spectra-header-text-color-hover:#9b51e0;}
${ acc( 'acc1' ) }{--spectra-header-background-color:#cf2e2e;}
${ item( 'item2' ) }{--spectra-text-color-hover:#fcb900;}
${ item( 'item2' ) }{--spectra-background-color-hover:#cf2e2e;}
${ item( 'item2' ) }{--spectra-header-text-color:#123456;}
${ item( 'item2' ) }{--spectra-header-text-color-hover:#ffffff;}
${ item( 'item2' ) }{--spectra-header-background-color:#fcb900;}
${ header( 'h3' ) }{--spectra-header-text-color-hover:#00d084;}
${ header( 'h3' ) }{--spectra-header-background-color-hover:#cf2e2e;}
${ header( 'h3b' ) }{--spectra-header-text-color-hover:#00d084;}
${ header( 'h3b' ) }{--spectra-header-background-color-hover:#cf2e2e;}
${ header( 'h4' ) }{--spectra-header-text-color-hover:#00d084;}
${ header( 'h4' ) }{--spectra-header-background-gradient-hover:linear-gradient(135deg,rgb(2,3,129) 0%,rgb(40,116,252) 100%);}
`;

// The markup the front end emits, including the `spectra-has-*` author markers
// the responsive-controls extension adds to whichever block set a value.
const headerMarkup = ( id, classes = '', style = '' ) => `
	<button data-spectra-id="${ id }" class="wp-block-spectra-accordion-child-header ${ classes }"${ style ? ` style="${ style }"` : '' } type="button">
		<span data-spectra-id="${ id }-icon" class="wp-block-spectra-accordion-child-header-icon"></span>
		<span data-spectra-id="${ id }-content" class="wp-block-spectra-accordion-child-header-content">Header</span>
	</button>`;
const itemMarkup = ( id, headerHtml, classes = '', style = '' ) => `
	<div data-spectra-id="${ id }" class="wp-block-spectra-accordion-child-item ${ classes }"${ style ? ` style="${ style }"` : '' }>
		${ headerHtml }
	</div>`;
const accordionMarkup = ( id, inner, classes = '' ) => `
	<div data-spectra-id="${ id }" class="wp-block-spectra-accordion ${ classes }">${ inner }</div>`;

const fixture = `<!doctype html><html><head><style>${ coreCss }</style><style>${ built }</style><style>${ generatedCss }</style></head><body>
${ accordionMarkup( 'acc1', itemMarkup( 'item1', headerMarkup( 'h1' ) ), 'spectra-has-text-color spectra-has-background-color-hover spectra-has-text-color-hover-secondary spectra-has-background-color-secondary' ) }
${ accordionMarkup( 'acc2', itemMarkup( 'item2', headerMarkup( 'h2' ), 'spectra-text-color spectra-background-color has-text-color has-background has-vivid-green-cyan-background-color spectra-has-text-color-hover spectra-has-background-color-hover spectra-has-text-color-secondary spectra-has-text-color-hover-secondary spectra-has-background-color-secondary', '--spectra-text-color:#00d084;--spectra-background-color:var(--wp--preset--color--vivid-green-cyan)' ) ) }
${ accordionMarkup( 'acc3', itemMarkup( 'item3', headerMarkup( 'h3', 'has-text-color has-vivid-cyan-blue-color has-background has-black-background-color spectra-has-text-color-hover spectra-has-background-color-hover' ) + '<div data-spectra-id="d3" class="wp-block-spectra-accordion-child-details" style="padding:24px"><a href="#" data-spectra-id="d3-link">a link in the panel</a></div>' ) ) }
${ accordionMarkup( 'acc3b', itemMarkup( 'item3b', headerMarkup( 'h3b', 'has-text-color has-background spectra-has-text-color-hover spectra-has-background-color-hover', 'color:#07e454;background-color:#281b1b' ) ) ) }
${ accordionMarkup( 'acc4', itemMarkup( 'item4', headerMarkup( 'h4', 'has-text-color has-vivid-cyan-blue-color has-background has-blush-light-purple-gradient-background spectra-has-text-color-hover spectra-has-background-gradient-hover' ) ) ) }
${ accordionMarkup( 'acc5', itemMarkup( 'item5', headerMarkup( 'h5', 'has-text-color has-vivid-cyan-blue-color has-background has-black-background-color' ) ) ) }
</body></html>`;

const browser = await chromium.launch();
const page = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
await page.setContent( fixture );

// Park the pointer in the body padding, outside every item: an item's `:hover`
// now recolours its header, so the pointer must rest on no item between reads.
const park = () => page.mouse.move( 5, 5 );
const computed = ( selector ) => page.$eval( selector, ( el ) => {
	const cs = el.ownerDocument.defaultView.getComputedStyle( el );
	return { color: cs.color, background: cs.backgroundColor, image: cs.backgroundImage };
} );
const hovered = async ( selector ) => {
	await park();
	await page.hover( selector );
	return computed( selector );
};
const rested = async ( selector ) => {
	await park();
	return computed( selector );
};

// 1. Values authored on the ACCORDION reach the header through the carriers,
//    and its palette pick paints the root as the preset property, not a slug.
{
	const rootColour = ( await rested( '[data-spectra-id="acc1"]' ) ).color;
	check( 'accordion: palette pick paints the root', rootColour === 'rgb(255, 105, 0)', `root is ${ rootColour }, expected the preset orange — the slug was emitted bare` );
	const rest = await rested( '[data-spectra-id="h1"]' );
	check( 'accordion level: header rest colour inherits the accordion', rest.color === 'rgb(255, 105, 0)', `rest colour is ${ rest.color }` );
	check( 'accordion level: header rest background is the Secondary', rest.background === 'rgb(207, 46, 46)', `rest background is ${ rest.background }` );
	const hover = await hovered( '[data-spectra-id="h1"]' );
	check( 'accordion level: header hover text is the Secondary hover', hover.color === 'rgb(155, 81, 224)', `hover colour is ${ hover.color }` );
	check( 'accordion level: header hover background falls back to the plain hover', hover.background === 'rgb(247, 141, 167)', `hover background is ${ hover.background }` );
}

// 2. Values authored on the ITEM, on an item that has a text colour of its
//    own: the item's inherit rule must leave the header to its chain. The
//    rest Secondary differs from the item's colour on purpose — at rest no
//    `!important` is in play, so this is the one place the inherit rule shows.
{
	const rest = await rested( '[data-spectra-id="h2"]' );
	check( 'item level: header rest colour is the Secondary, not the item colour', rest.color === 'rgb(18, 52, 86)', `rest colour is ${ rest.color } — the item's inherit rule is overriding the header's chain` );
	const restContent = await page.$eval( '[data-spectra-id="h2-content"]', ( el ) => el.ownerDocument.defaultView.getComputedStyle( el ).color );
	check( 'item level: the header content inherits the Secondary at rest', restContent === 'rgb(18, 52, 86)', `content colour at rest is ${ restContent }` );
	check( 'item level: header rest background is the Secondary', rest.background === 'rgb(252, 185, 0)', `rest background is ${ rest.background }` );
	const hover = await hovered( '[data-spectra-id="h2"]' );
	check( 'item level: header hover text is the Secondary hover, not the item hover', hover.color === 'rgb(255, 255, 255)', `hover colour is ${ hover.color } — the item's inherit rule is overriding the header's chain` );
	check( 'item level: header hover background falls back to the item hover', hover.background === 'rgb(207, 46, 46)', `hover background is ${ hover.background }` );
	const content = await page.$eval( '[data-spectra-id="h2-content"]', ( el ) => el.ownerDocument.defaultView.getComputedStyle( el ).color );
	check( 'item level: the header content inherits the header, not the item', content === 'rgb(255, 255, 255)', `content colour is ${ content }` );
	const itemHover = await page.$eval( '[data-spectra-id="item2"]', ( el ) => el.ownerDocument.defaultView.getComputedStyle( el ).color );
	check( 'item level: the item itself still takes its own hover colour', itemHover === 'rgb(252, 185, 0)', `item colour on hover is ${ itemHover }` );
}

// 3. Values authored on the HEADER, over a core palette rest colour: core's
//    `!important` class has to lose to the authored hover.
{
	const rest = await rested( '[data-spectra-id="h3"]' );
	check( 'header over palette: rest colours are the palette picks', rest.color === 'rgb(6, 147, 227)' && rest.background === 'rgb(0, 0, 0)', `rest is ${ rest.color } on ${ rest.background }` );
	const hover = await hovered( '[data-spectra-id="h3"]' );
	check( 'header over palette: hover text beats the palette class', hover.color === 'rgb(0, 208, 132)', `hover colour is ${ hover.color } — core's \`!important\` palette class is winning` );
	check( 'header over palette: hover background beats the palette class', hover.background === 'rgb(207, 46, 46)', `hover background is ${ hover.background }` );
	// The item's states recolour the header too: pointer in the panel, or
	// keyboard focus on something inside it.
	await park();
	await page.hover( '[data-spectra-id="d3"]' );
	const viaPanel = await computed( '[data-spectra-id="h3"]' );
	check( 'header over palette: hovering the item panel recolours the header', viaPanel.color === 'rgb(0, 208, 132)' && viaPanel.background === 'rgb(207, 46, 46)', `header is ${ viaPanel.color } on ${ viaPanel.background } while the panel is hovered` );
	await park();
	await page.focus( '[data-spectra-id="d3-link"]' );
	const viaFocus = await computed( '[data-spectra-id="h3"]' );
	check( 'header over palette: focus inside the item recolours the header', viaFocus.color === 'rgb(0, 208, 132)', `header is ${ viaFocus.color } while a link in the panel has focus` );
	await page.$eval( '[data-spectra-id="d3-link"]', ( el ) => el.blur() );
}

// 3b. The same over a CUSTOM rest colour, which core paints inline.
{
	const rest = await rested( '[data-spectra-id="h3b"]' );
	check( 'header over inline: rest colours are the custom picks', rest.color === 'rgb(7, 228, 84)' && rest.background === 'rgb(40, 27, 27)', `rest is ${ rest.color } on ${ rest.background }` );
	const hover = await hovered( '[data-spectra-id="h3b"]' );
	check( 'header over inline: hover text beats the inline paint', hover.color === 'rgb(0, 208, 132)', `hover colour is ${ hover.color }` );
	check( 'header over inline: hover background beats the inline paint', hover.background === 'rgb(207, 46, 46)', `hover background is ${ hover.background }` );
}

// 4. A gradient hover over a core gradient class, which uses the `background`
//    shorthand with `!important`.
{
	const rest = await rested( '[data-spectra-id="h4"]' );
	check( 'header over gradient: rest image is the palette gradient', rest.image.includes( 'rgb(255, 206, 236)' ), `rest image is ${ rest.image }` );
	const hover = await hovered( '[data-spectra-id="h4"]' );
	check( 'header over gradient: hover text beats the palette class', hover.color === 'rgb(0, 208, 132)', `hover colour is ${ hover.color }` );
	check( 'header over gradient: hover image beats the gradient class', hover.image.includes( 'rgb(2, 3, 129)' ), `hover image is ${ hover.image }` );
}

// 5. No hover value anywhere: the palette rest colour must SURVIVE hovering.
//    This is what the gate is for — ungated, the `!important` would resolve to
//    `unset` and wipe it.
{
	const rest = await rested( '[data-spectra-id="h5"]' );
	const hover = await hovered( '[data-spectra-id="h5"]' );
	check( 'no hover value: the palette colour survives hovering', hover.color === rest.color && hover.background === rest.background, `rest ${ rest.color } on ${ rest.background }, hover ${ hover.color } on ${ hover.background } — the gated rule is applying with nothing to apply` );
	check( 'no hover value: the rest colour is the palette pick', rest.color === 'rgb(6, 147, 227)' && rest.background === 'rgb(0, 0, 0)', `rest is ${ rest.color } on ${ rest.background }` );
}

await browser.close();

if ( failures.length ) {
	console.error( `FAIL  ${ NAME }\n\n  - ${ failures.join( '\n  - ' ) }\n` );
	process.exit( 1 );
}

console.log( `ok    ${ NAME }: six ways a colour reaches the header, at rest, on hover and from the item's states` );
