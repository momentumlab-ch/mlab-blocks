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
