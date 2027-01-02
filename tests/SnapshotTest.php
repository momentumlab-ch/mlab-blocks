<?php
/**
 * HTML-Stand aller Blöcke. Neu schreiben nur bei gewollter Änderung: UPDATE_SNAPSHOTS=1 composer test
 */

use PHPUnit\Framework\TestCase;

final class SnapshotTest extends TestCase {

	/** @return iterable<string, array{0: string, 1: array}> */
	public function fixtures(): iterable {
		foreach ( require __DIR__ . '/fixtures/blocks.php' as $name => $fixture ) {
			yield $name => array( $name, $fixture );
		}
	}

	/** @dataProvider fixtures */
	public function test_output_matches_snapshot( string $name, array $f ): void {
		mlab_blocks_test_set_support( false );
		mlab_blocks_test_set_env( $f['env'] ?? array() );
		$html = ( $f['fn'] )( $f['attrs'], $f['content'] );
		$file = __DIR__ . "/snapshots/$name.html";
		if ( getenv( 'UPDATE_SNAPSHOTS' ) ) {
			file_put_contents( $file, $html );
		}
		$this->assertStringEqualsFile( $file, $html );
	}
}
