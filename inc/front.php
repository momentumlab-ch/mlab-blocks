<?php
/**
 * Skript und Stil für die Website: Galerie-Vergrösserung und Saison-Umschalter.
 *
 * @package MLab_Blocks
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'mlab_blocks_enqueue_front' );
add_filter( 'render_block_mlab-blocks/galerie', 'mlab_blocks_front_on_render' );
add_filter( 'render_block_mlab-blocks/seitenkopf', 'mlab_blocks_front_on_render' );

/**
 * Früher Weg: steht der Block im Inhalt der Seite, kommt der Stil schon in den Kopf.
 */
function mlab_blocks_enqueue_front(): void {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( has_block( 'mlab-blocks/galerie', $post ) || has_block( 'mlab-blocks/seitenkopf', $post ) ) {
		mlab_blocks_load_front();
	}
}

/**
 * Auffangweg beim Rendern: synchronisierte Vorlagen, Template-Teile, Widgets und Archive.
 * Die Vorschau im Editor (Admin, REST) braucht nichts davon.
 *
 * Ohne Typen: Ein anderer Filter kann vorher null liefern, um den Block auszublenden.
 *
 * @param string|null $html Ausgabe des Blocks, bleibt unverändert.
 * @return mixed
 */
function mlab_blocks_front_on_render( $html ) {
	if ( ! is_admin() && ! wp_is_serving_rest_request() ) {
		mlab_blocks_load_front();
	}

	return $html;
}

/**
 * Stil, Skript und Texte, einmal je Aufruf und nur neutral.
 * Ohne Unterstützung liefert das Theme dieses Verhalten selbst.
 */
function mlab_blocks_load_front(): void {
	if ( ! mlab_blocks_is_neutral() || wp_script_is( 'mlab-blocks-front', 'enqueued' ) ) {
		return;
	}

	wp_enqueue_style( 'mlab-blocks-front', MLAB_BLOCKS_URL . 'assets/css/front.css', array(), MLAB_BLOCKS_VERSION );
	wp_enqueue_script(
		'mlab-blocks-front',
		MLAB_BLOCKS_URL . 'assets/js/front.js',
		array(),
		MLAB_BLOCKS_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'mlab-blocks-front',
		'mlabBlocksFront',
		array(
			'gallery'  => __( 'Fotogalerie', 'mlab-blocks' ),
			'close'    => __( 'Galerie schliessen', 'mlab-blocks' ),
			'prev'     => __( 'Vorheriges Foto', 'mlab-blocks' ),
			'next'     => __( 'Nächstes Foto', 'mlab-blocks' ),
			/* translators: 1: Nummer des Fotos, 2: Anzahl Fotos */
			'position' => __( 'Foto %1$s von %2$s', 'mlab-blocks' ),
		)
	);
}
