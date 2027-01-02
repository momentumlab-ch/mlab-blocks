<?php
/**
 * Aktiviert genau einen Plugin-Stand («wp --skip-plugins eval-file aktiv.php <ordner>»).
 * Gibt die aktiven Plugins als JSON aus, darunter das bisherige debug.log, und leert dieses.
 */

update_option( 'active_plugins', array( $args[0] . '/mlab-blocks.php' ) );
echo wp_json_encode( get_option( 'active_plugins' ) ), "\n";

$sid_log = WP_CONTENT_DIR . '/debug.log';
if ( is_file( $sid_log ) ) {
	readfile( $sid_log );
	unlink( $sid_log );
}
