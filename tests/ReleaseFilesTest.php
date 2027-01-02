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

	// Packt wie release.yml, aber nur die von git verfolgten Dateien.
	public function test_release_archive_has_the_right_files(): void {
		$root = dirname( __DIR__ );
		$tar = $this->gnu_tar( $root );
		if ( null === $tar ) {
			$this->markTestSkipped( 'GNU tar fehlt. bsdtar liest .distignore anders als das tar im Release.' );
		}
		[ $code, $tracked ] = $this->run_in( $root, array( 'git', 'ls-files' ) );
		$this->assertSame( 0, $code );

		// Mit «./» wie bei «tar .», sonst greift «./vendor» in .distignore nicht gleich.
		$list = '';
		foreach ( explode( "\n", trim( $tracked ) ) as $file ) {
			$list .= './' . rtrim( $file, "\r" ) . "\n";
		}

		[ $code, $archive ] = $this->run_in( $root, array( $tar, '--exclude-from=.distignore', '-cf', '-', '-T', '-' ), $list );
		$this->assertSame( 0, $code );
		[ $code, $names ] = $this->run_in( $root, array( $tar, '-tf', '-' ), $archive );
		$this->assertSame( 0, $code );
		$names = preg_split( '/\r?\n/', trim( $names ) );

		foreach ( array( 'Parsedown', 'ParsedownModern', 'PucReadmeParser' ) as $class ) {
			$this->assertContains( "./lib/plugin-update-checker/vendor/$class.php", $names );
		}
		$this->assertSame(
			array(),
			array_values( preg_grep( '#^\./(tests/|\.momentumlab|\.github|composer\.json$|package\.json$)#', $names ) )
		);
	}

	// Unter Windows findet proc_open zuerst das bsdtar des Systems, darum auch bei Git suchen.
	private function gnu_tar( string $root ): ?string {
		$git = trim( $this->run_in( $root, array( 'git', '--exec-path' ) )[1] );
		foreach ( array( 'tar', $git . '/../../../usr/bin/tar.exe' ) as $tar ) {
			if ( str_contains( $this->run_in( $root, array( $tar, '--version' ) )[1], 'GNU tar' ) ) {
				return $tar;
			}
		}

		return null;
	}

	/**
	 * Programm ohne Shell, Ein- und Ausgabe über Dateien: läuft unter Windows und Linux gleich.
	 *
	 * @param string       $dir     Arbeitsordner.
	 * @param list<string> $command Programm und Argumente.
	 * @param string       $input   Eingabe.
	 * @return array{0: int, 1: string} Rückgabewert und Ausgabe.
	 */
	private function run_in( string $dir, array $command, string $input = '' ): array {
		$in  = tmpfile();
		$out = tmpfile();
		$err = tmpfile();
		fwrite( $in, $input );
		rewind( $in );

		// Fehlt das Programm, meldet proc_open eine Warnung.
		$process = @proc_open( $command, array( $in, $out, $err ), $pipes, $dir );
		if ( false === $process ) {
			return array( 127, '' );
		}
		$code = proc_close( $process );
		rewind( $out );

		return array( $code, (string) stream_get_contents( $out ) );
	}
}
