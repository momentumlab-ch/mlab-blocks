// Galerie-Vergrösserung und Saison-Umschalter im Browser.
const { test: base, expect } = require( './browser' );

// Jeder Test schlägt bei Fehlern in der Konsole oder PHP-Meldungen auf der Seite fehl.
const test = base.extend( {
	page: async ( { page }, use ) => {
		const errors = [];
		page.on( 'console', ( message ) => message.type() === 'error' && errors.push( message.text() ) );
		page.on( 'pageerror', ( error ) => errors.push( error.message ) );
		page.on( 'response', ( response ) => response.status() >= 400 && errors.push( response.status() + ' ' + response.url() ) );
		await use( page );
		expect( errors ).toEqual( [] );
	},
} );

async function open( page, slug ) {
	await page.goto( '/?pagename=' + slug );
	expect( await page.content() ).not.toMatch( /(Notice|Warning|Deprecated|Fatal error)(<\/b>)?:/ );
}

const loaded = ( locator ) =>
	expect
		.poll( () => locator.evaluateAll( ( images ) => images.length > 0 && images.every( ( img ) => img.naturalWidth > 0 ) ) )
		.toBe( true );

const first = ( page ) => page.locator( 'ul.gallery' ).nth( 0 ).locator( '.g-item:has(img)' );
const dialog = ( page ) => page.locator( 'dialog.mlab-lightbox' );
const caption = ( page ) => dialog( page ).locator( 'figcaption' );
const shown = ( page ) => dialog( page ).locator( 'img' );

test.describe( 'Galerie', () => {
	test.beforeEach( async ( { page } ) => {
		await open( page, 'e2e-galerie' );
	} );

	test( 'Klick öffnet den Dialog mit Bild und Bildtext, Escape schliesst', async ( { page } ) => {
		const thumbs = page.locator( 'ul.gallery img' );
		for ( const thumb of await thumbs.all() ) {
			await thumb.scrollIntoViewIfNeeded();
		}
		await loaded( thumbs );

		const thumb = first( page ).nth( 1 );
		await thumb.click();

		await expect( dialog( page ) ).toBeVisible();
		await expect( dialog( page ) ).toHaveAttribute( 'aria-label', /.+/ );
		await expect( shown( page ) ).toHaveAttribute( 'alt', 'Zweites Bild' );
		await expect( shown( page ) ).toHaveAttribute( 'src', await thumb.locator( 'img' ).getAttribute( 'src' ) );
		await expect( shown( page ) ).toHaveAttribute( 'srcset', await thumb.locator( 'img' ).getAttribute( 'srcset' ) );
		await expect( shown( page ) ).toHaveAttribute( 'sizes', '100vw' );
		await expect( caption( page ) ).toHaveText( 'Zweites Bild' );
		await loaded( shown( page ) );

		await page.keyboard.press( 'Escape' );
		await expect( dialog( page ) ).toBeHidden();
		await expect( thumb ).toBeFocused();
		await expect( dialog( page ) ).toHaveCount( 1 );
	} );

	test( 'Pfeiltasten und Knöpfe blättern innerhalb der Galerie, auch rundherum', async ( { page } ) => {
		await first( page ).nth( 0 ).click();

		await page.keyboard.press( 'ArrowLeft' );
		await expect( caption( page ) ).toHaveText( 'Drittes Bild' );
		await page.keyboard.press( 'ArrowRight' );
		await expect( caption( page ) ).toHaveText( 'Erstes Bild' );

		await dialog( page ).getByRole( 'button', { name: 'Nächstes Foto' } ).click();
		await expect( caption( page ) ).toHaveText( 'Zweites Bild' );
		await dialog( page ).getByRole( 'button', { name: 'Vorheriges Foto' } ).click();
		await expect( caption( page ) ).toHaveText( 'Erstes Bild' );

		for ( const button of await dialog( page ).getByRole( 'button' ).all() ) {
			const box = await button.boundingBox();
			expect( Math.min( box.width, box.height ) ).toBeGreaterThanOrEqual( 44 );
		}
	} );

	test( 'Ein einzelnes Bild zeigt keine Pfeile und bleibt für sich', async ( { page } ) => {
		await page.locator( 'ul.gallery' ).nth( 1 ).locator( '.g-item' ).click();

		await expect( caption( page ) ).toHaveText( 'Einzelbild' );
		await expect( dialog( page ).getByRole( 'button' ) ).toHaveCount( 1 );
		await page.keyboard.press( 'ArrowRight' );
		await expect( caption( page ) ).toHaveText( 'Einzelbild' );
	} );

	test( 'Schliessen-Knopf und Klick auf den Hintergrund schliessen', async ( { page } ) => {
		const thumb = first( page ).nth( 0 );
		await thumb.click();
		await dialog( page ).getByRole( 'button', { name: 'Galerie schliessen' } ).click();
		await expect( dialog( page ) ).toBeHidden();
		await expect( thumb ).toBeFocused();

		await thumb.click();
		await shown( page ).click();
		await expect( dialog( page ) ).toBeVisible();
		await page.mouse.click( 5, 5 );
		await expect( dialog( page ) ).toBeHidden();
	} );

	test( 'Kachel ohne Bild öffnet nichts', async ( { page } ) => {
		// Ohne Theme-Stil hat die Kachel keine Fläche, darum das Ereignis direkt.
		await page.locator( '.g-item.bg-party' ).dispatchEvent( 'click' );
		await expect( dialog( page ) ).toBeHidden();
	} );

	test( 'Kachel nur mit Design-Bild ist kein Knopf', async ( { page } ) => {
		const tile = page.locator( '.g-item.bg-party' );
		await expect( tile ).toHaveCount( 1 );
		expect( await tile.evaluate( ( node ) => node.tagName ) ).toBe( 'DIV' );
		await expect( tile ).not.toHaveAttribute( 'aria-label' );
	} );

	test( 'Der Bildtext meldet das Blättern an Screenreader', async ( { page } ) => {
		await first( page ).nth( 0 ).click();
		await expect( caption( page ) ).toHaveAttribute( 'aria-live', 'polite' );
		await page.keyboard.press( 'ArrowRight' );
		await expect( caption( page ) ).toHaveText( 'Zweites Bild' );
		await expect( caption( page ) ).not.toHaveClass( /nur-vorlesen/ );
	} );

	test( 'Fotos ohne Beschreibung melden ihre Position, ohne sichtbaren Text', async ( { page } ) => {
		await page.locator( 'ul.gallery' ).nth( 2 ).locator( '.g-item' ).nth( 0 ).click();
		await expect( caption( page ) ).toHaveText( 'Foto 1 von 2' );
		await page.keyboard.press( 'ArrowRight' );
		await expect( caption( page ) ).toHaveText( 'Foto 2 von 2' );
		await expect( caption( page ) ).toHaveAttribute( 'aria-live', 'polite' );

		const box = await caption( page ).boundingBox();
		expect( Math.max( box.width, box.height ) ).toBeLessThanOrEqual( 1 );
	} );
} );

