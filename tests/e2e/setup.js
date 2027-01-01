// Legt Theme, Bilder und Testseiten an (mehrfach ausführbar).
const { execSync } = require( 'child_process' );
const path = require( 'path' );

const plugin = 'wp-content/plugins/mlab-blocks/tests/e2e/';
const ini = '/usr/local/etc/php/conf.d/zz-e2e.ini';
const run = ( container, command ) =>
	execSync( `npx wp-env run ${ container } ${ command }`, { cwd: path.resolve( __dirname, '../..' ), stdio: 'inherit' } );

module.exports = async ( config ) => {
	run( 'cli', `wp eval-file ${ plugin }seed.php` );

	// PHP-Cache seltener prüfen; der Neustart leert ihn, damit jede Änderung ankommt.
	run( 'wordpress', `sudo cp ${ plugin }php.ini ${ ini }` );
	run( 'wordpress', 'sudo apachectl graceful' );

	// Ersten, langsamen Aufruf vorwegnehmen.
	await new Promise( ( resolve ) => setTimeout( resolve, 2000 ) );
	await fetch( config.projects[ 0 ].use.baseURL + '/?pagename=e2e-galerie' );

	// Nach den Tests zurück zum Verhalten beim Entwickeln.
	return () => {
		run( 'wordpress', `sudo rm ${ ini }` );
		run( 'wordpress', 'sudo apachectl graceful' );
	};
};
