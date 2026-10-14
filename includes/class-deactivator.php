<?php
/**
 * Deactivation handling.
 *
 * @package Clean_WebP_Alt_Auditor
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
class CWAA_Deactivator {

	/**
	 * Run on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( CWAA_Conversion_Worker::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, CWAA_Conversion_Worker::CRON_HOOK );
		}
		wp_clear_scheduled_hook( CWAA_Conversion_Worker::CRON_HOOK );
	}
}
