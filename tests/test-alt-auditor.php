<?php
/**
 * Alt-text auditor integration tests.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

/**
 * @covers NXWA_Alt_Auditor
 */
class NXWA_Test_Alt_Auditor extends WP_UnitTestCase {

	/**
	 * Auditor.
	 *
	 * @var NXWA_Alt_Auditor
	 */
	private $auditor;

	public function set_up() {
		parent::set_up();
		$this->auditor = new NXWA_Alt_Auditor( new NXWA_Settings(), new NXWA_Activity_Log() );
	}

	public function test_update_alt_persists_value() {
		$id = self::factory()->attachment->create();
		$this->assertTrue( $this->auditor->update_alt( $id, 'A descriptive alt' ) );
		$this->assertSame( 'A descriptive alt', get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	}

	public function test_empty_alt_is_allowed_and_distinct_from_missing() {
		$id = self::factory()->attachment->create();
		$this->auditor->update_alt( $id, '' );
		$detail = $this->auditor->get_detail( $id );
		$this->assertSame( NXWA_Alt_Review_Rules::EMPTY_T, $detail['status'] );
	}

	public function test_invalid_attachment_id_rejected() {
		$result = $this->auditor->update_alt( 999999, 'x' );
		$this->assertWPError( $result );
	}

	public function test_review_state_round_trip() {
		$id = self::factory()->attachment->create();
		$this->assertTrue( $this->auditor->set_review_state( $id, 'excluded' ) );
		$detail = $this->auditor->get_detail( $id );
		$this->assertSame( 'excluded', $detail['review_state'] );

		$this->assertTrue( $this->auditor->set_review_state( $id, '' ) );
		$detail = $this->auditor->get_detail( $id );
		$this->assertSame( '', $detail['review_state'] );
	}
}
