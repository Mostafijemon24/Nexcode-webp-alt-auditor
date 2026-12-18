<?php
/**
 * Alt-text classification and heuristic tests.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

/**
 * @covers NXWA_Alt_Review_Rules
 */
class NXWA_Test_Alt_Rules extends WP_UnitTestCase {

	public function test_missing_vs_empty_vs_present() {
		$this->assertSame( NXWA_Alt_Review_Rules::MISSING, NXWA_Alt_Review_Rules::classify( false, '' ) );
		$this->assertSame( NXWA_Alt_Review_Rules::EMPTY_T, NXWA_Alt_Review_Rules::classify( true, '' ) );
		$this->assertSame( NXWA_Alt_Review_Rules::EMPTY_T, NXWA_Alt_Review_Rules::classify( true, '   ' ) );
		$this->assertSame( NXWA_Alt_Review_Rules::PRESENT, NXWA_Alt_Review_Rules::classify( true, 'A cat' ) );
	}

	public function test_filename_like_values_are_flagged() {
		$this->assertTrue( NXWA_Alt_Review_Rules::needs_review( 'IMG_2048' ) );
		$this->assertTrue( NXWA_Alt_Review_Rules::needs_review( 'DSC00001.jpg' ) );
	}

	public function test_redundant_prefix_flagged() {
		$this->assertContains( 'redundant_prefix', NXWA_Alt_Review_Rules::review_flags( 'Picture of a sunset' ) );
	}

	public function test_matches_filename_flagged() {
		$flags = NXWA_Alt_Review_Rules::review_flags( 'blue car', 'blue-car.png' );
		$this->assertContains( 'matches_filename', $flags );
	}

	public function test_good_alt_not_flagged() {
		$this->assertFalse( NXWA_Alt_Review_Rules::needs_review( 'A hiker crossing a wooden bridge over a river' ) );
	}
}
