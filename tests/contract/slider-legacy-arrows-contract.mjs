// Contract test for the Slider's arrow and dot settings, and its screen reader
// label (#1242). Run: `npm run test:contract` (plain node, no deps).
//
//   1. `foldLegacyArrows()`: a stored `displayArrows: false` becomes
//      `navigation: false` as the editor parses the block, and nothing else
//      changes.
//   2. Cross-file coupling: the editor runs the fold on `blocks.getBlockAttributes`,
//      the render file folds the same way, the retired attributes are gone from
//      block.json and the editor preview, and the ability writes the attributes
//      the panel reads.
//   3. The front-end script builds the carousel's label from the slide count:
//      Swiper never fills `{{slidesLength}}` in `containerMessage`.

import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import { foldLegacyArrows } from '../../src/blocks/slider/legacy-arrows.mjs';

const here = dirname( fileURLToPath( import.meta.url ) );
const plugin = resolve( here, '..', '..' );
const read = ( p ) => readFileSync( resolve( plugin, p ), 'utf8' );

let failures = 0;
const fail = ( msg ) => {
	failures++;
	console.error( `FAIL  ${ msg }` );
};
const ok = ( msg ) => console.log( `ok    ${ msg }` );
const assert = ( cond, msg ) => ( cond ? ok( msg ) : fail( msg ) );

// ---------------------------------------------------------------------------
// 1. The fold.
// ---------------------------------------------------------------------------
const defaults = { navigation: true, pagination: true };

assert(
	false === foldLegacyArrows( { ...defaults }, { displayArrows: false } ).navigation,
	'a stored displayArrows: false turns navigation off'
);
assert(
	true === foldLegacyArrows( { ...defaults }, { displayArrows: false } ).pagination,
	'the fold leaves the dots alone'
);

const untouched = { ...defaults };
assert( untouched === foldLegacyArrows( untouched, { displayArrows: true } ), 'displayArrows: true changes nothing' );
assert( untouched === foldLegacyArrows( untouched, {} ), 'a block without displayArrows changes nothing' );
assert( untouched === foldLegacyArrows( untouched, undefined ), 'no stored attributes changes nothing' );
assert( untouched === foldLegacyArrows( untouched, { displayArrows: 'false' } ), 'only a boolean false counts, as the old schema did' );

const alreadyOff = { ...defaults, navigation: false };
assert( alreadyOff === foldLegacyArrows( alreadyOff, { displayArrows: false } ), 'arrows already off: returned as is' );

const input = { ...defaults };
foldLegacyArrows( input, { displayArrows: false } );
assert( true === input.navigation, 'the parsed attributes are not mutated' );

// ---------------------------------------------------------------------------
// 2. Cross-file coupling.
// ---------------------------------------------------------------------------
const index = read( 'src/blocks/slider/index.js' );
assert(
	/addFilter\(\s*'blocks\.getBlockAttributes'/.test( index ) && index.includes( 'foldLegacyArrows( attributes, rawAttributes )' ),
	'the editor folds on blocks.getBlockAttributes, with the stored attributes'
);

const blockJson = JSON.parse( read( 'src/blocks/slider/block.json' ) );
assert( ! ( 'displayArrows' in blockJson.attributes ), 'block.json no longer registers displayArrows' );
assert( ! ( 'displayDots' in blockJson.attributes ), 'block.json no longer registers displayDots' );
assert( 'navigation' in blockJson.attributes && 'pagination' in blockJson.attributes, 'block.json keeps navigation and pagination' );

assert( ! read( 'src/blocks/slider/render.js' ).includes( 'displayArrows' ), 'the editor preview reads navigation only' );

const controller = read( 'src/blocks/slider/controller.php' );
assert(
	/\$navigation\s*=\s*\(\s*\$attributes\['navigation'\]\s*\?\?\s*true\s*\)\s*&&\s*false\s*!==\s*\(\s*\$attributes\['displayArrows'\]\s*\?\?\s*true\s*\)/.test( controller ),
	'the render file folds a stored displayArrows: false into $navigation'
);
assert( ! read( 'src/blocks/slider/view.php' ).includes( 'display_arrows' ), 'view.php prints the arrows from $navigation alone' );

const ability = read( 'includes/Abilities/class-create-slider.php' );
assert(
	ability.includes( "$slider_attrs['navigation']" ) && ability.includes( "$slider_attrs['pagination']" ) && ! /\$slider_attrs\['(displayArrows|displayDots)'\]/.test( ability ),
	'the create-slider ability writes navigation and pagination'
);

// ---------------------------------------------------------------------------
// 3. The carousel's label.
// ---------------------------------------------------------------------------
const view = read( 'src/blocks/slider/view.js' );
const a11y = view.match( /a11y:\s*\{([\s\S]*?)\n\t\t\},/ )?.[ 1 ] || '';

assert( '' !== a11y, 'view.js has its a11y block' );
assert(
	/containerMessage:\s*sprintf\(\s*_n\(\s*'Slider with %d slide',\s*'Slider with %d slides',\s*slideCount,\s*'spectra-blocks'\s*\),\s*slideCount\s*\)/.test( a11y ),
	'the carousel label is built from the slide count with _n()'
);
assert( ! /containerMessage:[^\n]*\{\{slidesLength\}\}/.test( a11y ), 'containerMessage carries no placeholder Swiper would leave unfilled' );
assert( /const slideCount\s*=/.test( view ), 'view.js counts the slides before Swiper starts' );

const messages = [ ...a11y.matchAll( /^\t\t\t(\w+Message):\s*(.+),$/gm ) ];
assert( 9 === messages.length, `all 9 Swiper messages are set (found ${ messages.length })` );
messages.forEach( ( [ , key, value ] ) => {
	assert( /^(__|_x|sprintf)\(/.test( value ) && value.includes( "'spectra-blocks'" ), `${ key } is translatable` );
} );

// The slide labels set after Swiper starts reuse Swiper's translated messages, so
// they never put English back on the slides.
const setup = view.match( /function setupAccessibilityFeatures\([\s\S]*?\n\}\n/ )?.[ 0 ] || '';
assert( '' !== setup, 'view.js has setupAccessibilityFeatures()' );
assert(
	/a11y\.slideLabelMessage/.test( setup ) && /a11y\.itemRoleDescriptionMessage/.test( setup ),
	'slide labels reuse the translated slideLabelMessage and itemRoleDescriptionMessage'
);
assert(
	! /`Slide \$\{/.test( setup ) && ! /'aria-roledescription',\s*'slide'/.test( setup ),
	'slide labels carry no hardcoded English'
);

if ( failures ) {
	console.error( `\n${ failures } failure(s).` );
	process.exit( 1 );
}
console.log( '\nAll Slider arrow, dot and label contracts hold.' );
