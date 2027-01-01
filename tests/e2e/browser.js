// Gemeinsame Testbasis. Unter Windows bleibt der installierte Browser beim Beenden
// manchmal hängen; Playwright wartet dann endlos. Darum dort selbst starten, über den
// Debug-Port verbinden und nur kurz auf das Ende warten.
const { test, expect, chromium } = require( '@playwright/test' );
const { spawn } = require( 'child_process' );
const fs = require( 'fs' );
const os = require( 'os' );
const path = require( 'path' );

const programs = {
	chrome: [ process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe' ],
	msedge: [ process.env[ 'ProgramFiles(x86)' ], 'Microsoft/Edge/Application/msedge.exe' ],
};

const wait = ( ms ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

async function ownBrowser( { channel }, use ) {
	const profile = fs.mkdtempSync( path.join( os.tmpdir(), 'mlab-e2e-' ) );
	const child = spawn(
		path.join( ...programs[ channel ] ),
		[ '--headless=new', '--remote-debugging-port=0', '--user-data-dir=' + profile, '--no-first-run', '--no-default-browser-check', 'about:blank' ],
		{ stdio: 'ignore' }
	);
	const ended = new Promise( ( resolve ) => child.once( 'exit', resolve ) );

	// Der Browser schreibt den gewählten Port in sein Profil.
	const portFile = path.join( profile, 'DevToolsActivePort' );
	let port = '';
	for ( let i = 0; i < 100 && ! port; i++ ) {
		await wait( 100 );
		port = fs.existsSync( portFile ) ? fs.readFileSync( portFile, 'utf8' ).split( '\n' )[ 0 ] : '';
	}
	const browser = await chromium.connectOverCDP( 'http://127.0.0.1:' + port );

	await use( browser );

	const session = await browser.newBrowserCDPSession();
	await session.send( 'Browser.close' ).catch( () => {} );
	await Promise.race( [ ended, wait( 5000 ) ] );
	child.unref();
	try {
		fs.rmSync( profile, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 } );
	} catch {
		// Ein hängender Browser hält sein Profil fest; es liegt im Temp-Ordner.
	}
}

module.exports = {
	test: 'win32' === process.platform ? test.extend( { browser: [ ownBrowser, { scope: 'worker' } ] } ) : test,
	expect,
};
