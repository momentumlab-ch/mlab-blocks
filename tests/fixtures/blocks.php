<?php
/**
 * Fixtures je Block: «voll» mit allen Feldern aus block.json, «leer» ohne Attribute,
 * dazu Varianten für Zweige, die sich gegenseitig ausschliessen.
 *
 * Optional «env»: post_id, reviews, editor, anfrage_page (siehe bootstrap.php).
 * Zeilenumbrüche nur als \n, damit das Auschecken unter Windows nichts ändert.
 *
 * @return array<string, array{fn: callable-string, attrs: array, content: string, env?: array}>
 */

$mlab_fx = static function ( string $block, array $attrs = array(), string $content = '', array $env = array() ): array {
	return array(
		'fn'      => 'mlab_blocks_render_' . str_replace( '-', '_', $block ),
		'attrs'   => $attrs,
		'content' => $content,
		'env'     => $env,
	);
};

// Sonderzeichen und Auszeichnung, damit das Escaping im Stand sichtbar ist.
$mlab_rich  = 'Mit <b>fett</b>, <em>kursiv</em>, <a href="https://site.test/a?x=1&y=2" style="color:red" onclick="x()">Link</a> & "Zeichen" <script>alert(1)</script>';
$mlab_plain = 'Bier & Brezel <b>"frisch"</b>';
$mlab_paras = "Erster Absatz mit <strong>fett</strong>.\nZweite Zeile.\n\nZweiter Absatz & <a href=\"/agb/\">Link</a>.";

$mlab_image    = array(
	'id'  => 11,
	'url' => 'https://site.test/wp-content/uploads/hof.jpg',
	'alt' => 'Alt aus dem Feld',
);
// Die Adresse aus der Mediathek (id) gewinnt über die gespeicherte.
$mlab_image_id = array(
	'id'  => 12,
	'url' => 'https://site.test/wp-content/uploads/alt.jpg',
);
$mlab_image_url = array( 'url' => 'https://cdn.site.test/foto 1.jpg?a=1&b=2' );

$mlab_head = array(
	'title'          => 'Feiern & "Festen" in',
	'highlight'      => 'Grindelwald <Tal>',
	'lead'           => $mlab_rich,
	'chips'          => array( 'Hochzeit', '', 'Firmenfest & Apéro' ),
	'button_text'    => 'Anfrage senden',
	'button_angebot' => 'Zelt & Bar',
	'button_link'    => 'https://site.test/formular/?a=1&b=2',
	'button2_text'   => 'Preise ansehen',
	'button2_link'   => '#mietliste',
	'badge'          => 'Neu ab <Dezember>',
	'crumb'          => 'Hochzeit',
	'image'          => $mlab_image,
	'preset'         => 'bg-beer',
	'subtle'         => true,
	'dark'           => true,
	'season'         => true,
	'season_winter'  => 'Winter & <Advent>',
	'season_summer'  => 'Sommer "draussen"',
);

$mlab_reviews = array(
	'rating'  => 4.8,
	'count'   => 1370,
	'url'     => 'https://www.google.com/maps?cid=1&hl=de',
	'reviews' => array(
		array(
			'name'   => 'Anna <A.>',
			'rating' => 5,
			'text'   => "Tolles Fest & super Service.\n\nGerne wieder.",
			'time'   => 1767225600,
		),
		array(
			'name'   => 'Beat',
			'rating' => 2,
			'text'   => 'Zu laut.',
			'time'   => 1767225600,
		),
		array(
			'name'   => 'Carla',
			'rating' => 4,
			'text'   => '',
			'time'   => 0,
		),
		array(
			'name'   => 'Dario',
			'rating' => 4,
			'text'   => str_repeat( 'sehr gut ', 40 ),
		),
		'kaputt',
		array(
			'name'   => 'Elena',
			'rating' => 5,
			'text'   => 'Wunderbar.',
			'time'   => 1751328000,
		),
		array(
			'name'   => 'Franz',
			'rating' => 5,
			'text'   => 'Vierte passende Bewertung.',
			'time'   => 1751328000,
		),
	),
);

