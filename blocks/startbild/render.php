<?php
/**
 * Ausgabe des Blocks Startbild.
 *
 * @package MLab_Blocks
 *
 * @var array    $attributes Attribute.
 * @var string   $content    Inhalt der inneren Blöcke.
 * @var WP_Block $block      Block.
 */

defined( 'ABSPATH' ) || exit;

echo mlab_blocks_render_startbild( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- in der Funktion escaped.
