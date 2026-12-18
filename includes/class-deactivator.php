<?php
/**
 * Deactivation handling.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cleans up scheduled events on deactivation.
 *
 * Deactivation must NOT delete user data, converted files, or settings. It only
 * removes active runtime behavior (scheduled jobs). Full removal happens in
 * uninstall.php and only when the user explicitly opts in.
 */
class NXWA_Deactivator {

	/**
	 * Run on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( NXWA_Conversion_Worker::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, NXWA_Conversion_Worker::CRON_HOOK );
		}
		wp_clear_scheduled_hook( NXWA_Conversion_Worker::CRON_HOOK );
	}
}
