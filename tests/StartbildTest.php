<?php
/**
 * Block Startbild: nur mit add_theme_support( 'mlab-blocks' ).
 */

use PHPUnit\Framework\TestCase;

final class StartbildTest extends TestCase {

	protected function setUp(): void {
		mlab_blocks_test_set_support( true );
		mlab_blocks_test_set_env( array( 'post_id' => 2 ) );
	}

	protected function tearDown(): void {
		mlab_blocks_test_set_support( false );
		mlab_blocks_test_set_env( array() );
		$GLOBALS['mlab_blocks_test_assets'] = array();
	}

	/**
	 * Alle Felder ausgefüllt.
	 *
	 * @return array<string, mixed>
	 */
	private function attrs(): array {
		return array(
			'title'       => 'Willkommen',
			'text'        => 'Schön, dass du da bist.',
			'image'       => array( 'id' => 11 ),
			'button_text' => 'Los',
			'button_link' => '/los/',
		);
	}

	/**
	 * Blocknamen der Editor-Konfiguration.
	 *
	 * @return list<string>
	 */
	private function config_names(): array {
		mlab_blocks_editor_config();
		$script = $GLOBALS['mlab_blocks_test_assets']['inline']['mlab-blocks-editor'];
		$config = json_decode( substr( $script, strlen( 'window.mlabBlocks = ' ), -1 ), true );

		return array_column( $config['blocks'], 'name' );
	}

	/** @return list<string> */
	private function dir_names(): array {
		return array_map( 'basename', mlab_blocks_dirs() );
	}

	public function test_markup_has_image_title_text_and_button(): void {
		$html = mlab_blocks_render_startbild( $this->attrs() );

		$this->assertMatchesRegularExpression(
			'#^<section class="startbild"><img [^>]+><div class="startbild-text"><h1>Willkommen</h1><p>Schön, dass du da bist\.</p><a class="btn btn-go" href="/los/">Los</a></div></section>$#',
			$html
		);
	}

	public function test_title_text_and_button_are_escaped(): void {
		$html = mlab_blocks_render_startbild(
			array(
				'title'       => '<script>alert(1)</script>Titel',
				'text'        => '<script>alert(2)</script><strong>fett</strong>',
				'button_text' => '<script>alert(3)</script>',
				'button_link' => 'javascript:alert(4)',
			)
		);

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'javascript:', $html );
		$this->assertStringContainsString( '<h1>&lt;script&gt;alert(1)&lt;/script&gt;Titel</h1>', $html );
		$this->assertStringContainsString( '<strong>fett</strong>', $html );
		$this->assertStringContainsString( '>&lt;script&gt;alert(3)&lt;/script&gt;</a>', $html );
	}

	public function test_empty_title_uses_page_title(): void {
		$this->assertStringContainsString( '<h1>Feste &quot;draussen&quot;</h1>', mlab_blocks_render_startbild( array( 'title' => '  ' ) ) );
	}

	public function test_image_is_eager_content_with_alt(): void {
		$html = mlab_blocks_render_startbild( $this->attrs() );

		$this->assertStringContainsString( 'alt="Hof im Abendlicht"', $html );
		$this->assertStringContainsString( 'fetchpriority="high"', $html );
		$this->assertStringContainsString( 'sizes="100vw"', $html );
		$this->assertStringNotContainsString( 'loading="lazy"', $html );
		$this->assertStringNotContainsString( 'aria-hidden', $html );
	}

	public function test_without_image_there_is_no_img(): void {
		foreach ( array( array(), array( 'image' => array() ), array( 'image' => array( 'id' => 999 ) ) ) as $attrs ) {
			$html = mlab_blocks_render_startbild( $attrs );

			$this->assertStringStartsWith( '<section class="startbild ohne-bild"><div class="startbild-text">', $html );
			$this->assertStringNotContainsString( '<img', $html );
		}
	}

	public function test_empty_text_and_button_leave_no_elements(): void {
		$html = mlab_blocks_render_startbild(
			array(
				'title'       => 'A',
				'text'        => ' ',
				'button_text' => '',
				'button_link' => '/los/',
			)
		);

		$this->assertSame( '<section class="startbild ohne-bild"><div class="startbild-text"><h1>A</h1></div></section>', $html );
	}

	public function test_button_without_link_leads_to_request_page(): void {
		$html = mlab_blocks_render_startbild( array( 'button_text' => 'Anfragen' ) );

		$this->assertStringContainsString( '<a class="btn btn-go" href="/anfrage/">Anfragen</a>', $html );
	}

	public function test_wrong_attribute_types_cause_no_warnings(): void {
		$html = mlab_blocks_render_startbild(
			array(
				'title'       => array( 'x' ),
				'text'        => array( 'x' ),
				'image'       => array(
					'id'  => array( 11 ),
					'url' => array( 'x' ),
					'alt' => array( 'x' ),
				),
				'button_text' => array( 'x' ),
				'button_link' => array( 'x' ),
			)
		);
		$html .= mlab_blocks_render_startbild( array( 'image' => 'hof.jpg' ) );

		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( 'Array', $html );
		$this->assertStringNotContainsString( '<p>', $html );
		$this->assertStringNotContainsString( '<a ', $html );
	}

	public function test_block_exists_only_with_theme_support(): void {
		$this->assertContains( 'startbild', $this->dir_names() );
		$this->assertContains( 'mlab-blocks/startbild', $this->config_names() );

		mlab_blocks_test_set_support( false );

		$this->assertNotContains( 'startbild', $this->dir_names() );
		$this->assertNotContains( 'mlab-blocks/startbild', $this->config_names() );
	}

	public function test_all_own_folders_are_used_with_theme_support(): void {
		$this->assertSame( glob( MLAB_BLOCKS_DIR . 'blocks/*', GLOB_ONLYDIR ), mlab_blocks_dirs() );
	}
}
