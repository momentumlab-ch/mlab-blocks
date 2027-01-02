<?php
/**
 * Minimales Theme für die Browsertests: meldet die neutrale Darstellung an.
 */

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'mlab-blocks' );
	}
);

// Blöcke wie von einem anderen Plugin.
add_filter(
	'mlab_blocks_dirs',
	static function ( array $dirs ): array {
		foreach ( array( 'zeiten', 'hinweis', 'rahmen' ) as $name ) {
			$dirs[] = get_theme_file_path( 'blocks/' . $name );
		}
		return $dirs;
	}
);
