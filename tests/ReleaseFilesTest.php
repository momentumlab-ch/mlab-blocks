<?php
/**
 * Dateien, die im Release nicht fehlen dürfen.
 */

use PHPUnit\Framework\TestCase;

final class ReleaseFilesTest extends TestCase {

	public function test_updater_library_files_are_tracked(): void {
		$files = array(
			'lib/plugin-update-checker/vendor/Parsedown.php',
			'lib/plugin-update-checker/vendor/ParsedownModern.php',
			'lib/plugin-update-checker/vendor/PucReadmeParser.php',
		);
		$tracked = array();
		exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' ls-files -- lib/plugin-update-checker/vendor', $tracked );

		$this->assertSame( array(), array_values( array_diff( $files, $tracked ) ) );
	}
}
