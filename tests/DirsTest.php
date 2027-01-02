<?php
/**
 * Blöcke anderer Plugins über den Filter «mlab_blocks_dirs».
 */

use PHPUnit\Framework\TestCase;

final class DirsTest extends TestCase {

	private array $filters;

	private string $tmp;

	protected function setUp(): void {
		$this->filters = $GLOBALS['mlab_blocks_test_filters'];
		$this->tmp     = sys_get_temp_dir() . '/mlab-dirs-' . uniqid();
		mkdir( $this->tmp );
	}

	protected function tearDown(): void {
		$GLOBALS['mlab_blocks_test_filters'] = $this->filters;
		$GLOBALS['mlab_blocks_test_assets']  = array();
		foreach ( glob( $this->tmp . '/*', GLOB_ONLYDIR ) as $dir ) {
			if ( is_file( $dir . '/block.json' ) ) {
				unlink( $dir . '/block.json' );
			}
			rmdir( $dir );
		}
		rmdir( $this->tmp );
	}

	private function folder( string $name, ?string $json ): string {
		$dir = $this->tmp . '/' . $name;
		mkdir( $dir );
		if ( null !== $json ) {
			file_put_contents( $dir . '/block.json', $json );
		}
		return $dir;
	}

	private function add( mixed ...$extra ): void {
		add_filter( 'mlab_blocks_dirs', static fn( array $dirs ): array => array_merge( $dirs, $extra ) );
	}

	/** Alle eigenen Ordner; ohne Theme-Support (wie hier) fehlt nur das Startbild. */
	private function own(): array {
		return array_values( array_diff( glob( MLAB_BLOCKS_DIR . 'blocks/*', GLOB_ONLYDIR ), array( MLAB_BLOCKS_DIR . 'blocks/startbild' ) ) );
	}

	public function test_without_filter_only_own_folders(): void {
		$this->assertSame( $this->own(), mlab_blocks_dirs() );
	}

	public function test_filter_adds_a_block_folder(): void {
		$dir = $this->folder( 'zeiten', '{"name":"mlab-betrieb/zeiten"}' );
		$this->add( $dir );

		$this->assertSame( array_merge( $this->own(), array( $dir ) ), mlab_blocks_dirs() );
	}

	public function test_folder_without_block_json_is_skipped(): void {
		$this->add( $this->folder( 'leer', null ), $this->tmp . '/gibt-es-nicht' );

		$this->assertSame( $this->own(), mlab_blocks_dirs() );
	}

	public function test_folder_with_invalid_json_is_skipped(): void {
		$this->add(
			$this->folder( 'kaputt', '{"name":"mlab-betrieb/kaputt",' ),
			$this->folder( 'zahl', '7' ),
			$this->folder( 'ohne-name', '{"title":"Ohne Name"}' ),
			$this->folder( 'name-liste', '{"name":["a"]}' ),
			$this->folder( 'name-falsch', '{"name":"Ohne Namensraum"}' )
		);

		$this->assertSame( $this->own(), mlab_blocks_dirs() );
	}

	public function test_non_strings_are_skipped(): void {
		$this->add( null, 12, array( 'x' ), new stdClass(), '' );

		$this->assertSame( $this->own(), mlab_blocks_dirs() );
	}

	public function test_filter_without_list_keeps_own_folders(): void {
		add_filter( 'mlab_blocks_dirs', static fn() => null );

		$this->assertSame( $this->own(), mlab_blocks_dirs() );
	}

	public function test_duplicates_are_removed(): void {
		$dir  = $this->folder( 'zeiten', '{"name":"mlab-betrieb/zeiten"}' );
		$copy = $this->folder( 'kopie', '{"name":"mlab-blocks/faq"}' );
		$this->add( $dir, $dir . '/', $this->own()[0], $copy );

		$this->assertSame( array_merge( $this->own(), array( $dir ) ), mlab_blocks_dirs() );
	}

	public function test_prepended_copy_does_not_replace_own_block(): void {
		$copy = $this->folder( 'kopie', '{"name":"mlab-blocks/faq"}' );
		add_filter( 'mlab_blocks_dirs', static fn( array $dirs ): array => array_merge( array( $copy ), $dirs ) );

		$this->assertSame( $this->own(), mlab_blocks_dirs() );
	}

	public function test_filter_cannot_remove_own_blocks(): void {
		$dir = $this->folder( 'zeiten', '{"name":"mlab-betrieb/zeiten"}' );
		add_filter( 'mlab_blocks_dirs', static fn(): array => array( $dir ) );

		$this->assertSame( array_merge( $this->own(), array( $dir ) ), mlab_blocks_dirs() );
	}

	public function test_editor_config_knows_added_blocks(): void {
		$this->add(
			$this->folder( 'zeiten', '{"name":"mlab-betrieb/zeiten","title":"Zeiten"}' ),
			$this->folder( 'schief', '{"name":"mlab-betrieb/schief","title":["a"],"mlab":"x"}' )
		);
		mlab_blocks_editor_config();

		$script = $GLOBALS['mlab_blocks_test_assets']['inline']['mlab-blocks-editor'];
		$config = json_decode( substr( $script, strlen( 'window.mlabBlocks = ' ), -1 ), true );
		$blocks = array_column( $config['blocks'], null, 'name' );

		$this->assertSame( 'Zeiten', $blocks['mlab-betrieb/zeiten']['title'] );
		$this->assertSame( '', $blocks['mlab-betrieb/schief']['title'] );
	}
}
