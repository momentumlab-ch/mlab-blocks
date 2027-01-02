// Startbild vorne und im Editor (das Testtheme meldet «mlab-blocks» an).
const { test, expect } = require( './browser' );

test( 'Startbild: eine Überschrift, Bild und Knopf, im Editor mit Feldern', async ( { page } ) => {
	// Anmelden und der erste Aufruf des Editors dauern rund eine Minute.
	test.setTimeout( 120000 );
	const errors = [];
	page.on( 'console', ( message ) => message.type() === 'error' && errors.push( message.text() ) );
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );

	await page.goto( '/?pagename=e2e-startbild' );
	expect( await page.content() ).not.toMatch( /(Notice|Warning|Deprecated|Fatal error)(<\/b>)?:/ );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( 'section.startbild h1' ) ).toHaveText( 'Willkommen' );
	const image = page.locator( 'section.startbild > img' );
	await expect( image ).toBeVisible();
	await expect( image ).toHaveAttribute( 'alt', 'Erstes Bild' );
	await expect( image ).toHaveAttribute( 'fetchpriority', 'high' );
	await expect( image ).not.toHaveAttribute( 'loading', 'lazy' );
	await expect.poll( () => image.evaluate( ( img ) => img.naturalWidth ) ).toBeGreaterThan( 0 );
	await expect( page.locator( 'section.startbild a.btn' ) ).toHaveAttribute( 'href', '/?pagename=e2e-ohne' );
	const id = ( await page.locator( 'body' ).getAttribute( 'class' ) ).match( /page-id-(\d+)/ )[ 1 ];

	// Standardkonto der lokalen Testumgebung.
	await page.goto( '/wp-login.php' );
	await page.locator( '#user_login' ).fill( 'admin' );
	await page.locator( '#user_pass' ).fill( 'password' );
	await page.locator( '#wp-submit' ).click();
	await page.waitForURL( /wp-admin/ );

	await page.goto( `/wp-admin/post.php?post=${ id }&action=edit` );
	await page.waitForFunction( () => window.wp?.data?.select( 'core/block-editor' )?.getBlocks().length > 0 );
	await page.evaluate( () => window.wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ) );

	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	const block = canvas.locator( '[data-type="mlab-blocks/startbild"]' );
	await expect( block.locator( '.startbild h1' ) ).toHaveText( 'Willkommen' );
	await block.click();
	await expect( block ).toHaveClass( /is-selected/ );
	await expect( canvas.locator( '.block-editor-warning' ) ).toHaveCount( 0 );
	const form = block.locator( '.mlab-b-form' );
	await expect( form.getByLabel( 'Titel' ) ).toHaveValue( 'Willkommen' );
	await expect( form.getByLabel( 'Text', { exact: true } ) ).toHaveValue( 'Schön, dass du da bist.' );
	await expect( form.locator( '.mlab-b-image img' ) ).toBeVisible();
	await expect( form.getByLabel( 'Knopf: Text' ) ).toHaveValue( 'Los' );
	await expect( form.getByLabel( 'Knopf: Link' ) ).toHaveValue( '/?pagename=e2e-ohne' );

	expect( errors ).toEqual( [] );
} );
