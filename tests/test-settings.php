<?php
/**
 * Settings validation tests.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

/**
 * @covers NXWA_Settings
 */
class NXWA_Test_Settings extends WP_UnitTestCase {

	/**
	 * Settings instance.
	 *
	 * @var NXWA_Settings
	 */
	private $settings;

	public function set_up() {
		parent::set_up();
		$this->settings = new NXWA_Settings();
	}

	public function test_quality_is_clamped() {
		$out = $this->settings->sanitize( array( 'quality' => 500 ) );
		$this->assertSame( NXWA_Settings::QUALITY_MAX, $out['quality'] );

		$out = $this->settings->sanitize( array( 'quality' => 1 ) );
		$this->assertSame( NXWA_Settings::QUALITY_MIN, $out['quality'] );
	}

	public function test_batch_size_is_clamped() {
		$out = $this->settings->sanitize( array( 'batch_size' => 9999 ) );
		$this->assertSame( NXWA_Settings::BATCH_MAX, $out['batch_size'] );
	}

	public function test_keep_original_defaults_true_without_confirm() {
		$out = $this->settings->sanitize( array( 'keep_original' => 0 ) );
		$this->assertTrue( $out['keep_original'] );
	}

	public function test_source_formats_whitelisted() {
		$out = $this->settings->sanitize( array( 'source_formats' => array( 'image/jpeg', 'image/svg+xml', 'evil' ) ) );
		$this->assertSame( array( 'image/jpeg' ), $out['source_formats'] );
	}

	public function test_delivery_mode_whitelisted() {
		$out = $this->settings->sanitize( array( 'delivery_mode' => 'hack' ) );
		$this->assertSame( 'off', $out['delivery_mode'] );
	}
}
