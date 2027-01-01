<?php
/**
 * Skript und Stil für die Website: Galerie-Vergrösserung und Saison-Umschalter.
 *
 * @package MLab_Blocks
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'mlab_blocks_enqueue_front' );

/**
 * Lädt die Dateien nur neutral und nur auf Seiten mit Galerie oder Seitenkopf.
 * Ohne Unterstützung liefert das Theme dieses Verhalten selbst.
 */
function mlab_blocks_enqueue_front(): void {
	if ( ! mlab_blocks_is_neutral() || ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! has_block( 'mlab-blocks/galerie', $post ) && ! has_block( 'mlab-blocks/seitenkopf', $post ) ) {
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
			'gallery' => __( 'Fotogalerie', 'mlab-blocks' ),
			'close'   => __( 'Galerie schliessen', 'mlab-blocks' ),
			'prev'    => __( 'Vorheriges Foto', 'mlab-blocks' ),
			'next'    => __( 'Nächstes Foto', 'mlab-blocks' ),
		)
	);
}
