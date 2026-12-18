<?php
/**
 * Image validation tests.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

/**
 * @covers NXWA_Image_Validator
 */
class NXWA_Test_Image_Validation extends WP_UnitTestCase {

	/**
	 * Validator.
	 *
	 * @var NXWA_Image_Validator
	 */
	private $validator;

	public function set_up() {
		parent::set_up();
		$this->validator = new NXWA_Image_Validator( new NXWA_Settings() );
	}

	public function test_detects_real_mime_not_extension() {
		$path = wp_tempnam( 'nxwa' ) . '.png';
		// A JPEG payload with a .png extension.
		$im = imagecreatetruecolor( 10, 10 );
		imagejpeg( $im, $path );
		$this->assertSame( 'image/jpeg', $this->validator->detect_mime( $path ) );
		@unlink( $path );
	}

	public function test_rejects_non_image() {
		$path = wp_tempnam( 'nxwa' ) . '.jpg';
		file_put_contents( $path, 'nope' );
		$this->assertWPError( $this->validator->validate_source( $path ) );
		@unlink( $path );
	}

	public function test_rejects_oversized_dimensions() {
		$settings = new NXWA_Settings();
		update_option( NXWA_Settings::OPTION, array_merge( $settings->all(), array( 'max_dimension' => 8 ) ) );
		$validator = new NXWA_Image_Validator( new NXWA_Settings() );

		$path = wp_tempnam( 'nxwa' ) . '.png';
		$im   = imagecreatetruecolor( 64, 64 );
		imagepng( $im, $path );
		$result = $validator->validate_source( $path );
		$this->assertWPError( $result );
		$this->assertSame( 'nxwa_dimensions', $result->get_error_code() );
		@unlink( $path );
	}
}
