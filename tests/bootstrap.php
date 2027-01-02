<?php
/**
 * Tests ohne WordPress: kleine Nachbauten der verwendeten Funktionen.
 * Was die Ausgabe prägt (Escaping, Absätze, Bildadressen), verhält sich wie in WordPress.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MLAB_BLOCKS_DIR', dirname( __DIR__ ) . '/' );
define( 'MLAB_BLOCKS_URL', 'https://site.test/wp-content/plugins/mlab-blocks/' );
define( 'MLAB_BLOCKS_VERSION', '0.0.0' );
// Nur zusammen mit dem Recht «edit_posts» sichtbar, siehe current_user_can().
define( 'REST_REQUEST', true );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

$GLOBALS['mlab_blocks_test_filters'] = array();
$GLOBALS['mlab_blocks_test_support'] = false;
$GLOBALS['mlab_blocks_test_env']     = array();

// Mediathek: Adresse je Grösse und Alternativtext.
$GLOBALS['mlab_blocks_test_attachments'] = array(
	11 => array(
		'large'     => 'https://site.test/wp-content/uploads/hof-1024x683.jpg',
		'thumbnail' => 'https://site.test/wp-content/uploads/hof-150x150.jpg?v=1&s=2',
		'alt'       => 'Hof im Abendlicht',
	),
	12 => array(
		'large'     => 'https://site.test/wp-content/uploads/zelt & bar.jpg',
		'thumbnail' => 'https://site.test/wp-content/uploads/zelt-150x150.jpg',
		'alt'       => '',
	),
);

// Seitenbaum: 3 liegt unter 2, 2 unter 1.
$GLOBALS['mlab_blocks_test_posts'] = array(
	1 => array(
		'title'   => 'Angebot <em>&amp;</em> Preise',
		'parent'  => 0,
		'content' => '<!-- wp:mlab-blocks/seitenkopf {"crumb":"Angebot"} /-->',
		'url'     => 'https://site.test/angebot/?lang=de&v=2',
	),
	2 => array(
		'title'   => 'Feste "draussen"',
		'parent'  => 1,
		'content' => '',
		'url'     => 'https://site.test/angebot/feste/',
	),
	3 => array(
		'title'   => 'Hochzeit & Apéro',
		'parent'  => 2,
		'content' => '',
		'url'     => 'https://site.test/angebot/feste/hochzeit/',
	),
);

/**
 * Schaltet add_theme_support( 'mlab-blocks' ) für die Tests um.
 */
function mlab_blocks_test_set_support( bool $on ): void {
	$GLOBALS['mlab_blocks_test_support'] = $on;
}

/**
 * Umgebung einer Fixture: post_id, reviews, editor, anfrage_page.
 *
 * @param array<string, mixed> $env Umgebung.
 */
function mlab_blocks_test_set_env( array $env ): void {
	$GLOBALS['mlab_blocks_test_env'] = $env;
}

function current_theme_supports( $feature ) {
	return 'mlab-blocks' === $feature && $GLOBALS['mlab_blocks_test_support'];
}

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['mlab_blocks_test_filters'][ $hook ][] = array( $callback, $args );
	return true;
}

function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $hook, $callback, $priority, $args );
}

function apply_filters( $hook, $value, ...$rest ) {
	foreach ( $GLOBALS['mlab_blocks_test_filters'][ $hook ] ?? array() as [ $callback, $args ] ) {
		$value = $callback( ...array_slice( array_merge( array( $value ), $rest ), 0, $args ) );
	}
	return $value;
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_HTML401, 'UTF-8', false );
}

function esc_attr( $text ) {
	return esc_html( $text );
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function esc_attr__( $text, $domain = 'default' ) {
	return esc_attr( $text );
}

function esc_url_raw( $url, $protocols = null ) {
	$url = str_replace( ' ', '%20', trim( (string) $url ) );
	$url = (string) preg_replace( '|[^a-z0-9\-~+_.?#=!&;,/:%@$\|*\'()\[\]\x80-\xff]|i', '', $url );
	if ( '' === $url ) {
		return '';
	}
	if ( preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $url, $scheme ) ) {
		$protocols = $protocols ?? array( 'http', 'https', 'mailto', 'tel' );
		return in_array( strtolower( $scheme[1] ), $protocols, true ) ? $url : '';
	}
	// Ohne Schema und nicht relativ: WordPress stellt «http://» voran.
	return in_array( $url[0], array( '/', '#', '?' ), true ) ? $url : 'http://' . $url;
}

function esc_url( $url, $protocols = null ) {
	$url = esc_url_raw( $url, $protocols );
	$url = (string) preg_replace( '/&(?!#\d+;|[a-z]{2,8};)/i', '&#038;', $url );
	return str_replace( array( '&amp;', "'" ), array( '&#038;', '&#039;' ), $url );
}

