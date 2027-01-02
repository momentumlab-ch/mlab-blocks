<?php
/**
 * Neutrale Darstellung: echte Bilder statt Hintergrundbilder.
 */

use PHPUnit\Framework\TestCase;

final class ImageTest extends TestCase {

	private const STORED = 'https://site.test/wp-content/uploads/hof.jpg';

	protected function setUp(): void {
		mlab_blocks_test_set_support( true );
		mlab_blocks_test_set_env( array() );
	}

	protected function tearDown(): void {
		mlab_blocks_test_set_support( false );
	}

	/**
	 * Bildfeld wie aus dem Editor: ID und Adresse.
	 *
	 * @return array{id: int, url: string}
	 */
	private function stored_image(): array {
		return array(
			'id'  => 11,
			'url' => self::STORED,
		);
	}

	public function test_uses_attachment_image_when_id_exists(): void {
		$html = mlab_blocks_image_tag(
			array(
				'id'  => 11,
				'url' => self::STORED,
			)
		);

		$this->assertStringContainsString( 'srcset="', $html );
		$this->assertStringContainsString( 'src="https://site.test/wp-content/uploads/hof-1024x683.jpg"', $html );
		$this->assertStringContainsString( 'alt="Hof im Abendlicht"', $html );
		$this->assertStringContainsString( 'loading="lazy"', $html );
	}

	public function test_falls_back_to_stored_url_when_attachment_is_gone(): void {
		$html = mlab_blocks_image_tag(
			array(
				'id'  => 999,
				'url' => self::STORED,
				'alt' => 'Der "Hof"',
			)
		);

		$this->assertSame( '<img src="' . self::STORED . '" alt="Der &quot;Hof&quot;" loading="lazy">', $html );
	}

	public function test_returns_empty_string_without_image(): void {
		$this->assertSame( '', mlab_blocks_image_tag( null ) );
		$this->assertSame( '', mlab_blocks_image_tag( array() ) );
		$this->assertSame( '', mlab_blocks_image_tag( array( 'id' => 999 ) ) );
		$this->assertSame( '', mlab_blocks_image_tag( array( 'url' => 'javascript:alert(1)' ) ) );
	}

	public function test_explicit_attributes_win_and_empty_ones_are_skipped(): void {
		$html = mlab_blocks_image_tag(
			array(
				'url' => self::STORED,
				'alt' => 'Feld',
			),
			'large',
			array(
				'alt'     => '',
				'loading' => 'eager',
				'sizes'   => null,
				'title'   => false,
			)
		);

		$this->assertSame( '<img src="' . self::STORED . '" alt="" loading="eager">', $html );
	}

	public function test_neutral_header_has_eager_image(): void {
		foreach ( array( array( 'id' => 11 ), array( 'url' => self::STORED ) ) as $image ) {
			$html = mlab_blocks_render_seitenkopf(
				array(
					'title'  => 'A',
					'image'  => $image,
					'preset' => 'bg-beer',
				),
				''
			);

			$this->assertStringContainsString( '<span class="art" aria-hidden="true"><img ', $html );
			$this->assertStringContainsString( 'alt=""', $html );
			$this->assertStringContainsString( 'fetchpriority="high"', $html );
			$this->assertStringContainsString( 'sizes="100vw"', $html );
			$this->assertStringNotContainsString( 'loading="lazy"', $html );
			$this->assertStringNotContainsString( 'background-image', $html );
			$this->assertStringNotContainsString( 'bg-beer', $html );
		}
	}

	public function test_neutral_header_keeps_opacity_and_preset(): void {
		$subtle = mlab_blocks_render_seitenkopf(
			array(
				'title'  => 'A',
				'image'  => array( 'id' => 11 ),
				'subtle' => true,
			),
			''
		);
		$this->assertStringContainsString( '<span class="art" aria-hidden="true" style="opacity:.4"><img ', $subtle );

		$preset = mlab_blocks_render_seitenkopf(
			array(
				'title'  => 'A',
				'preset' => 'bg-beer',
			),
			''
		);
		$this->assertStringContainsString( '<span class="art bg-beer" aria-hidden="true"></span>', $preset );
		$this->assertStringNotContainsString( '<img', $preset );
	}

