/**
 * Regression: List Item in a ZIP-AI-converted list (LCI-3 / LCI-4 + review).
 *
 * A converted list carries the `spectra-no-list-icon` class. A List Item the user
 * JUST INSERTS into one must get the same shape its converted siblings wear: a
 * container with the spacing markers (`spectra-no-padding spectra-no-width
 * spectra-no-block-gap spectra-no-position`) and a `spectra/content` <span> to
 * type into. On WP 7.2+ the InnerBlocks template is resolved from block-type
 * settings (static, normal branch only), so `render.js` reconciles the converted
 * branch after insert; below 7.2 the dynamic `template` prop does it.
 *
 * The reconcile is gated on `wasBlockJustInserted`, so it must NOT touch loaded
 * content, an item whose list only just got the class, or a hand-emptied item,
 * and it must ADD the markers to any existing container class, never replace it.
 */
const { test, expect } = require( '@playwright/test' );

const WP_URL = process.env.WP_BASE_URL || 'http://spectra-local-site.local:10019';
const MARKER = 'spectra-no-padding';

async function openEditor( page ) {
	await page.goto( `${ WP_URL }/wp-login.php` );
	await page.fill( '#user_login', 'root' );
	await page.fill( '#user_pass', 'root' );
	await page.click( '#wp-submit' );
	await page.waitForURL( '**/wp-admin/**' );
	await page.goto( `${ WP_URL }/wp-admin/post-new.php?post_type=page` );
	const close = page.locator( '.components-modal__header button[aria-label="Close"]' ).first();
	if ( await close.isVisible( { timeout: 3000 } ).catch( () => false ) ) {
		await close.click();
	}
	await page.waitForFunction( () => window.wp?.blocks?.getBlockType( 'spectra/list' ), { timeout: 30000 } );
	await page.waitForTimeout( 2500 );
}

// The container of the LAST list item currently in the tree.
const lastItemContainerExpr = () => {
	const s = window.wp.data.select( 'core/block-editor' );
	const items = s.getBlocks()[ 0 ].innerBlocks.filter( ( b ) => b.name === 'spectra/list-child-item' );
	const last = items[ items.length - 1 ];
	return ( last?.innerBlocks || [] ).find( ( b ) => b.name === 'spectra/container' );
};

// A fully-formed converted item, as the ZipWP block-converter emits it.
function convertedItemFactory() {
	const { createBlock } = window.wp.blocks;
	const M = 'spectra-no-padding spectra-no-width spectra-no-block-gap spectra-no-position';
	return ( text ) => createBlock( 'spectra/list-child-item', {}, [
		createBlock( 'spectra/list-child-icon', { itemIndex: 1, level: 0, isNested: false } ),
		createBlock( 'spectra/container', { variationSelected: true, htmlTag: 'div', layout: { type: 'default' }, className: M }, [
			createBlock( 'spectra/content', { tagName: 'span', text } ),
		] ),
	] );
}

test( 'LCI-3: a freshly inserted item in a converted list gets markers + content', async ( { page } ) => {
	test.setTimeout( 120000 );
	await openEditor( page );
	const r = await page.evaluate( async ( inspectSrc ) => {
		const wait = ( ms ) => new Promise( ( x ) => setTimeout( x, ms ) );
		const { createBlock } = window.wp.blocks;
		const d = window.wp.data.dispatch( 'core/block-editor' );
		const s = window.wp.data.select( 'core/block-editor' );
		// eslint-disable-next-line no-eval -- reconstructs a self-authored helper fn inside page.evaluate (browser sandbox, not user input)
		const lastItemContainer = eval( inspectSrc );
		d.resetBlocks( [ createBlock( 'spectra/list', { className: 'spectra-no-list-icon' } ) ] );
		await wait( 1500 );
		d.insertBlocks( [ createBlock( 'spectra/list-child-item', {} ) ], undefined, s.getBlocks()[ 0 ].clientId );
		await wait( 2200 );
		const cont = lastItemContainer();
		return { cls: cont?.attributes?.className || '', children: ( cont?.innerBlocks || [] ).map( ( b ) => b.name ) };
	}, `(${ lastItemContainerExpr.toString() })` );
	expect( r.cls ).toContain( MARKER );
	expect( r.children ).toContain( 'spectra/content' );
} );

test( 'adding a second item to an existing converted list reconciles only the new one', async ( { page } ) => {
	test.setTimeout( 120000 );
	await openEditor( page );
	const r = await page.evaluate( async ( args ) => {
		const wait = ( ms ) => new Promise( ( x ) => setTimeout( x, ms ) );
		const { createBlock } = window.wp.blocks;
		const d = window.wp.data.dispatch( 'core/block-editor' );
		const s = window.wp.data.select( 'core/block-editor' );
		// eslint-disable-next-line no-eval -- reconstructs a self-authored helper fn inside page.evaluate (browser sandbox, not user input)
		const lastItemContainer = eval( args.inspectSrc );
		// eslint-disable-next-line no-eval -- reconstructs a self-authored helper fn inside page.evaluate (browser sandbox, not user input)
		const makeConverted = eval( args.factorySrc )();
		d.resetBlocks( [ createBlock( 'spectra/list', { className: 'spectra-no-list-icon' }, [ makeConverted( 'One' ) ] ) ] );
		await wait( 1800 );
		d.insertBlocks( [ createBlock( 'spectra/list-child-item', {} ) ], s.getBlocks()[ 0 ].innerBlocks.length, s.getBlocks()[ 0 ].clientId );
		await wait( 2200 );
		const cont = lastItemContainer();
		return { count: s.getBlocks()[ 0 ].innerBlocks.length, cls: cont?.attributes?.className || '', children: ( cont?.innerBlocks || [] ).map( ( b ) => b.name ) };
	}, { inspectSrc: `(${ lastItemContainerExpr.toString() })`, factorySrc: `(${ convertedItemFactory.toString() })` } );
	expect( r.count ).toBe( 2 );
	expect( r.cls ).toContain( MARKER );
	expect( r.children ).toContain( 'spectra/content' );
} );

