<?php
/**
 * Die Update-Bibliothek über ihren eigenen Ladeweg, benutzt wie in GitHubApi.php und Api.php. Ohne Netz.
 */

use PHPUnit\Framework\TestCase;

final class UpdaterLibraryTest extends TestCase {

	protected function setUp(): void {
		require_once MLAB_BLOCKS_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';
	}

	public function test_release_text_is_converted(): void {
		$this->assertSame(
			"<h2>Neu</h2>\n<ul>\n<li>Ein <strong>Punkt</strong></li>\n</ul>",
			Parsedown::instance()->text( "## Neu\n\n- Ein **Punkt**" )
		);
	}

	public function test_readme_names_the_plugin_version(): void {
		$parser = new PucReadmeParser();
		$readme = $parser->parse_readme_contents( (string) file_get_contents( MLAB_BLOCKS_DIR . 'readme.txt' ) );
		preg_match( '/^ \* Version:\s+(\S+)/m', (string) file_get_contents( MLAB_BLOCKS_DIR . 'mlab-blocks.php' ), $version );

		$this->assertSame( $version[1], $readme['stable_tag'] );
		$this->assertStringContainsString( '<h4>' . $version[1] . '</h4>', $readme['sections']['changelog'] );
	}
}