test( 'Galerie in einer synchronisierten Vorlage öffnet den Dialog', async ( { page } ) => {
	await open( page, 'e2e-muster' );
	await first( page ).nth( 0 ).click();
	await expect( dialog( page ) ).toBeVisible();
	await expect( caption( page ) ).toHaveText( 'Einzelbild' );
} );

test.describe( 'Saison', () => {
	const html = ( page ) => page.locator( 'html' );

	for ( const [ date, season ] of [
		[ '2027-04-30T12:00:00', 'winter' ],
		[ '2027-05-01T12:00:00', 'sommer' ],
		[ '2027-09-30T12:00:00', 'sommer' ],
		[ '2027-10-01T12:00:00', 'winter' ],
	] ) {
		test( `Start am ${ date.slice( 0, 10 ) } ist ${ season }`, async ( { page } ) => {
			await page.clock.setFixedTime( new Date( date ) );
			await open( page, 'e2e-saison' );
			await expect( html( page ) ).toHaveAttribute( 'data-season', season );
			await expect( page.locator( `.season [data-season="${ season }"]` ) ).toHaveAttribute( 'aria-pressed', 'true' );
		} );
	}

	test( 'Knopf setzt data-season und aria-pressed und filtert', async ( { page } ) => {
		await open( page, 'e2e-saison' );
		await loaded( page.locator( 'section.sub .art img' ) );

		for ( const [ season, other ] of [
			[ 'sommer', 'winter' ],
			[ 'winter', 'sommer' ],
		] ) {
			await page.locator( `.season [data-season="${ season }"]` ).click();
			await expect( html( page ) ).toHaveAttribute( 'data-season', season );
			await expect( page.locator( `.season [data-season="${ season }"]` ) ).toHaveAttribute( 'aria-pressed', 'true' );
			await expect( page.locator( `.season [data-season="${ other }"]` ) ).toHaveAttribute( 'aria-pressed', 'false' );
			await expect( page.locator( `p[data-s="${ season }"]` ) ).toBeVisible();
			await expect( page.locator( `p[data-s="${ other }"]` ) ).toBeHidden();
		}
	} );

	test( 'Ohne Umschalter setzt das Skript keine Saison', async ( { page } ) => {
		await open( page, 'e2e-galerie' );
		await expect( page.locator( 'script#mlab-blocks-front-js' ) ).toHaveCount( 1 );
		await expect( html( page ) ).not.toHaveAttribute( 'data-season' );
	} );

	test( 'Ohne Galerie und Seitenkopf wird nichts geladen', async ( { page } ) => {
		await open( page, 'e2e-ohne' );
		await expect( page.locator( '#mlab-blocks-front-js, #mlab-blocks-front-css' ) ).toHaveCount( 0 );
	} );

	test( 'Ohne JavaScript bleibt alles lesbar', async ( { browser } ) => {
		const context = await browser.newContext( { javaScriptEnabled: false } );
		const page = await context.newPage();
		await page.goto( '/?pagename=e2e-saison' );
		await expect( page.locator( 'p[data-s="sommer"]' ) ).toBeVisible();
		await expect( page.locator( 'p[data-s="winter"]' ) ).toBeVisible();
		await context.close();
	} );
} );
