// Gemeinsame Testbasis. Unter Windows bleibt der installierte Browser beim Beenden
// manchmal hängen; Playwright wartet dann endlos. Darum dort selbst starten, über den
// Debug-Port verbinden, nur kurz auf das Ende warten und sonst den Prozessbaum beenden.
const { test, expect, chromium } = require( '@playwright/test' );
const { spawn, spawnSync } = require( 'child_process' );
const fs = require( 'fs' );
const os = require( 'os' );
const path = require( 'path' );

const programs = {
	chrome: [ process.env.ProgramFiles, 'Google/Chrome/Application/chrome.exe' ],
	msedge: [ process.env[ 'ProgramFiles(x86)' ], 'Microsoft/Edge/Application/msedge.exe' ],
};

const wait = ( ms ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

// Der Browser schreibt den gewählten Port in sein Profil.
async function debugPort( profile ) {
	const file = path.join( profile, 'DevToolsActivePort' );
	for ( let i = 0; i < 150; i++ ) {
		await wait( 100 );
		const port = fs.existsSync( file ) ? fs.readFileSync( file, 'utf8' ).split( '\n' )[ 0 ] : '';
		if ( port ) {
			return port;
		}
	}
	throw new Error( 'Der Browser hat innert 15 Sekunden keinen Debug-Port geöffnet.' );
}

async function ownBrowser( { channel }, use ) {
	const program = path.join( ...programs[ channel ] );
	const profile = fs.mkdtempSync( path.join( os.tmpdir(), 'mlab-e2e-' ) );
	const child = spawn(
		program,
		[ '--headless=new', '--remote-debugging-port=0', '--user-data-dir=' + profile, '--no-first-run', '--no-default-browser-check', ...( ownBrowser.args || [] ), 'about:blank' ],
		{ stdio: 'ignore' }
	);
	const ended = new Promise( ( resolve ) => child.once( 'exit', resolve ).once( 'error', resolve ) );
	let browser;

	try {
		const port = await debugPort( profile );
		browser = await chromium.connectOverCDP( 'http://127.0.0.1:' + port ).catch( ( error ) => {
			throw new Error( `Keine Verbindung zu ${ program } auf Port ${ port }: ${ error.message }` );
		} );
		await use( browser );
	} finally {
		if ( browser ) {
			await browser
				.newBrowserCDPSession()
				.then( ( session ) => session.send( 'Browser.close' ) )
				.catch( () => {} );
			await Promise.race( [ ended, wait( 5000 ) ] );
		}
		// Nur den selbst gestarteten Prozess samt Unterprozessen beenden.
		if ( child.pid && null === child.exitCode && null === child.signalCode ) {
			spawnSync( 'taskkill', [ '/PID', String( child.pid ), '/T', '/F' ], { stdio: 'ignore' } );
		}
		child.unref();
		try {
			fs.rmSync( profile, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 } );
		} catch {
			// Ein hängender Browser hält sein Profil fest; es liegt im Temp-Ordner.
		}
	}
}

module.exports = {
	ownBrowser,
	test: 'win32' === process.platform ? test.extend( { browser: [ ownBrowser, { scope: 'worker' } ] } ) : test,
	expect,
};
