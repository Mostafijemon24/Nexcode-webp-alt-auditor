<?php
/**
 * Image validation tests.
 *
 * @package Clean_WebP_Alt_Auditor
 */

/**
 * @covers CWAA_Image_Validator
 */
class CWAA_Test_Image_Validation extends WP_UnitTestCase {

	/**
	 * Validator.
	 *
	 * @var CWAA_Image_Validator
	 */
	private $validator;

	public function set_up() {
		parent::set_up();
		$this->validator = new CWAA_Image_Validator( new CWAA_Settings() );
	}

	public function test_detects_real_mime_not_extension() {
		$path = wp_tempnam( 'cwaa' ) . '.png';
		// A JPEG payload with a .png extension.
		$im = imagecreatetruecolor( 10, 10 );
		imagejpeg( $im, $path );
		$this->assertSame( 'image/jpeg', $this->validator->detect_mime( $path ) );
		@unlink( $path );
	}

	public function test_rejects_non_image() {
		$path = wp_tempnam( 'cwaa' ) . '.jpg';
		file_put_contents( $path, 'nope' );
		$this->assertWPError( $this->validator->validate_source( $path ) );
		@unlink( $path );
	}

	public function test_rejects_oversized_dimensions() {
		$settings = new CWAA_Settings();
		update_option( CWAA_Settings::OPTION, array_merge( $settings->all(), array( 'max_dimension' => 8 ) ) );
		$validator = new CWAA_Image_Validator( new CWAA_Settings() );

		$path = wp_tempnam( 'cwaa' ) . '.png';
		$im   = imagecreatetruecolor( 64, 64 );
		imagepng( $im, $path );
		$result = $validator->validate_source( $path );
		$this->assertWPError( $result );
		$this->assertSame( 'cwaa_dimensions', $result->get_error_code() );
		@unlink( $path );
	}
}
