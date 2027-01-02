<?php
/**
 * Testdaten für die Browsertests, über «wp eval-file». Mehrfach ausführbar.
 */

require_once ABSPATH . 'wp-admin/includes/image.php';

switch_theme( 'theme' );

// Einfarbiges Bild mit der Nummer in der Farbe, lokal erzeugt.
$mlab_image = static function ( string $slug, string $alt, int $shade ): array {
	$found = get_page_by_path( $slug, OBJECT, 'attachment' );
	$id    = $found ? $found->ID : 0;
	if ( ! $id ) {
		$gd = imagecreatetruecolor( 1200, 800 );
		imagefill( $gd, 0, 0, imagecolorallocate( $gd, $shade, 90, 255 - $shade ) );
		ob_start();
		imagejpeg( $gd, null, 70 );
		$upload = wp_upload_bits( $slug . '.jpg', null, ob_get_clean() );
		$id     = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_name'      => $slug,
				'post_title'     => $slug,
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );

	return array(
		'id'  => $id,
		'url' => wp_get_attachment_url( $id ),
		'alt' => $alt,
	);
};

$mlab_page = static function ( string $slug, string $content ): void {
	$found = get_page_by_path( $slug );
	$data  = array(
		'ID'           => $found ? $found->ID : 0,
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $slug,
		'post_content' => $content,
	);
	wp_insert_post( wp_slash( $data ), true );
};

$mlab_block = static function ( string $name, array $attrs ): string {
	return get_comment_delimited_block_content( 'mlab-blocks/' . $name, $attrs, '' );
};

$mlab_a = $mlab_image( 'e2e-a', 'Erstes Bild', 20 );
$mlab_b = $mlab_image( 'e2e-b', 'Zweites Bild', 90 );
$mlab_c = $mlab_image( 'e2e-c', 'Drittes Bild', 160 );
$mlab_d = $mlab_image( 'e2e-d', 'Einzelbild', 230 );
$mlab_e = $mlab_image( 'e2e-e', '', 60 );
$mlab_f = $mlab_image( 'e2e-f', '', 130 );

$mlab_page(
	'e2e-galerie',
	$mlab_block(
		'galerie',
		array(
			'items' => array(
				array( 'image' => $mlab_a ),
				array( 'preset' => 'bg-party' ),
				array( 'image' => $mlab_b ),
				array( 'image' => $mlab_c ),
			),
		)
	)
	. $mlab_block( 'galerie', array( 'items' => array( array( 'image' => $mlab_d ) ) ) )
	. $mlab_block( 'galerie', array( 'items' => array( array( 'image' => $mlab_e ), array( 'image' => $mlab_f ) ) ) )
);

$mlab_page(
	'e2e-saison',
	$mlab_block(
		'seitenkopf',
		array(
			'title'  => 'Saison',
			'season' => true,
			'image'  => $mlab_a,
		)
	)
	. "\n<!-- wp:html -->\n<p data-s=\"sommer\">Nur im Sommer</p><p data-s=\"winter\">Nur im Winter</p>\n<!-- /wp:html -->"
);

$mlab_page( 'e2e-ohne', "<!-- wp:paragraph -->\n<p>Nur Text.</p>\n<!-- /wp:paragraph -->" );

// Galerie in einer synchronisierten Vorlage: im Seiteninhalt steht nur der Verweis.
$mlab_found   = get_page_by_path( 'e2e-vorlage', OBJECT, 'wp_block' );
$mlab_pattern = wp_insert_post(
	wp_slash(
		array(
			'ID'           => $mlab_found ? $mlab_found->ID : 0,
			'post_type'    => 'wp_block',
			'post_status'  => 'publish',
			'post_name'    => 'e2e-vorlage',
			'post_title'   => 'e2e-vorlage',
			'post_content' => $mlab_block( 'galerie', array( 'items' => array( array( 'image' => $mlab_d ) ) ) ),
		)
	)
);
$mlab_page( 'e2e-muster', '<!-- wp:block {"ref":' . $mlab_pattern . '} /-->' );

// Blöcke aus dem Testtheme, ohne Felder, neben einem eigenen mit Feldern.
$mlab_page(
	'e2e-fremd',
	'<!-- wp:mlab-e2e/zeiten /-->'
	. '<!-- wp:mlab-e2e/hinweis /-->'
	. '<!-- wp:mlab-e2e/rahmen --><!-- wp:paragraph --><p>Im Rahmen.</p><!-- /wp:paragraph --><!-- /wp:mlab-e2e/rahmen -->'
	. $mlab_block( 'fakten', array() )
);

$mlab_page(
	'e2e-startbild',
	$mlab_block(
		'startbild',
		array(
			'title'       => 'Willkommen',
			'text'        => 'Schön, dass du da bist.',
			'image'       => $mlab_a,
			'button_text' => 'Los',
			'button_link' => '/?pagename=e2e-ohne',
		)
	)
);

echo "Testdaten bereit.\n";