	public function test_neutral_text_image_uses_block_alt(): void {
		$html = mlab_blocks_render_text_bild(
			array(
				'image' => array( 'id' => 11 ),
				'alt'   => 'Eigener Text',
			)
		);

		$this->assertStringContainsString( '<figure class="photo"><img ', $html );
		$this->assertStringContainsString( 'alt="Eigener Text"', $html );
		$this->assertStringNotContainsString( 'role="img"', $html );
		$this->assertStringNotContainsString( 'aria-label', $html );
		$this->assertStringNotContainsString( 'background-image', $html );
	}

	public function test_neutral_gallery_button_contains_image_with_alt(): void {
		$html = mlab_blocks_render_galerie( array( 'items' => array( array( 'image' => $this->stored_image() ) ) ) );

		$this->assertStringContainsString( '<button type="button" class="g-item" aria-label="Foto vergrössern: Hof im Abendlicht"><img ', $html );
		$this->assertStringContainsString( 'alt="Hof im Abendlicht"', $html );
		$this->assertStringContainsString( 'srcset="', $html );
		$this->assertStringContainsString( '</button>', $html );
		$this->assertStringNotContainsString( 'background-image', $html );
	}

	public function test_neutral_strip_has_decorative_image(): void {
		$html = mlab_blocks_render_galerie(
			array(
				'style' => 'streifen',
				'items' => array( array( 'image' => $this->stored_image() ) ),
			)
		);

		$this->assertStringContainsString( '<li><img ', $html );
		$this->assertStringContainsString( 'alt=""', $html );
		$this->assertStringNotContainsString( 'background-image', $html );
	}

	public function test_neutral_gallery_skips_entries_without_photo(): void {
		foreach ( array( 'galerie', 'streifen' ) as $style ) {
			$html = mlab_blocks_render_galerie(
				array(
					'style' => $style,
					'items' => array(
						array( 'alt' => 'Nur Text' ),
						array( 'image' => $this->stored_image() ),
						array(
							'image'  => array(
								'id'  => 999,
								'url' => 'javascript:alert(1)',
							),
							'format' => 'hoch',
						),
					),
				)
			);

			$this->assertSame( 1, substr_count( $html, '<li' ), $style );
			$this->assertSame( 1, substr_count( $html, '<img' ), $style );
		}
	}

	public function test_neutral_gallery_preset_tile_is_not_a_button(): void {
		$html = mlab_blocks_render_galerie(
			array(
				'items' => array(
					array(
						'preset' => 'bg-zelt',
						'alt'    => 'Zelt',
						'format' => 'hoch',
					),
				),
			)
		);

		$this->assertSame( '<ul class="gallery"><li class="g-tall"><div class="g-item bg-zelt"></div></li></ul>', $html );
	}

	public function test_neutral_gallery_with_nothing_left_prints_nothing(): void {
		foreach ( array( 'galerie', 'streifen' ) as $style ) {
			foreach ( array( array(), array( array( 'alt' => 'Nur Text' ) ) ) as $items ) {
				$html = mlab_blocks_render_galerie(
					array(
						'style' => $style,
						'items' => $items,
					)
				);

				$this->assertSame( '', $html, $style );
			}
		}
	}

	public function test_field_labels_name_no_theme_details(): void {
		foreach ( glob( MLAB_BLOCKS_DIR . 'blocks/*/block.json' ) as $file ) {
			$meta = json_decode( (string) file_get_contents( $file ), true );
			foreach ( $meta['mlab']['fields'] ?? array() as $field ) {
				$this->assertDoesNotMatchRegularExpression( '/Equalizer|Partys/', $field['label'] ?? '', $file );
			}
		}
	}

	public function test_neutral_blocks_without_image_print_no_image(): void {
		$items = array( array( 'preset' => 'bg-zelt' ) );
		$html  = mlab_blocks_render_seitenkopf( array( 'title' => 'A' ), '' )
			. mlab_blocks_render_text_bild( array( 'image' => array( 'id' => 999 ) ) )
			. mlab_blocks_render_galerie( array( 'items' => $items ) )
			. mlab_blocks_render_galerie(
				array(
					'style' => 'streifen',
					'items' => $items,
				)
			);

		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( 'style=', $html );
		$this->assertStringContainsString( 'class="g-item bg-zelt"', $html );
		$this->assertStringContainsString( '<li class="bg-zelt"></li>', $html );
	}
}
