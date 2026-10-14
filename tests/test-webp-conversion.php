<?php
/**
 * WebP conversion tests (require a WebP-capable engine).
 *
 * @package Clean_WebP_Alt_Auditor
 */

/**
 * @covers CWAA_WebP_Converter
 */
class CWAA_Test_WebP_Conversion extends WP_UnitTestCase {

	/**
	 * Converter.
	 *
	 * @var CWAA_WebP_Converter
	 */
	private $converter;

	/**
	 * Capabilities.
	 *
	 * @var CWAA_Capabilities
	 */
	private $caps;

	public function set_up() {
		parent::set_up();
		$settings        = new CWAA_Settings();
		$this->caps      = new CWAA_Capabilities();
		$this->converter = new CWAA_WebP_Converter( $settings, $this->caps, new CWAA_Activity_Log() );
	}

	/**
	 * Create a temporary PNG with transparency and return its path.
	 *
	 * @return string
	 */
	private function make_png() {
		$im = imagecreatetruecolor( 80, 80 );
		imagesavealpha( $im, true );
		imagefill( $im, 0, 0, imagecolorallocatealpha( $im, 0, 0, 0, 127 ) );
		imagefilledrectangle( $im, 0, 0, 39, 39, imagecolorallocate( $im, 10, 120, 220 ) );
		$path = wp_tempnam( 'cwaa-test' ) . '.png';
		imagepng( $im, $path );
		return $path;
	}

	public function test_png_converts_to_valid_webp() {
		if ( ! $this->caps->can_convert() ) {
			$this->markTestSkipped( 'No WebP-capable engine available.' );
		}
		$png    = $this->make_png();
		$result = $this->converter->convert_file( $png );

		$this->assertIsArray( $result );
		$this->assertFileExists( $result['dest'] );

		$info = getimagesize( $result['dest'] );
		$this->assertSame( 'image/webp', $info['mime'] );

		// Original preserved.
		$this->assertFileExists( $png );

		@unlink( $png );
		@unlink( $result['dest'] );
	}

	public function test_invalid_file_is_rejected() {
		$bad = wp_tempnam( 'cwaa-bad' ) . '.jpg';
		file_put_contents( $bad, 'this is not an image' );
		$result = $this->converter->convert_file( $bad );
		$this->assertWPError( $result );
		@unlink( $bad );
	}

	public function test_original_preserved_on_attachment_convert() {
		if ( ! $this->caps->can_convert() ) {
			$this->markTestSkipped( 'No WebP-capable engine available.' );
		}
		$png = $this->make_png();
		$id  = $this->factory->attachment->create_upload_object( $png );
		$this->assertIsInt( $id );

		$source = get_attached_file( $id );
		$this->converter->convert_attachment( $id );

		$this->assertFileExists( $source, 'Original source file must remain after conversion.' );
		@unlink( $png );
	}
}
