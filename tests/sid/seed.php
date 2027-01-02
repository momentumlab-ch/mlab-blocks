<?php
/**
 * Testseiten für den SID-Vergleich, über «wp eval-file». Mehrfach ausführbar.
 * Gibt in der letzten Zeile die Liste der Seiten als JSON aus.
 */

require_once ABSPATH . 'wp-admin/includes/image.php';

switch_theme( 'sid-events' );
update_option( 'blogname', 'SID Events' );

// Bild mit Verlauf, Kreisen und Linien, damit auch kleine Unterschiede auffallen.
$sid_image = static function ( string $slug, string $alt, int $shade ): array {
	$found = get_page_by_path( $slug, OBJECT, 'attachment' );
	$id    = $found ? $found->ID : 0;
	if ( ! $id ) {
		$gd = imagecreatetruecolor( 1600, 1067 );
		for ( $x = 0; $x < 1600; $x += 8 ) {
			imagefilledrectangle( $gd, $x, 0, $x + 7, 1066, imagecolorallocate( $gd, $shade, (int) ( $x / 8 ), 255 - $shade ) );
		}
		for ( $i = 0; $i < 12; $i++ ) {
			imagefilledellipse( $gd, 100 + $i * 130, 200 + ( $i % 4 ) * 220, 180, 180, imagecolorallocate( $gd, 255 - $i * 18, 200, $shade ) );
			imageline( $gd, 0, $i * 90, 1599, 1066 - $i * 90, imagecolorallocate( $gd, 255, 255, 255 ) );
		}
		ob_start();
		imagejpeg( $gd, null, 80 );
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

$sid_a = $sid_image( 'sid-a', 'Festzelt am Abend', 30 );
$sid_b = $sid_image( 'sid-b', 'Bar mit Gästen', 120 );
$sid_c = $sid_image( 'sid-c', 'Bühne mit Licht', 210 );

// Bildfelder der Fixtures auf echte Medien umbiegen. Unbekannte Nummern bleiben (fehlendes Bild).
$sid_media = static function ( $value ) use ( &$sid_media, $sid_a, $sid_b, $sid_c ) {
	if ( ! is_array( $value ) ) {
		return $value;
	}
	if ( 11 === ( $value['id'] ?? null ) ) {
		return array( 'id' => $sid_a['id'] ) + array_merge( $value, array( 'url' => $sid_a['url'] ) );
	}
	if ( 12 === ( $value['id'] ?? null ) ) {
		return array_merge( $value, array( 'id' => $sid_b['id'] ) );
	}
	if ( isset( $value['url'] ) && str_starts_with( (string) $value['url'], 'https://cdn.site.test/' ) ) {
		return array( 'url' => $sid_c['url'] );
	}
	return array_map( $sid_media, $value );
};

$sid_block = static function ( string $name, array $attrs, string $inner = '' ): string {
	return get_comment_delimited_block_content( 'mlab-blocks/' . $name, $attrs, $inner );
};

$sid_html = static function ( string $html ): string {
	return "<!-- wp:html -->\n" . $html . "\n<!-- /wp:html -->";
};

$sid_pages = array();
$sid_page  = static function ( string $slug, string $content ) use ( &$sid_pages ): void {
	$found = get_page_by_path( $slug );
	$id    = wp_insert_post(
		wp_slash(
			array(
				'ID'           => $found ? $found->ID : 0,
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $slug,
				'post_content' => $content,
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	$sid_pages[] = $slug;
};

$sid_fixtures = require WP_PLUGIN_DIR . '/mlab-blocks/tests/fixtures/blocks.php';
update_option( 'sid_test_reviews', $mlab_reviews );

// Diese Blöcke stehen in der Praxis nicht in einem Abschnitt.
$sid_alone = array( 'seitenkopf', 'anfrage-band', 'abschnitt' );

$sid_wrap = static function ( string $name, string $block ) use ( $sid_alone, $sid_block ): string {
	if ( in_array( $name, $sid_alone, true ) ) {
		return $block;
	}
	$attrs = array( 'title' => 'Beispiel' );
	if ( 'text-bild' === $name ) {
		$attrs['layout'] = 'zweispaltig';
	}
	return $sid_block( 'abschnitt', $attrs, $block );
};

// Je Block die gefüllte Variante, dazu Zweige mit eigenem Aussehen.
$sid_keys = array( 'seitenkopf-hell', 'galerie-streifen', 'fakten-kaestchen', 'anfrage-band-links', 'links-klein', 'text-bild-design-bild', 'zitat-ohne-bild' );
foreach ( array_keys( $sid_fixtures ) as $sid_key ) {
	if ( str_ends_with( $sid_key, '-voll' ) || str_ends_with( $sid_key, '-leer' ) ) {
		$sid_keys[] = $sid_key;
	}
}

foreach ( $sid_keys as $sid_key ) {
	$sid_fixture = $sid_fixtures[ $sid_key ];
	$sid_name    = str_replace( '_', '-', substr( $sid_fixture['fn'], strlen( 'mlab_blocks_render_' ) ) );
	if ( 'startbild' === $sid_name ) {
		continue;
	}
	$sid_inner = trim( $sid_fixture['content'] );
	$sid_inner = '' === $sid_inner ? '' : "<!-- wp:paragraph -->\n" . $sid_inner . "\n<!-- /wp:paragraph -->";
	$sid_code  = $sid_block( $sid_name, $sid_media( $sid_fixture['attrs'] ), $sid_inner );
	// Leere Varianten nur, wenn sie etwas ausgeben.
	if ( str_ends_with( $sid_key, '-leer' ) && '' === trim( do_blocks( $sid_code ) ) ) {
		WP_CLI::log( 'ohne Ausgabe: ' . $sid_key );
		continue;
	}
	$sid_page( 'sid-' . $sid_key, $sid_wrap( $sid_name, $sid_code ) );
}

// Seiten für die Klicktests.
$sid_page(
	'sid-saison',
	$sid_block(
		'seitenkopf',
		array(
			'title'  => 'Saison',
			'season' => true,
			'image'  => $sid_a,
		)
	)
	. $sid_html( '<section class="sec"><div class="wrap"><p data-s="sommer">Nur im Sommer</p><p data-s="winter">Nur im Winter</p></div></section>' )
);

$sid_page(
	'sid-auswahl',
	$sid_block(
		'abschnitt',
		array( 'title' => 'Auswahl' ),
		$sid_block( 'auswahl', array( 'items' => array( 'Hochzeit', 'Geburtstag' ) ) )
		. $sid_block(
			'preisliste',
			array(
				'items' => array(
					array(
						'title' => 'Festbank',
						'price' => 'CHF 12.-',
					),
					array(
						'title' => 'Zelt',
						'price' => 'CHF 90.-',
					),
				),
			)
		)
		. $sid_block(
			'knoepfe',
			array(
				'button_text'    => 'Anfragen',
				'button_angebot' => 'Zelt',
			)
		)
	)
);

echo wp_json_encode( $sid_pages ), "\n";
