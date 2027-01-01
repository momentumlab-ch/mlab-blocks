<?php
/**
 * Skript und Stil für die Website: nur neutral und nur mit Galerie oder Seitenkopf.
 */

use PHPUnit\Framework\TestCase;

final class FrontTest extends TestCase {

	private const GALERIE = '<!-- wp:mlab-blocks/galerie {"style":"galerie"} /-->';

	protected function setUp(): void {
		mlab_blocks_test_set_support( true );
		mlab_blocks_test_set_env( array( 'content' => self::GALERIE ) );
		$GLOBALS['mlab_blocks_test_assets'] = array();
	}

	protected function tearDown(): void {
		mlab_blocks_test_set_support( false );
		mlab_blocks_test_set_env( array() );
	}

	public function test_nothing_is_enqueued_without_support(): void {
		mlab_blocks_test_set_support( false );
		mlab_blocks_enqueue_front();
		$this->assertSame( array(), $GLOBALS['mlab_blocks_test_assets'] );
	}

	public function test_front_is_enqueued_with_gallery(): void {
		mlab_blocks_enqueue_front();
		$assets = $GLOBALS['mlab_blocks_test_assets'];

		$this->assertStringEndsWith( 'assets/css/front.css', $assets['style']['mlab-blocks-front'][0] );
		$this->assertStringEndsWith( 'assets/js/front.js', $assets['script']['mlab-blocks-front'][0] );
		$this->assertSame(
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			),
			$assets['script']['mlab-blocks-front'][3]
		);
		$this->assertSame(
			array( 'gallery', 'close', 'prev', 'next' ),
			array_keys( $assets['l10n']['mlabBlocksFront'] )
		);
	}

	public function test_front_is_enqueued_with_page_header(): void {
		mlab_blocks_test_set_env( array( 'content' => '<!-- wp:mlab-blocks/seitenkopf {"title":"A"} /-->' ) );
		mlab_blocks_enqueue_front();
		$this->assertArrayHasKey( 'mlab-blocks-front', $GLOBALS['mlab_blocks_test_assets']['script'] );
	}

	public function test_nothing_is_enqueued_without_these_blocks(): void {
		mlab_blocks_test_set_env( array( 'content' => '<!-- wp:mlab-blocks/faq {"title":"A"} /-->' ) );
		mlab_blocks_enqueue_front();
		$this->assertSame( array(), $GLOBALS['mlab_blocks_test_assets'] );
	}

	public function test_nothing_is_enqueued_on_archives(): void {
		mlab_blocks_test_set_env(
			array(
				'content'  => self::GALERIE,
				'singular' => false,
			)
		);
		mlab_blocks_enqueue_front();
		$this->assertSame( array(), $GLOBALS['mlab_blocks_test_assets'] );
	}
}