$mlab_link_items = array(
	array(
		'text' => 'Mietliste & Preise',
		'url'  => '/mieten/?a=1&b=2',
	),
	array(
		'text' => '',
		'url'  => '',
	),
	array(
		'text' => 'Partys',
		'url'  => 'https://site.test/partys/',
	),
);

$mlab_steps = array(
	array(
		'title' => 'Anfragen <heute>',
		'text'  => 'Formular & Datum.',
	),
	array(
		'title' => '',
		'text'  => '',
	),
	array( 'title' => 'Feiern' ),
);

$mlab_band = array(
	'title'          => 'In drei Schritten <zum> Fest',
	'text'           => $mlab_rich,
	'button_text'    => 'Anfrage senden',
	'button_angebot' => 'Partyzelt',
	'button_link'    => '/anfrage/?von=band',
	'side'           => 'schritte',
	'steps'          => $mlab_steps,
	'links'          => $mlab_link_items,
);

$mlab_cards = array(
	array(
		'title'          => 'Brauerei <Führung>',
		'title_link'     => 'https://site.test/brauerei/?a=1&b=2',
		'text'           => $mlab_rich,
		'prices'         => "pro Person & <Tag> | CHF 50.– \"netto\" & <inkl.>\r\n\nGruppe | ab CHF 400.– | Zusatz\nauf Anfrage",
		'image'          => $mlab_image,
		'preset'         => 'bg-beer',
		'button_text'    => 'Anfragen',
		'button_angebot' => 'Führung & Bier',
		'more_text'      => 'Mehr erfahren',
		'more_link'      => '/brauerei/',
	),
	array(
		'title'       => 'Ohne zweiten Knopf',
		'preset'      => 'bg beer!',
		'button_text' => 'Anfragen',
	),
	array(
		'title' => 'Ohne Knopf',
		'image' => $mlab_image_url,
	),
	array(
		'title'     => 'Nur «Mehr erfahren»',
		'more_text' => 'Mehr erfahren',
		'image'     => array( 'id' => 999 ),
	),
	array(
		'title' => '',
		'text'  => '',
		'image' => array(),
	),
);

$mlab_tiles = array(
	array(
		'title' => 'Mieten <alles>',
		'bold'  => 'ab <CHF> 150.– & mehr',
		'text'  => 'Zelt & Bänke',
		'link'  => '/mieten/?a=1&b=2',
		'badge' => 'Neu & "frisch"',
		'image' => $mlab_image,
		'wide'  => true,
	),
	array(
		'title' => 'Ohne Bild',
		'link'  => 'https://site.test/partys/',
		'wide'  => false,
	),
	array(
		'title' => 'Bild nur mit Adresse',
		'image' => $mlab_image_url,
	),
	array(
		'title' => '',
		'wide'  => false,
	),
);

$mlab_photos = array(
	array(
		'image'  => $mlab_image,
		'preset' => 'bg-beer',
		'alt'    => 'Eigene "Beschreibung"',
		'format' => 'hoch',
	),
	array(
		'image'  => array( 'id' => 11 ),
		'format' => 'breit',
	),
	array(
		'preset' => 'bg-zelt',
		'format' => 'normal',
	),
	array( 'image' => $mlab_image_url ),
	array( 'image' => $mlab_image_id ),
	array( 'image' => array() ),
);

$mlab_menu = array(
	array(
		'group' => 'Vorspeisen & mehr',
		'title' => 'Salat <bunt>',
		'pax'   => 'ab 6 Pers. & <mehr>',
		'text'  => $mlab_rich,
	),
	array( 'title' => 'Brot' ),
	array(
		'group' => '',
		'title' => '',
	),
);

$mlab_rent = array(
	array(
		'title' => 'Festbank "gross"',
		'text'  => 'Holz & Stahl',
		'price' => 'CHF 12.– <netto>',
		'note'  => 'pro Tag & "Stück"',
	),
	array( 'title' => 'Zelt' ),
	array( 'title' => '' ),
);

$mlab_contacts = array(
	array(
		'label' => 'E-Mail',
		'value' => 'hallo@site.test',
		'link'  => 'mailto:hallo@site.test',
	),
	array(
		'label' => 'Telefon',
		'value' => '033 000 00 00',
		'link'  => 'tel:+41330000000',
	),
	array(
		'label' => 'Adresse <Hof>',
		'value' => 'Dorfstrasse 1 & 2',
	),
	array(
		'label' => 'Unerlaubt',
		'value' => 'x',
		'link'  => 'javascript:alert(1)',
	),
);