function wp_kses( $text, $allowed ) {
	// Wie WordPress: einzelne «&» zuerst im ganzen Text, auch in Attributen.
	$text  = (string) preg_replace( '/&(?!#\d+;|#x[0-9a-f]+;|[a-z][a-z0-9]*;)/i', '&amp;', (string) $text );
	$parts = preg_split( '/(<[^<>]*>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$html  = '';
	foreach ( $parts as $i => $part ) {
		if ( 0 === $i % 2 ) {
			$html .= str_replace( array( '<', '>' ), array( '&lt;', '&gt;' ), $part );
			continue;
		}
		if ( ! preg_match( '#^<\s*(/?)\s*([a-z][a-z0-9]*)(.*?)(/?)>$#is', $part, $tag ) ) {
			continue;
		}
		$name = strtolower( $tag[2] );
		if ( ! isset( $allowed[ $name ] ) ) {
			continue;
		}
		if ( '/' === $tag[1] ) {
			$html .= "</$name>";
			continue;
		}
		$attrs = '';
		preg_match_all( '/([a-z\-]+)\s*=\s*("[^"]*"|\'[^\']*\')/i', $tag[3], $found, PREG_SET_ORDER );
		foreach ( $found as $attr ) {
			$key = strtolower( $attr[1] );
			if ( ! isset( $allowed[ $name ][ $key ] ) ) {
				continue;
			}
			$value = substr( $attr[2], 1, -1 );
			if ( 'href' === $key ) {
				$value = esc_url_raw( $value );
			}
			$attrs .= ' ' . $key . '="' . $value . '"';
		}
		$html .= '<' . $name . $attrs . ( 'br' === $name ? ' /' : '' ) . '>';
	}
	return $html;
}

function wp_kses_post( $text ) {
	$common = array(
		'class' => true,
		'style' => true,
	);
	$tags   = array_fill_keys( array( 'b', 'strong', 'em', 'i', 'br', 'p', 'ul', 'ol', 'li', 'span', 'h2', 'h3', 'blockquote' ), $common );

	$tags['a'] = $common + array(
		'href'   => true,
		'title'  => true,
		'target' => true,
		'rel'    => true,
	);

	return wp_kses( $text, $tags );
}

function wpautop( $text ) {
	$text = trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $text ) );
	if ( '' === $text ) {
		return '';
	}
	$html = '';
	foreach ( preg_split( '/\n\s*\n/', $text ) as $part ) {
		$part = trim( $part );
		if ( preg_match( '#^<(p|ul|ol|h[1-6]|blockquote)\b#i', $part ) ) {
			$html .= $part . "\n";
			continue;
		}
		$html .= '<p>' . preg_replace( '#(?<!<br />)\n#', "<br />\n", $part ) . "</p>\n";
	}
	return $html;
}

// Nur für den Readme-Leser der Update-Bibliothek; unsere readme.txt hat keine offenen Tags.
function balanceTags( $text ) {
	return $text;
}

function wp_strip_all_tags( $text ) {
	$text = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\1>@si', '', (string) $text );
	return trim( strip_tags( $text ) );
}

function wp_trim_words( $text, $num_words = 55, $more = null ) {
	$words = preg_split( "/[\n\r\t ]+/", wp_strip_all_tags( $text ), -1, PREG_SPLIT_NO_EMPTY );
	if ( count( $words ) > $num_words ) {
		return implode( ' ', array_slice( $words, 0, $num_words ) ) . ( $more ?? '&hellip;' );
	}
	return implode( ' ', $words );
}

function sanitize_html_class( $class_name ) {
	$class_name = (string) preg_replace( '/%[a-fA-F0-9][a-fA-F0-9]/', '', (string) $class_name );
	return (string) preg_replace( '/[^A-Za-z0-9_-]/', '', $class_name );
}

function number_format_i18n( $number, $decimals = 0 ) {
	return number_format( (float) $number, $decimals, '.', '’' );
}

function wp_date( $format, $timestamp ) {
	return gmdate( $format, $timestamp );
}

function home_url( $path = '' ) {
	return 'https://site.test' . $path;
}

function wp_make_link_relative( $link ) {
	return (string) preg_replace( '|^(https?:)?//[^/]+(/?.*)|i', '$2', (string) $link );
}

function wp_get_attachment_image_url( $id, $size = 'thumbnail' ) {
	return $GLOBALS['mlab_blocks_test_attachments'][ $id ][ $size ] ?? false;
}

// Wie WordPress: <img> mit Massen und srcset, '' bei unbekannter ID; «lazy» ausser bei hoher Priorität.
function wp_get_attachment_image( $id, $size = 'thumbnail', $icon = false, $attr = '' ) {
	$file = $GLOBALS['mlab_blocks_test_attachments'][ $id ] ?? null;
	if ( null === $file ) {
		return '';
	}
	$sizes             = array(
		'thumbnail' => array( 150, 150 ),
		'large'     => array( 1024, 683 ),
		'full'      => array( 2048, 1365 ),
	);
	[ $width, $height ] = $sizes[ $size ] ?? $sizes['large'];

	$attr = array_merge(
		array(
			'src'    => $file[ $size ] ?? $file['large'],
			'class'  => "attachment-$size size-$size",
			'alt'    => $file['alt'],
			'srcset' => $file['large'] . ' 1024w, ' . $file['thumbnail'] . ' 150w',
			'sizes'  => "(max-width: {$width}px) 100vw, {$width}px",
		),
		(array) $attr
	);
	if ( ! array_key_exists( 'loading', $attr ) && 'high' !== ( $attr['fetchpriority'] ?? '' ) ) {
		$attr['loading'] = 'lazy';
	}
	if ( empty( $attr['loading'] ) ) {
		unset( $attr['loading'] );
	}

	$html = '<img width="' . $width . '" height="' . $height . '"';
	foreach ( $attr as $name => $value ) {
		$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
	}

	return $html . ' />';
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	return '_wp_attachment_image_alt' === $key ? ( $GLOBALS['mlab_blocks_test_attachments'][ $post_id ]['alt'] ?? '' ) : '';
}

