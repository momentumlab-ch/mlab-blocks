// Blöcke anderer Plugins ohne Felder im Editor.
const { test, expect } = require( './browser' );

test( 'Fremde Blöcke ohne Felder zeigen ausgewählt die Vorschau', async ( { page } ) => {
	// Anmelden und der erste Aufruf des Editors dauern rund eine Minute.
	test.setTimeout( 120000 );
	const errors = [];
	page.on( 'console', ( message ) => message.type() === 'error' && errors.push( message.text() ) );
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );

	await page.goto( '/?pagename=e2e-fremd' );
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
	const block = ( name ) => canvas.locator( `[data-type="${ name }"]` );
	const selected = async ( name ) => {
		await expect( block( name ) ).toHaveClass( /is-selected/ );
		await expect( canvas.locator( '.block-editor-warning' ) ).toHaveCount( 0 );
	};

	await block( 'mlab-e2e/zeiten' ).click();
	await selected( 'mlab-e2e/zeiten' );
	await expect( block( 'mlab-e2e/zeiten' ).locator( '.e2e-zeiten' ) ).toBeVisible();
	await expect( block( 'mlab-e2e/zeiten' ).locator( '.mlab-b-form' ) ).toHaveCount( 0 );

	// Nichts anzuzeigen: der Block bleibt trotzdem anklickbar.
	await block( 'mlab-e2e/hinweis' ).click();
	await selected( 'mlab-e2e/hinweis' );
	await expect( block( 'mlab-e2e/hinweis' ).locator( '.mlab-b-form' ) ).toHaveCount( 0 );

	await block( 'mlab-e2e/rahmen' ).locator( '.mlab-b-bar' ).click();
	await selected( 'mlab-e2e/rahmen' );
	await expect( block( 'mlab-e2e/rahmen' ).locator( '.mlab-b-bar' ) ).toContainText( 'Testrahmen' );
	await expect( block( 'mlab-e2e/rahmen' ).locator( '.mlab-b-form' ) ).toHaveCount( 0 );
	await expect( block( 'mlab-e2e/rahmen' ) ).toContainText( 'Im Rahmen.' );

	await block( 'mlab-blocks/fakten' ).click();
	await selected( 'mlab-blocks/fakten' );
	await expect( block( 'mlab-blocks/fakten' ).locator( '.mlab-b-form' ) ).toBeVisible();

	expect( errors ).toEqual( [] );
} );
