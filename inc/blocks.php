<?php
/**
 * Registriert die Blöcke aus blocks/<name>/block.json und das gemeinsame Editor-Skript.
 *
 * @package MLab_Blocks
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'mlab_blocks_register', 9 );
add_filter( 'block_categories_all', 'mlab_blocks_category' );
add_action( 'enqueue_block_editor_assets', 'mlab_blocks_editor_config' );

/**
 * Ordner aller Blöcke: die eigenen, dann die anderer Plugins.
 * Übersprungen wird, was keine lesbare block.json mit gültigem Blocknamen hat;
 * bei doppeltem Blocknamen gilt der erste Ordner.
 *
 * @return list<string>
 */
function mlab_blocks_dirs(): array {
	$own = glob( MLAB_BLOCKS_DIR . 'blocks/*', GLOB_ONLYDIR );
	$own = is_array( $own ) ? $own : array();
	// Das Startbild gibt es nur in der neutralen Darstellung.
	if ( ! mlab_blocks_is_neutral() ) {
		$own = array_values( array_filter( $own, static fn( string $dir ): bool => 'startbild' !== basename( $dir ) ) );
	}

	/**
	 * Blöcke anderer Plugins. Anmelden vor «init» Priorität 9.
	 * Ordner kommen dazu; die eigenen Blöcke lassen sich nicht ersetzen oder entfernen.
	 *
	 * Jeder Ordner enthält eine block.json mit «name» (namensraum/block) und
	 * «editorScript»: «mlab-blocks-editor», dazu die Ausgabe («render»).
	 * Felder stehen in «mlab.fields»; ohne Felder zeigt der Editor nur die Vorschau.
	 *
	 * @param list<string> $own Absolute Ordner.
	 */
	$dirs = apply_filters( 'mlab_blocks_dirs', $own );

	$found = array();
	// Eigene zuerst: bei gleichem Blocknamen gewinnen sie.
	foreach ( array_merge( $own, is_array( $dirs ) ? $dirs : array() ) as $dir ) {
		$meta = mlab_blocks_meta( $dir );
		if ( $meta && ! isset( $found[ $meta['name'] ] ) ) {
			$found[ $meta['name'] ] = rtrim( $dir, '/\\' );
		}
	}

	return array_values( $found );
}

/**
 * Inhalt der block.json eines Ordners, sonst null.
 *
 * @param mixed $dir Ordner.
 * @return array<string, mixed>|null
 */
function mlab_blocks_meta( $dir ): ?array {
	if ( ! is_string( $dir ) || '' === $dir ) {
		return null;
	}
	$file = rtrim( $dir, '/\\' ) . '/block.json';
	if ( ! is_file( $file ) || ! is_readable( $file ) ) {
		return null;
	}
	// Nicht wp_json_file_decode(): das warnt bei ungültigem JSON.
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei, kein Abruf über das Netz.
	$meta = json_decode( (string) file_get_contents( $file ), true );
	$name = is_array( $meta ) ? ( $meta['name'] ?? null ) : null;

	return is_string( $name ) && preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $name ) ? $meta : null;
}

/**
 * Editor-Skript und -Stil zuerst, dann die Blöcke.
 */
function mlab_blocks_register(): void {
	wp_register_script(
		'mlab-blocks-editor',
		MLAB_BLOCKS_URL . 'assets/js/editor.js',
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'wp-data' ),
		MLAB_BLOCKS_VERSION,
		true
	);
	wp_register_style( 'mlab-blocks-editor', MLAB_BLOCKS_URL . 'assets/css/editor.css', array(), MLAB_BLOCKS_VERSION );
	wp_set_script_translations( 'mlab-blocks-editor', 'mlab-blocks', MLAB_BLOCKS_DIR . 'languages' );

	foreach ( mlab_blocks_dirs() as $dir ) {
		register_block_type( $dir );
	}
}

/**
 * Felder der Blöcke, Angebote und Bilder aus dem Design für das Editor-Skript.
 */
function mlab_blocks_editor_config(): void {
	$config = array();
	foreach ( mlab_blocks_dirs() as $dir ) {
		$meta = mlab_blocks_meta( $dir );
		if ( $meta ) {
			$config[] = array(
				'name'  => $meta['name'],
				'title' => is_string( $meta['title'] ?? null ) ? $meta['title'] : '',
			) + (array) ( $meta['mlab'] ?? array() );
		}
	}

	wp_add_inline_script(
		'mlab-blocks-editor',
		'window.mlabBlocks = ' . wp_json_encode(
			array(
				'blocks'  => $config,
				'offers'  => mlab_blocks_offers(),
				'presets' => mlab_blocks_presets(),
			)
		) . ';',
		'before'
	);
}

/**
 * Eigene Kategorie «MomentumLab» zuoberst im Block-Einfüger.
 *
 * @param array<int, array<string, mixed>> $categories Kategorien.
 * @return array<int, array<string, mixed>>
 */
function mlab_blocks_category( array $categories ): array {
	array_unshift(
		$categories,
		array(
			'slug'  => 'mlab-blocks',
			'title' => __( 'MomentumLab', 'mlab-blocks' ),
			'icon'  => null,
		)
	);

	return $categories;
}
