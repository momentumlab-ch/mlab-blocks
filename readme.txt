=== MomentumLab Blocks ===
Contributors: momentumlab
Tags: blocks, page builder
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Seiten mit Blöcken pflegen. Jeder Block hat Felder für Bild, Titel, Text und Knopf, das Aussehen kommt aus dem Theme.

== Description ==

Die Blöcke stehen im Block-Einfüger unter «MomentumLab»:

* Startbild (nur mit Themes, die «mlab-blocks» unterstützen): grosses Bild mit Titel, Text und Knopf.
* Seitenkopf: Titel mit farbigem Teil, Einleitung, Stichworte, Knöpfe, Hintergrundbild. Darunter Platz für weitere Blöcke, z. B. ein Formular.
* Abschnitt: Rahmen (hell, dunkel oder farbig) mit Titel, darin beliebige Blöcke.
* Text mit Bild, Menükarte, Preisliste, Angebotskarten, Kachelraster, Häufige Fragen, Galerie, Kundenstimme, Kontakt, Anfrage-Band, Auswahl-Chips, Fakten, Passende Links, Knöpfe.

Ausgewählt zeigt ein Block seine Felder, sonst die Vorschau. Knöpfe können direkt zur Anfrage führen und dort das Angebot vorwählen; die Angebote kommen aus dem Feld «angebot» eines Formulars von MomentumLab Forms.

Der Umschalter Winter/Sommer im Seitenkopf zeigt oder blendet Elemente mit data-s="sommer" bzw. data-s="winter" aus. Ohne solche Elemente bewirkt er nichts.

Das Markup verwendet die Klassen des Themes. Themes können Hintergrundbilder über den Filter `mlab_blocks_background_presets` anbieten (Klasse => Bezeichnung).

Filter:

* `mlab_blocks_background_presets`: Bilder aus dem Design.
* `mlab_blocks_offers`: Angebote für die Vorauswahl.
* `mlab_blocks_request_url`: Adresse der Anfrage-Seite.
* `mlab_blocks_dirs`: Block-Ordner anderer Plugins (absolute Pfade mit `block.json`, `editorScript` «mlab-blocks-editor»).

== Installation ==

1. ZIP unter «Plugins › Installieren › Plugin hochladen» hochladen und aktivieren.
2. Eine Seite öffnen, auf + klicken und unter «MomentumLab» einen Block wählen.

Updates kommen aus den GitHub-Releases von momentumlab-ch/mlab-blocks.

== Changelog ==

= 1.3.0 =
* Für Websites mit dem Theme SID ändert sich nichts: Die Seiten sehen gleich aus wie bisher.
* Die Blöcke funktionieren neu auch mit anderen Themes. Damit ein Theme die neue Darstellung bekommt, muss es «mlab-blocks» ausdrücklich unterstützen.
* Für diese Themes bringt das Plugin eine eigene Bildvergrösserung für die Galerie und einen eigenen Saison-Umschalter mit.
* Für diese Themes werden die Bilder in Seitenkopf, Startbild, Text mit Bild und Galerie in der passenden Grösse geladen, je nach Bildschirm.
* Neuer Block «Startbild» für diese Themes: grosses Bild mit Titel, Text und Knopf.
* Andere Plugins können eigene Blöcke unter «MomentumLab» ergänzen.
* Die Suche nach Updates ist repariert: Es fehlten Dateien, dadurch konnte die Website beim Prüfen mit einem Fehler abbrechen.
* Websites mit 1.2.0 oder älter: Diese Version einmal von Hand als ZIP hochladen, danach laufen Updates wieder von selbst.

= 1.2.0 =
* Neuer Block «Google-Bewertungen»: die neuesten Bewertungen mit Sternen, Durchschnitt und Link «Alle Bewertungen auf Google». Einstellbar: Anzahl (3, 6, 9), nur ab 4 oder 5 Sternen, nur mit Text. Die Daten liefert MomentumLab Insights, sobald das Google-Unternehmensprofil verbunden ist (Filter mlab_blocks_reviews). Bis dahin sehen Besucher nichts, im Editor steht ein Hinweis. Kein Skript, nichts wird von Google geladen.

= 1.1.0 =
* Häufige Fragen: Die Fragen erscheinen für Google als FAQ (strukturierte Daten FAQPage), wenn MomentumLab SEO aktiv ist.

= 1.0.0 =
* Erste Version mit 16 Blöcken.
