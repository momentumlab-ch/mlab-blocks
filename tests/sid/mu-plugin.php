<?php
/**
 * Nur für den SID-Vergleich: meldet, welche Plugin-Dateien geladen sind, und liefert Test-Bewertungen.
 * Die Seite selbst bleibt unverändert.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'send_headers',
	static function (): void {
		if ( function_exists( 'mlab_blocks_render_galerie' ) ) {
			$file = ( new ReflectionFunction( 'mlab_blocks_render_galerie' ) )->getFileName();
			header( 'X-Mlab-Dir: ' . basename( dirname( $file, 2 ) ) );
		}
	}
);

// Keine Update-Abfragen bei GitHub: Die veröffentlichte Version bricht dabei ab (fehlende Bibliothek),
// und die Bildschirmfotos sollen nicht vom Netz abhängen.
add_filter(
	'pre_http_request',
	static fn( $pre, $args, $url ) => str_contains( (string) $url, 'github' ) ? new WP_Error( 'sid_offline', 'Im Vergleich abgeschaltet.' ) : $pre,
	10,
	3
);

add_filter(
	'mlab_blocks_reviews',
	static fn( $data ) => get_option( 'sid_test_reviews', $data )
);
