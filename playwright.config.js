// Browsertests gegen wp-env (npm run env:start). Genutzt wird der installierte Browser.
const { defineConfig } = require( '@playwright/test' );

module.exports = defineConfig( {
	testDir: './tests/e2e',
	globalSetup: './tests/e2e/setup.js',
	fullyParallel: true,
	workers: 2,
	timeout: 30000,
	reporter: 'list',
	use: {
		baseURL: 'http://localhost:8820',
		channel: process.env.PW_CHANNEL || 'chrome',
	},
} );
