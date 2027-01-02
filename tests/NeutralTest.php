<?php
/**
 * Neutrale Darstellung: Schalter und Farben ohne Bindung an ein Theme.
 */

use PHPUnit\Framework\TestCase;

final class NeutralTest extends TestCase {

	protected function setUp(): void {
		mlab_blocks_test_set_support( false );
		mlab_blocks_test_set_env( array() );
	}

	protected function tearDown(): void {
		mlab_blocks_test_set_support( false );
	}

	public function test_switch_follows_theme_support(): void {
		$this->assertFalse( mlab_blocks_is_neutral() );
		mlab_blocks_test_set_support( true );
		$this->assertTrue( mlab_blocks_is_neutral() );
	}

	public function test_colors_fall_back_to_sid_values(): void {
		$html = mlab_blocks_render_seitenkopf( array( 'title' => 'A', 'badge' => 'Neu' ), '' );
		$this->assertStringContainsString( 'background:var(--mlab-akzent,var(--aperol));color:var(--mlab-akzent-text,var(--tinte))', $html );
	}

	public function test_equalizer_only_without_support(): void {
		$this->assertStringContainsString( 'mini-eq', mlab_blocks_render_seitenkopf( array( 'title' => 'A' ), '' ) );
		mlab_blocks_test_set_support( true );
		$this->assertStringNotContainsString( 'mini-eq', mlab_blocks_render_seitenkopf( array( 'title' => 'A' ), '' ) );
	}

	public function test_no_sid_wording_in_editor_labels(): void {
		foreach ( glob( dirname( __DIR__ ) . '/blocks/*/block.json' ) as $f ) {
			$this->assertStringNotContainsString( 'Orange', (string) file_get_contents( $f ), $f );
		}
	}
}