$mlab_facts = array(
	array(
		'bold' => 'CHF 95.– & <mehr>',
		'text' => 'pro <Person> & Tag',
	),
	array( 'bold' => '3 h' ),
	array( 'text' => 'nur Text' ),
);

$mlab_faq = array(
	array(
		'question' => 'Wie lange <vorher>?',
		'answer'   => $mlab_paras,
	),
	array( 'question' => 'Ohne Antwort?' ),
	array(
		'question' => '',
		'answer'   => '',
	),
);

return array(
	// Abschnitt.
	'abschnitt-voll'                => $mlab_fx(
		'abschnitt',
		array(
			'kicker'     => 'Mieten & Feiern',
			'title'      => 'Alles <für> dein Fest',
			'text'       => $mlab_rich,
			'background' => 'dunkel',
			'layout'     => 'zweispaltig',
			'no_top'     => true,
			'anchor_id'  => 'miet liste!',
		),
		"\n<p>Inhalt</p>\n"
	),
	'abschnitt-band-artikel'        => $mlab_fx(
		'abschnitt',
		array(
			'title'      => 'Nur Titel',
			'background' => 'band',
			'layout'     => 'artikel',
		),
		'<p>Inhalt</p>'
	),
	'abschnitt-leer'                => $mlab_fx( 'abschnitt' ),

	// Anfrage-Band.
	'anfrage-band-voll'             => $mlab_fx( 'anfrage-band', $mlab_band ),
	'anfrage-band-links'            => $mlab_fx( 'anfrage-band', array( 'side' => 'links', 'button_link' => '' ) + $mlab_band ),
	'anfrage-band-nichts'           => $mlab_fx( 'anfrage-band', array( 'side' => 'nichts', 'text' => '' ) + $mlab_band ),
	'anfrage-band-ohne-schritte'    => $mlab_fx( 'anfrage-band', array( 'steps' => array() ) + $mlab_band ),
	'anfrage-band-ohne-links'       => $mlab_fx(
		'anfrage-band',
		array(
			'side'  => 'links',
			'links' => array(),
		) + $mlab_band
	),
	'anfrage-band-leer'             => $mlab_fx( 'anfrage-band' ),

	// Angebotskarten.
	'angebotskarten-voll'           => $mlab_fx( 'angebotskarten', array( 'items' => $mlab_cards ) ),
	'angebotskarten-leer'           => $mlab_fx( 'angebotskarten' ),

	// Auswahl-Chips.
	'auswahl-voll'                  => $mlab_fx(
		'auswahl',
		array(
			'items' => array( 'Hochzeit', ' ', 'Geburtstag & <Taufe>' ),
			'label' => 'Typische "Anlässe"',
		)
	),
	'auswahl-leer'                  => $mlab_fx( 'auswahl' ),

	// Google-Bewertungen.
	'bewertungen-voll'              => $mlab_fx(
		'bewertungen',
		array(
			'kicker'     => 'Das sagen unsere Gäste',
			'title'      => 'Stimmen <von> Google',
			'count'      => '3',
			'min_rating' => '4',
			'with_text'  => true,
		),
		'',
		array( 'reviews' => $mlab_reviews )
	),
	'bewertungen-ohne-textpflicht'  => $mlab_fx(
		'bewertungen',
		array(
			'count'      => '9',
			'min_rating' => '1',
			'with_text'  => false,
		),
		'',
		array( 'reviews' => array( 'reviews' => $mlab_reviews['reviews'] ) )
	),
	'bewertungen-leer'              => $mlab_fx( 'bewertungen' ),
	'bewertungen-leer-mit-daten'    => $mlab_fx( 'bewertungen', array(), '', array( 'reviews' => $mlab_reviews ) ),
	'bewertungen-hinweis-editor'    => $mlab_fx( 'bewertungen', array(), '', array( 'editor' => true ) ),
	// Mehr als 9 verlangt (höchstens 9 erscheinen), Werte ausserhalb 0 bis 5.
	'bewertungen-ueber-grenzen'     => $mlab_fx(
		'bewertungen',
		array( 'count' => '12' ),
		'',
		array(
			'reviews' => array(
				'rating'  => 7.3,
				'count'   => 11,
				'reviews' => array_map(
					static fn( int $i ): array => array(
						'name'   => "Gast $i",
						'rating' => 1 === $i ? 9 : 5,
						'text'   => "Text $i",
					),
					range( 1, 11 )
				),
			),
		)
	),
	'bewertungen-unter-null'        => $mlab_fx(
		'bewertungen',
		array(),
		'',
		array(
			'reviews' => array(
				'rating'  => -2,
				'reviews' => array(
					array(
						'name'   => 'Gast',
						'rating' => 5,
						'text'   => 'Gut.',
					),
				),
			),
		)
	),

	// Fakten.
	'fakten-voll'                   => $mlab_fx(
		'fakten',
		array(
			'items' => $mlab_facts,
			'style' => 'farbig',
		)
	),
	'fakten-kaestchen'              => $mlab_fx(
		'fakten',
		array(
			'items' => $mlab_facts,
			'style' => 'kaestchen',
		)
	),
	'fakten-leer'                   => $mlab_fx( 'fakten' ),

	// Häufige Fragen.
	'faq-voll'                      => $mlab_fx( 'faq', array( 'items' => $mlab_faq ) ),
	'faq-leer'                      => $mlab_fx( 'faq' ),

	// Galerie.
	'galerie-voll'                  => $mlab_fx(
		'galerie',
		array(
			'items' => $mlab_photos,
			'style' => 'galerie',
		)
	),
	'galerie-streifen'              => $mlab_fx(
		'galerie',
		array(
			'items' => $mlab_photos,
			'style' => 'streifen',
		)
	),
	'galerie-leer'                  => $mlab_fx( 'galerie' ),

	// Kachelraster.
	'kacheln-voll'                  => $mlab_fx( 'kacheln', array( 'items' => $mlab_tiles ) ),
	'kacheln-leer'                  => $mlab_fx( 'kacheln' ),

	// Knöpfe.
	'knoepfe-voll'                  => $mlab_fx(
		'knoepfe',
		array(
			'button_text'    => 'Anfrage <senden>',
			'button_angebot' => 'Partyzelt',
			'button_link'    => 'https://site.test/x/?a=1&b=2',
			'button2_text'   => 'Mehr',
			'button2_link'   => '/mehr/',
		)
	),
	'knoepfe-angebot'               => $mlab_fx(
		'knoepfe',
		array(
			'button_text'    => 'Anfragen',
			'button_angebot' => 'Zelt & Bar',
		)
	),
	'knoepfe-anfrageseite'          => $mlab_fx( 'knoepfe', array( 'button_text' => 'Anfragen' ), '', array( 'anfrage_page' => true ) ),
	'knoepfe-nur-zweiter'           => $mlab_fx(
		'knoepfe',
		array(
			'button2_text' => 'Mehr',
			'button2_link' => '/mehr/',
		)
	),
	'knoepfe-leer'                  => $mlab_fx( 'knoepfe' ),

	// Kontakt.
	'kontakt-voll'                  => $mlab_fx( 'kontakt', array( 'items' => $mlab_contacts ) ),
	'kontakt-leer'                  => $mlab_fx( 'kontakt' ),

	// Passende Links.
	'links-voll'                    => $mlab_fx(
		'links',
		array(
			'kicker'  => 'Passt <dazu>',
			'items'   => $mlab_link_items,
			'spacing' => 'gross',
		)
	),
	'links-klein'                   => $mlab_fx(
		'links',
		array(
			'kicker'  => 'Passt dazu',
			'items'   => $mlab_link_items,
			'spacing' => 'klein',
		)
	),
	'links-leer'                    => $mlab_fx( 'links' ),

	// Menükarte.
	'menuekarte-voll'               => $mlab_fx(
		'menuekarte',
		array(
			'items'          => $mlab_menu,
			'button_text'    => 'Menü anfragen',
			'button_angebot' => 'Catering',
			'button_link'    => '/catering/',
		)
	),
	'menuekarte-angebot'            => $mlab_fx(
		'menuekarte',
		array(
			'items'          => $mlab_menu,
			'button_text'    => 'Menü anfragen',
			'button_angebot' => 'Catering & Bar',
		)
	),
	'menuekarte-leer'               => $mlab_fx( 'menuekarte' ),

	// Preisliste.
	'preisliste-voll'               => $mlab_fx(
		'preisliste',
		array(
			'items'   => $mlab_rent,
			'columns' => '3',
		)
	),
	'preisliste-zwei-spalten'       => $mlab_fx(
		'preisliste',
		array(
			'items'   => $mlab_rent,
			'columns' => '2',
		)
	),
	'preisliste-leer'               => $mlab_fx( 'preisliste' ),

	// Seitenkopf.
	'seitenkopf-voll'               => $mlab_fx( 'seitenkopf', $mlab_head, "\n<p>Formular</p>\n", array( 'post_id' => 3 ) ),
	'seitenkopf-hell'               => $mlab_fx(
		'seitenkopf',
		array(
			'dark'   => false,
			'subtle' => false,
		) + $mlab_head,
		'',
		array( 'post_id' => 3 )
	),
	'seitenkopf-design-bild'        => $mlab_fx(
		'seitenkopf',
		array(
			'title'          => 'Nur Titel',
			'preset'         => 'bg-beer',
			'button_text'    => 'Anfragen',
			'button_angebot' => 'Zelt & Bar',
		),
		'',
		array( 'post_id' => 1 )
	),
	'seitenkopf-design-bild-dezent' => $mlab_fx(
		'seitenkopf',
		array(
			'title'  => 'Nur Titel',
			'preset' => 'bg-beer',
			'subtle' => true,
		)
	),
	'seitenkopf-titel-der-seite'    => $mlab_fx(
		'seitenkopf',
		array(
			'image'  => $mlab_image_url,
			'subtle' => true,
		),
		'',
		array( 'post_id' => 3 )
	),
	'seitenkopf-nur-farbiger-teil'  => $mlab_fx(
		'seitenkopf',
		array(
			'highlight'    => 'Grindelwald',
			'subtle'       => true,
			'button2_text' => 'Mehr',
			'button2_link' => '/mehr/',
		),
		'',
		array( 'post_id' => 2 )
	),
	'seitenkopf-leer'               => $mlab_fx( 'seitenkopf' ),

	// Text mit Bild.
	'text-bild-voll'                => $mlab_fx(
		'text-bild',
		array(
			'kicker' => 'Über <uns>',
			'title'  => 'Hof & Brauerei',
			'points' => array(
				array(
					'title' => 'Eigenes "Bier"',
					'text'  => 'frisch <gezapft>',
				),
				array( 'title' => 'Nur fett' ),
				array(
					'title' => '',
					'text'  => '',
				),
			),
			'text'   => $mlab_paras,
			'image'  => $mlab_image,
			'preset' => 'bg-beer',
			'alt'    => 'Der "Hof"',
		)
	),
	'text-bild-design-bild'         => $mlab_fx(
		'text-bild',
		array(
			'title'  => 'Nur Titel',
			'preset' => 'bg-beer',
		)
	),
	'text-bild-alt-vom-bild'        => $mlab_fx( 'text-bild', array( 'image' => $mlab_image ) ),
	'text-bild-alt-aus-mediathek'   => $mlab_fx( 'text-bild', array( 'image' => array( 'id' => 11 ) ) ),
	'text-bild-bildadresse'         => $mlab_fx( 'text-bild', array( 'image' => $mlab_image_url ) ),
	'text-bild-leer'                => $mlab_fx( 'text-bild' ),

	// Kundenstimme.
	'zitat-voll'                    => $mlab_fx(
		'zitat',
		array(
			'quote'  => $mlab_paras,
			'name'   => $mlab_plain,
			'detail' => 'Hochzeit & <Apéro>, "Juni" 2026',
			'image'  => $mlab_image,
		)
	),
	'zitat-ohne-bild'               => $mlab_fx(
		'zitat',
		array(
			'quote' => 'Schön war es.',
			'name'  => 'Anna',
		)
	),
	'zitat-leer'                    => $mlab_fx( 'zitat' ),
);