test( 'a freshly inserted item in a normal list keeps the plain container', async ( { page } ) => {
	test.setTimeout( 120000 );
	await openEditor( page );
	const r = await page.evaluate( async ( inspectSrc ) => {
		const wait = ( ms ) => new Promise( ( x ) => setTimeout( x, ms ) );
		const { createBlock } = window.wp.blocks;
		const d = window.wp.data.dispatch( 'core/block-editor' );
		const s = window.wp.data.select( 'core/block-editor' );
		// eslint-disable-next-line no-eval -- reconstructs a self-authored helper fn inside page.evaluate (browser sandbox, not user input)
		const lastItemContainer = eval( inspectSrc );
		d.resetBlocks( [ createBlock( 'spectra/list', {} ) ] );
		await wait( 1500 );
		d.insertBlocks( [ createBlock( 'spectra/list-child-item', {} ) ], undefined, s.getBlocks()[ 0 ].clientId );
		await wait( 2000 );
		return { cls: lastItemContainer()?.attributes?.className || '' };
	}, `(${ lastItemContainerExpr.toString() })` );
	expect( r.cls ).not.toContain( MARKER );
} );

test( 'review guard: toggling the class on an existing list does not convert its items (and keeps custom classes)', async ( { page } ) => {
	test.setTimeout( 120000 );
	await openEditor( page );
	const r = await page.evaluate( async ( inspectSrc ) => {
		const wait = ( ms ) => new Promise( ( x ) => setTimeout( x, ms ) );
		const { createBlock } = window.wp.blocks;
		const d = window.wp.data.dispatch( 'core/block-editor' );
		const s = window.wp.data.select( 'core/block-editor' );
		// eslint-disable-next-line no-eval -- reconstructs a self-authored helper fn inside page.evaluate (browser sandbox, not user input)
		const lastItemContainer = eval( inspectSrc );
		// A pre-existing (loaded) empty item carrying the owner's own class.
		d.resetBlocks( [ createBlock( 'spectra/list', {}, [ createBlock( 'spectra/list-child-item', {}, [
			createBlock( 'spectra/list-child-icon', {} ),
			createBlock( 'spectra/container', { variationSelected: true, className: 'my-custom-class' } ),
		] ) ] ) ] );
		await wait( 1800 );
		// Owner adds the ZIP-AI class to the list — no item was inserted.
		d.updateBlockAttributes( s.getBlocks()[ 0 ].clientId, { className: 'spectra-no-list-icon' } );
		await wait( 2000 );
		return { cls: lastItemContainer()?.attributes?.className || '' };
	}, `(${ lastItemContainerExpr.toString() })` );
	expect( r.cls ).toContain( 'my-custom-class' ); // owner class preserved
	expect( r.cls ).not.toContain( MARKER ); // not wrongly converted
} );

test( 'a Code editor round-trip does not re-convert an item the owner emptied', async ( { page } ) => {
	test.setTimeout( 120000 );
	await openEditor( page );
	const r = await page.evaluate( async ( inspectSrc ) => {
		const wait = ( ms ) => new Promise( ( x ) => setTimeout( x, ms ) );
		const { createBlock } = window.wp.blocks;
		const d = window.wp.data.dispatch( 'core/block-editor' );
		const s = window.wp.data.select( 'core/block-editor' );
		// eslint-disable-next-line no-eval -- reconstructs a self-authored helper fn inside page.evaluate (browser sandbox, not user input)
		const lastItemContainer = eval( inspectSrc );
		// Insert into a converted list -> reconciled to markers + content.
		d.resetBlocks( [ createBlock( 'spectra/list', { className: 'spectra-no-list-icon' } ) ] );
		await wait( 1500 );
		d.insertBlocks( [ createBlock( 'spectra/list-child-item', {} ) ], undefined, s.getBlocks()[ 0 ].clientId );
		await wait( 2200 );
		const cont = lastItemContainer();
		const reconciled = ( cont?.attributes?.className || '' ).includes( 'spectra-no-padding' );
		// Owner empties it: removes markers and deletes the Text block.
		d.updateBlockAttributes( cont.clientId, { className: '' } );
		d.replaceInnerBlocks( cont.clientId, [], false );
		await wait( 1500 );
		// Code editor round-trip remounts the item component (losing per-instance state),
		// but `wasBlockJustInserted` still reports the same clientId as just-inserted.
		window.wp.data.dispatch( 'core/editor' ).switchEditorMode( 'text' );
		await wait( 1200 );
		window.wp.data.dispatch( 'core/editor' ).switchEditorMode( 'visual' );
		await wait( 2800 );
		const after = lastItemContainer();
		return {
			reconciled,
			markersBack: ( after?.attributes?.className || '' ).includes( 'spectra-no-padding' ),
			contentBack: ( after?.innerBlocks || [] ).some( ( b ) => b.name === 'spectra/content' ),
		};
	}, `(${ lastItemContainerExpr.toString() })` );
	expect( r.reconciled ).toBe( true ); // the initial insert reconciled
	expect( r.markersBack ).toBe( false ); // not re-converted after the round-trip
	expect( r.contentBack ).toBe( false );
} );
