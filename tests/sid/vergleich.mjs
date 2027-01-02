// Vergleicht die Website mit dem Theme SID zwischen veröffentlichter Version und diesem Stand:
// Bildschirmfotos, HTML, PHP-Meldungen und Klicks. Vorbereitung und Aufruf:
//
//   git worktree add --detach <ordner> origin/main
//   SID_MAIN=<ordner> node tests/sid/vergleich.mjs
//
// SID_THEME: Ordner des Themes (Standard ../sid-events-theme, wird nur gelesen).
// SID_OUT: Ordner für die Bilder (Standard .momentumlab/sdd/sid/bilder).
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire( import.meta.url );
const { ownBrowser } = require( '../e2e/browser.js' );
const { chromium } = require( '@playwright/test' );

const root = path.resolve( path.dirname( fileURLToPath( import.meta.url ) ), '../..' );
const main = process.env.SID_MAIN && path.resolve( process.env.SID_MAIN );
const theme = path.resolve( root, process.env.SID_THEME || '../sid-events-theme' );
const out = path.resolve( root, process.env.SID_OUT || '.momentumlab/sdd/sid/bilder' );
const base = 'http://localhost:8820';
const widths = [ 1440, 375 ];
const plugins = { vorher: 'mlab-blocks-main', nachher: 'mlab-blocks' };

if ( ! main || ! fs.existsSync( path.join( main, 'mlab-blocks.php' ) ) ) {
	throw new Error( 'SID_MAIN muss auf einen Stand von origin/main zeigen.' );
}

// Eigene wp-env-Umgebung: beide Plugin-Stände nebeneinander, immer nur einer aktiv.
const config = path.join( root, '.momentumlab/sdd/sid/wp-env.json' );
fs.mkdirSync( path.dirname( config ), { recursive: true } );
fs.writeFileSync(
	config,
	JSON.stringify(
		{
			core: null,
			port: 8820,
			testsPort: 8821,
			testsEnvironment: false,
			mappings: {
				'wp-content/plugins/mlab-blocks': root,
				'wp-content/plugins/mlab-blocks-main': main,
				'wp-content/themes/sid-events': theme,
				'wp-content/mu-plugins/sid-vergleich.php': path.join( root, 'tests/sid/mu-plugin.php' ),
			},
			config: { WP_DEBUG: true, WP_DEBUG_DISPLAY: true, WP_DEBUG_LOG: true },
		},
		null,
		'\t'
	)
);

const wpEnv = ( ...args ) =>
	execFileSync( process.execPath, [ path.join( root, 'node_modules/@wordpress/env/bin/wp-env' ), '--config=' + config, ...args ], {
		cwd: root,
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'inherit' ],
	} );
const wp = ( ...args ) => wpEnv( 'run', 'cli', 'wp', ...args );

const problems = [];
const problem = ( text ) => {
	problems.push( text );
	console.log( 'PROBLEM: ' + text );
};
const phpMessage = /(Notice|Warning|Deprecated|Fatal error)(<\/b>)?:/;

// Aktiviert genau einen Stand, prüft, dass auch dessen Dateien laufen, und meldet das bisherige debug.log.
async function activate( state, slug ) {
	const lines = wp( '--skip-plugins', 'eval-file', 'wp-content/plugins/mlab-blocks/tests/sid/aktiv.php', plugins[ state ] ).trim().split( /\r?\n/ );
	const active = JSON.parse( lines.shift() );
	const loaded = ( await fetch( `${ base }/?pagename=${ slug }` ) ).headers.get( 'x-mlab-dir' );
	if ( active.join() !== plugins[ state ] + '/mlab-blocks.php' || loaded !== plugins[ state ] ) {
		throw new Error( `Falscher Stand aktiv: ${ active } / geladen ${ loaded }, erwartet ${ plugins[ state ] }` );
	}
	console.log( `Aktiv: ${ state } (${ loaded })` );
	return lines.join( '\n' ).trim();
}

