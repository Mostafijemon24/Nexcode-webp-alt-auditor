<?php
/**
 * Authorization / capability tests.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

/**
 * @covers NXWA_Capabilities
 */
class NXWA_Test_Authorization extends WP_UnitTestCase {

	public function test_subscriber_cannot_manage() {
		$user = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $user );
		$caps = new NXWA_Capabilities();
		$this->assertFalse( $caps->current_user_can_manage() );
	}

	public function test_administrator_can_manage() {
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );
		$caps = new NXWA_Capabilities();
		$this->assertTrue( $caps->current_user_can_manage() );
	}
}