function get_posts( $args = array() ) {
	return array();
}

function get_page_by_path( $path ) {
	return 'anfrage' === $path && ! empty( $GLOBALS['mlab_blocks_test_env']['anfrage_page'] ) ? (object) array( 'ID' => 99 ) : null;
}

function get_permalink( $post = 0 ) {
	if ( is_object( $post ) ) {
		return 'https://site.test/kontakt/anfrage-formular/';
	}
	return $GLOBALS['mlab_blocks_test_posts'][ $post ]['url'] ?? false;
}

function get_the_ID() {
	return $GLOBALS['mlab_blocks_test_env']['post_id'] ?? false;
}

function get_the_title( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : (int) get_the_ID();
	return $GLOBALS['mlab_blocks_test_posts'][ $post_id ]['title'] ?? '';
}

function get_post_field( $field, $post_id ) {
	return $GLOBALS['mlab_blocks_test_posts'][ $post_id ][ $field ] ?? '';
}

function get_post_ancestors( $post_id ) {
	$ancestors = array();
	while ( ! empty( $GLOBALS['mlab_blocks_test_posts'][ $post_id ]['parent'] ) ) {
		$post_id     = $GLOBALS['mlab_blocks_test_posts'][ $post_id ]['parent'];
		$ancestors[] = $post_id;
	}
	return $ancestors;
}

// Nur selbstschliessende Blöcke mit Attributen, mehr brauchen die Tests nicht.
function parse_blocks( $content ) {
	preg_match_all( '#<!-- wp:([a-z0-9\-/]+) (\{.*?\}) /-->#s', (string) $content, $found, PREG_SET_ORDER );
	return array_map(
		static fn( $block ) => array(
			'blockName'   => $block[1],
			'attrs'       => (array) json_decode( $block[2], true ),
			'innerBlocks' => array(),
		),
		$found
	);
}

function is_singular() {
	return $GLOBALS['mlab_blocks_test_env']['singular'] ?? true;
}

// Seite der aktuellen Anfrage: Inhalt aus der Umgebung.
function get_queried_object() {
	return (object) array( 'post_content' => $GLOBALS['mlab_blocks_test_env']['content'] ?? '' );
}

function has_block( $block_name, $post = null ) {
	return str_contains( $post->post_content, '<!-- wp:' . $block_name . ' ' );
}

function wp_enqueue_style( $handle, ...$args ) {
	$GLOBALS['mlab_blocks_test_assets']['style'][ $handle ] = $args;
}

function wp_enqueue_script( $handle, ...$args ) {
	$GLOBALS['mlab_blocks_test_assets']['script'][ $handle ] = $args;
}

function wp_add_inline_script( $handle, $data, $position = 'after' ) {
	$GLOBALS['mlab_blocks_test_assets']['inline'][ $handle ] = $data;
}

function wp_json_encode( $data ) {
	return json_encode( $data );
}

function wp_localize_script( $handle, $name, $data ) {
	$GLOBALS['mlab_blocks_test_assets']['l10n'][ $name ] = $data;
	// Jeder Aufruf gibt die Texte in WordPress ein weiteres Mal aus.
	$GLOBALS['mlab_blocks_test_assets']['l10n_calls'][] = $name;
}

function wp_script_is( $handle, $status = 'enqueued' ) {
	return isset( $GLOBALS['mlab_blocks_test_assets']['script'][ $handle ] );
}

function is_admin() {
	return $GLOBALS['mlab_blocks_test_env']['admin'] ?? false;
}

function wp_is_serving_rest_request() {
	return $GLOBALS['mlab_blocks_test_env']['rest'] ?? false;
}

function current_user_can( $capability ) {
	return 'edit_posts' === $capability && ! empty( $GLOBALS['mlab_blocks_test_env']['editor'] );
}

add_filter( 'mlab_blocks_reviews', static fn( $data ) => $GLOBALS['mlab_blocks_test_env']['reviews'] ?? $data );

require_once MLAB_BLOCKS_DIR . 'inc/helpers.php';
require_once MLAB_BLOCKS_DIR . 'inc/render.php';
require_once MLAB_BLOCKS_DIR . 'inc/blocks.php';
require_once MLAB_BLOCKS_DIR . 'inc/schema.php';
require_once MLAB_BLOCKS_DIR . 'inc/front.php';