async function newPage( browser, width ) {
	const context = await browser.newContext( {
		viewport: { width, height: 900 },
		deviceScaleFactor: 1,
		reducedMotion: 'reduce',
		locale: 'de-CH',
		timezoneId: 'Europe/Zurich',
	} );
	// Nichts von aussen, sonst schwankt das Ergebnis.
	await context.route( ( url ) => ! url.href.startsWith( base ) && url.protocol.startsWith( 'http' ), ( route ) => route.abort() );
	const page = await context.newPage();
	page.setDefaultTimeout( 90000 );
	await page.clock.setFixedTime( new Date( '2027-01-02T12:00:00+01:00' ) );
	return { context, page };
}

// Dateien (Stile, Schriften, Bilder) einmal holen: Alle Fotos sehen dieselben Bytes.
const files = new Map();
function file( url ) {
	if ( ! files.has( url ) ) {
		files.set( url, fetch( url ).then( async ( r ) => ( {
			status: r.status,
			contentType: r.headers.get( 'content-type' ) || '',
			body: Buffer.from( await r.arrayBuffer() ),
		} ) ) );
	}
	return files.get( url );
}

// Seite laden und warten, bis Schriften und alle Bilder da sind.
async function open( page, slug ) {
	await page.goto( `${ base }/?pagename=${ slug }`, { waitUntil: 'load' } );
	await page.addStyleTag( {
		content: '*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important;caret-color:transparent!important}',
	} );
	const missing = await page.evaluate( async () => {
		await document.fonts.ready;
		const images = [ ...document.images ].filter( ( img ) => img.getAttribute( 'src' ) );
		images.forEach( ( img ) => ( img.loading = 'eager' ) );
		const urls = new Set( images );
		const backgrounds = [ ...document.querySelectorAll( '*' ) ]
			.flatMap( ( el ) => [ ...getComputedStyle( el ).backgroundImage.matchAll( /url\("([^"]+)"\)/g ) ] )
			.map( ( match ) => match[ 1 ] );
		for ( const url of new Set( backgrounds ) ) {
			const img = new Image();
			img.src = url;
			urls.add( img );
		}
		const failed = [];
		await Promise.all( [ ...urls ].map( ( img ) => img.decode().catch( () => failed.push( img.currentSrc || img.src ) ) ) );
		await new Promise( ( resolve ) => requestAnimationFrame( () => requestAnimationFrame( resolve ) ) );
		return failed;
	} );
	if ( missing.length ) {
		problem( `${ slug }: Bild nicht geladen: ${ missing.join( ', ' ) }` );
	}
}

// Höchstens zwei Seiten gleichzeitig.
async function pool( jobs, work ) {
	const queue = [ ...jobs ];
	await Promise.all( [ 0, 1 ].map( async () => {
		while ( queue.length ) {
			await work( queue.shift() );
		}
	} ) );
}

// Fotografiert alle Seiten in beiden Breiten; «css» verändert die Seite für die Gegenprobe.
async function shoot( browser, documents, slugs, css = '' ) {
	const shots = {};
	await pool( slugs.flatMap( ( slug ) => widths.map( ( width ) => ( { slug, width } ) ) ), async ( { slug, width } ) => {
		const { context, page } = await newPage( browser, width );
		// Das HTML ist genau das vorhin vom Server geholte, so wird PHP je Stand und Seite nur einmal gefragt.
		await context.route( ( url ) => url.href.startsWith( base ), async ( route ) => {
			const url = route.request().url();
			await route.fulfill(
				'document' === route.request().resourceType()
					? { contentType: 'text/html; charset=UTF-8', body: documents[ slug ] }
					: await file( url )
			);
		} );
		await open( page, slug );
		if ( css ) {
			await page.addStyleTag( { content: css } );
		}
		const box = await page.evaluate( () => {
			const rect = document.querySelector( 'main' ).getBoundingClientRect();
			return { top: Math.round( rect.top + scrollY ), height: Math.round( rect.height ) };
		} );
		shots[ `${ slug }-${ width }` ] = { png: await page.screenshot( { fullPage: true, animations: 'disabled', caret: 'hide' } ), box };
		await context.close();
	} );
	return shots;
}

const dataUrl = ( png ) => 'data:image/png;base64,' + png.toString( 'base64' );

// Gleiche Bytes sind gleich; sonst zählt der Browser die abweichenden Pixel.
async function pixels( page, a, b ) {
	if ( a.equals( b ) ) {
		return 0;
	}
	return page.evaluate( async ( urls ) => {
		const [ one, two ] = await Promise.all( urls.map( async ( url ) => createImageBitmap( await ( await fetch( url ) ).blob() ) ) );
		const width = Math.max( one.width, two.width );
		const height = Math.max( one.height, two.height );
		const read = ( bitmap ) => {
			const ctx = new OffscreenCanvas( width, height ).getContext( '2d' );
			ctx.drawImage( bitmap, 0, 0 );
			return new Uint32Array( ctx.getImageData( 0, 0, width, height ).data.buffer );
		};
		const x = read( one );
		const y = read( two );
		let count = 0;
		for ( let i = 0; i < x.length; i++ ) {
			count += x[ i ] !== y[ i ];
		}
		return count;
	}, [ dataUrl( a ), dataUrl( b ) ] );
}

async function html( slugs, state ) {
	const result = {};
	const raw = {};
	await pool( slugs, async ( slug ) => {
		const response = await fetch( `${ base }/?pagename=${ slug }` );
		const text = await response.text();
		raw[ slug ] = text;
		if ( response.headers.get( 'x-mlab-dir' ) !== plugins[ state ] ) {
			problem( `${ slug }: falscher Stand geladen (${ response.headers.get( 'x-mlab-dir' ) })` );
		}
		if ( 200 !== response.status || phpMessage.test( text ) ) {
			problem( `${ slug }: Status ${ response.status } oder PHP-Meldung (${ response.headers.get( 'x-mlab-dir' ) })` );
		}
		result[ slug ] = text.replaceAll( '/mlab-blocks-main/', '/mlab-blocks/' ).replace( /([?&;]ver=)[^"'&#]+/g, '$1X' );
	} );
	return { raw, clean: result };
}

// Die einzigen erlaubten Unterschiede: Farben mit Rückfall auf den bisherigen Wert.
const allowed = [
	[ 'background:var(--mlab-akzent,var(--aperol));color:var(--mlab-akzent-text,var(--tinte))', 'background:var(--aperol);color:var(--tinte)' ],
	[ 'color:var(--mlab-text,var(--tinte))', 'color:var(--tinte)' ],
];

// Abweichende Tags zweier Seiten (längste gemeinsame Folge).
function diff( before, after ) {
	const a = before.split( /(?=<)/ );
	const b = after.split( /(?=<)/ );
	const table = Array.from( { length: a.length + 1 }, () => new Uint16Array( b.length + 1 ) );
	for ( let i = a.length - 1; i >= 0; i-- ) {
		for ( let j = b.length - 1; j >= 0; j-- ) {
			table[ i ][ j ] = a[ i ] === b[ j ] ? table[ i + 1 ][ j + 1 ] + 1 : Math.max( table[ i + 1 ][ j ], table[ i ][ j + 1 ] );
		}
	}
	const lines = [];
	for ( let i = 0, j = 0; i < a.length || j < b.length; ) {
		if ( i < a.length && j < b.length && a[ i ] === b[ j ] ) {
			i++;
			j++;
		} else if ( j >= b.length || ( i < a.length && table[ i + 1 ][ j ] >= table[ i ][ j + 1 ] ) ) {
			lines.push( '- ' + a[ i++ ].trim() );
		} else {
			lines.push( '+ ' + b[ j++ ].trim() );
		}
	}
	return lines;
}

// Galerie, Saison-Umschalter und Auswahl des Themes bedienen und den Zustand festhalten.
async function clicks( browser, state ) {
	const { context, page } = await newPage( browser, 1440 );
	const errors = [];
	const front = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => 'error' === message.type() && errors.push( message.text() ) );
	page.on( 'request', ( request ) => /assets\/(js|css)\/front\./.test( request.url() ) && front.push( request.url() ) );
	const result = {};
	const noFront = async ( slug ) => {
		const found = await page.evaluate( () => [
			!! window.mlabBlocksFront,
			document.querySelectorAll( '[id^="mlab-blocks-front"], dialog.mlab-lightbox' ).length,
		] );
		if ( found[ 0 ] || found[ 1 ] ) {
			problem( `${ state } ${ slug }: mlab-blocks-front ist geladen` );
		}
	};

	await open( page, 'sid-galerie-voll' );
	const lightbox = () =>
		page.evaluate( () => ( {
			open: document.querySelector( '#lightbox' ).open,
			src: document.querySelector( '#lb-img' ).getAttribute( 'src' ),
			caption: document.querySelector( '#lb-cap' ).textContent,
		} ) );
	await page.locator( '.g-item' ).first().click();
	result.galerie = [ await lightbox() ];
	await page.locator( '[data-lb="1"]' ).click();
	result.galerie.push( await lightbox() );
	await page.keyboard.press( 'ArrowLeft' );
	result.galerie.push( await lightbox() );
	await page.locator( '.lb-close' ).click();
	result.galerie.push( await lightbox() );
	await noFront( 'galerie' );

	await open( page, 'sid-saison' );
	const season = () =>
		page.evaluate( () => ( {
			season: document.documentElement.dataset.season,
			pressed: [ ...document.querySelectorAll( '.season button' ) ].map( ( b ) => b.getAttribute( 'aria-pressed' ) ),
			visible: [ ...document.querySelectorAll( 'p[data-s]' ) ].filter( ( p ) => p.offsetParent ).map( ( p ) => p.dataset.s ),
		} ) );
	result.saison = [ await season() ];
	for ( const name of [ 'sommer', 'winter' ] ) {
		await page.locator( `.season button[data-season="${ name }"]` ).click();
		result.saison.push( await season() );
	}
	await noFront( 'saison' );

	await open( page, 'sid-auswahl' );
	const selection = () =>
		page.evaluate( () => ( {
			picked: [ ...document.querySelectorAll( '.occ-cta:not([hidden]) .pill' ) ].map( ( p ) => p.dataset.remove ),
			count: [ ...document.querySelectorAll( '[data-count]:not([hidden])' ) ].map( ( c ) => c.textContent ),
			links: [ ...document.querySelectorAll( 'main a[href*="/anfrage/"]' ) ].map( ( a ) => a.getAttribute( 'href' ) ),
		} ) );
	await page.getByRole( 'button', { name: 'Hochzeit', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Festbank zur Auswahl hinzufügen' } ).click();
	result.auswahl = [ await selection() ];
	await page.locator( '.occ-cta:not([hidden]) [data-remove="Hochzeit"]' ).first().click();
	result.auswahl.push( await selection() );
	await noFront( 'auswahl' );

	// Der Klick hat wirklich etwas bewirkt.
	const works =
		result.galerie[ 0 ].open && ! result.galerie[ 3 ].open && result.galerie[ 0 ].caption !== result.galerie[ 1 ].caption &&
		'sommer' === result.saison[ 1 ].season && 'sommer' === result.saison[ 1 ].visible.join() && 'winter' === result.saison[ 2 ].visible.join() &&
		2 === new Set( result.auswahl[ 0 ].picked ).size && 'Festbank' === [ ...new Set( result.auswahl[ 1 ].picked ) ].join();
	if ( ! works ) {
		problem( `${ state }: Klicks ohne erwartete Wirkung ${ JSON.stringify( result ) }` );
	}
	if ( front.length || errors.length ) {
		problem( `${ state }: front-Dateien ${ front.join() } / Konsolenfehler ${ errors.join( ' | ' ) }` );
	}
	await context.close();
	return JSON.stringify( result, null, 1 ).replaceAll( '/mlab-blocks-main/', '/mlab-blocks/' );
}

// Übersicht für den Kunden: sechs typische Blöcke, links vorher, rechts nachher.
async function overview( browser, vorher, nachher ) {
	const rows = [
		[ 'sid-seitenkopf-voll', 'Seitenkopf' ],
		[ 'sid-angebotskarten-voll', 'Angebotskarten' ],
		[ 'sid-galerie-voll', 'Galerie' ],
		[ 'sid-menuekarte-voll', 'Menükarte' ],
		[ 'sid-preisliste-voll', 'Preisliste' ],
		[ 'sid-anfrage-band-voll', 'Anfrage-Band' ],
	];
	const scale = 0.5;
	const cell = ( { png, box } ) =>
		`<div style="width:${ 1440 * scale }px;height:${ Math.min( box.height, 1100 ) * scale }px;overflow:hidden">` +
		`<img src="${ dataUrl( png ) }" style="display:block;width:${ 1440 * scale }px;margin-top:${ -box.top * scale }px"></div>`;
	const { context, page } = await newPage( browser, 1500 );
	await page.setContent(
		'<body style="margin:0;padding:20px;background:#fff;color:#111;font:16px/1.4 system-ui,sans-serif">' +
			'<div style="display:grid;grid-template-columns:720px 720px;gap:10px 20px">' +
			'<h1 style="margin:0">Vorher</h1><h1 style="margin:0">Nachher</h1>' +
			rows
				.map( ( [ slug, title ] ) =>
					`<h2 style="grid-column:1/-1;margin:14px 0 0;font-size:18px">${ title }</h2>` +
					cell( vorher[ slug + '-1440' ] ) + cell( nachher[ slug + '-1440' ] )
				)
				.join( '' ) +
			'</div></body>'
	);
	await page.evaluate( () => Promise.all( [ ...document.images ].map( ( img ) => img.decode() ) ) );
	await page.screenshot( { path: path.join( out, 'uebersicht.png' ), fullPage: true } );
	await context.close();
}

async function compare( browser ) {
	const started = Date.now();
	// Ohne Plugins laden: Vom letzten Lauf kann noch der andere Stand aktiv sein.
	wp( '--skip-plugins', 'eval-file', 'wp-content/plugins/mlab-blocks/tests/sid/aktiv.php', plugins.vorher );
	const seeded = wp( 'eval-file', 'wp-content/plugins/mlab-blocks/tests/sid/seed.php' ).trim();
	console.log( seeded );
	const slugs = JSON.parse( seeded.split( /\r?\n/ ).reverse().find( ( line ) => line.startsWith( '[' ) ) );

	// Meldungen stehen erst beim nächsten Wechsel im Protokoll: Es gehört zum Stand davor.
	let current = '';
	const use = async ( name ) => {
		const log = await activate( name, slugs[ 0 ] );
		if ( current && log ) {
			problem( `${ current }: debug.log\n${ log }` );
		} else if ( log ) {
			console.log( 'debug.log beim Anlegen der Seiten:\n' + log );
		}
		current = name;
	};
	const state = async ( name ) => {
		await use( name );
		const pages = await html( slugs, name );
		return { html: pages.clean, shots: await shoot( browser, pages.raw, slugs ), clicks: await clicks( browser, name ) };
	};

	const vorher = await state( 'vorher' );
	const nachher = await state( 'nachher' );

	// Gegenprobe a: veröffentlichte Version ein zweites Mal.
	await use( 'vorher' );
	const again = await shoot( browser, ( await html( slugs, 'vorher' ) ).raw, slugs );

	// Gegenprobe b: eine kleine, absichtliche Änderung muss auffallen.
	await use( 'nachher' );
	const probe = [ 'sid-seitenkopf-voll' ];
	const changed = await shoot( browser, ( await html( probe, 'nachher' ) ).raw, probe, '.new{filter:brightness(.99)}' );

	await use( 'nachher' );

	const { context, page } = await newPage( browser, 800 );
	const lines = [];
	let different = 0;
	let control = 0;
	fs.mkdirSync( out, { recursive: true } );
	for ( const key of Object.keys( vorher.shots ).sort() ) {
		fs.writeFileSync( path.join( out, key + '-vorher.png' ), vorher.shots[ key ].png );
		fs.writeFileSync( path.join( out, key + '-nachher.png' ), nachher.shots[ key ].png );
		const count = await pixels( page, vorher.shots[ key ].png, nachher.shots[ key ].png );
		const same = await pixels( page, vorher.shots[ key ].png, again[ key ].png );
		different += count;
		control += same;
		lines.push( `${ key }: ${ count } Pixel anders (Gegenprobe vorher/vorher: ${ same })` );
		if ( count || same ) {
			problem( lines.at( -1 ) );
		}
	}
	console.log( lines.join( '\n' ) );
	console.log( `Vorher/Nachher: ${ different } Pixel anders in ${ lines.length } Fotos; Gegenprobe a: ${ control }` );

	for ( const [ key, shot ] of Object.entries( changed ) ) {
		const count = await pixels( page, nachher.shots[ key ].png, shot.png );
		console.log( `Gegenprobe b (Badge 1 % dunkler) ${ key }: ${ count } Pixel` );
		if ( ! count ) {
			problem( 'Gegenprobe b nicht erkannt: ' + key );
		}
	}
	await context.close();

	console.log( '\nHTML-Unterschiede:' );
	for ( const slug of slugs ) {
		const before = vorher.html[ slug ];
		const after = nachher.html[ slug ];
		const found = diff( before, after );
		if ( found.length ) {
			console.log( `${ slug }\n  ${ found.join( '\n  ' ) }` );
		}
		if ( allowed.reduce( ( text, [ neu, alt ] ) => text.replaceAll( neu, alt ), after ) !== before ) {
			problem( `${ slug }: HTML weicht über die zwei Farbangaben hinaus ab` );
		}
	}

	console.log( '\nKlicks vorher:\n' + vorher.clicks );
	if ( vorher.clicks !== nachher.clicks ) {
		problem( 'Klicks verhalten sich anders:\n' + nachher.clicks );
	}

	await overview( browser, vorher.shots, nachher.shots );
	console.log( `\n${ slugs.length } Seiten, Dauer ${ Math.round( ( Date.now() - started ) / 1000 ) } s, Bilder in ${ out }` );
}

const ini = '/usr/local/etc/php/conf.d/zz-e2e.ini';
wpEnv( 'start' );
try {
	wpEnv( 'run', 'wordpress', 'sudo', 'cp', 'wp-content/plugins/mlab-blocks/tests/e2e/php.ini', ini );
	wpEnv( 'run', 'wordpress', 'sudo', 'apachectl', 'graceful' );
	// Zeichnen ohne Zufall: Sonst weichen zwei Fotos derselben Seite um einzelne Pixel ab.
	ownBrowser.args = [ '--disable-gpu', '--force-color-profile=srgb', '--disable-partial-raster', '--num-raster-threads=1', '--disable-checker-imaging', '--disable-skia-runtime-opts' ];

	if ( 'win32' === process.platform ) {
		await ownBrowser( { channel: process.env.PW_CHANNEL || 'chrome' }, compare );
	} else {
		const browser = await chromium.launch( { channel: process.env.PW_CHANNEL || 'chrome', args: ownBrowser.args } );
		await compare( browser ).finally( () => browser.close() );
	}
} finally {
	wpEnv( 'stop' );
}
console.log( problems.length ? `\nFEHLGESCHLAGEN: ${ problems.length } Probleme` : '\nBESTANDEN' );
process.exitCode = problems.length ? 1 : 0;
