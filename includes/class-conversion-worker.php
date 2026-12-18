<?php
/**
 * Background conversion worker (WP-Cron driven, bounded batches).
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Processes queued conversion jobs in bounded batches on a cron tick.
 *
 * WP-Cron depends on site traffic unless a real system scheduler is configured;
 * the Diagnostics screen surfaces this. Batches are capped by the configured
 * batch size so a large library never blocks a single request.
 */
class NXWA_Conversion_Worker {

	/**
	 * Cron hook name.
	 */
	const CRON_HOOK = 'nxwa_process_queue';

	/**
	 * Queue.
	 *
	 * @var NXWA_Conversion_Queue
	 */
	private $queue;

	/**
	 * Converter.
	 *
	 * @var NXWA_WebP_Converter
	 */
	private $converter;

	/**
	 * Settings.
	 *
	 * @var NXWA_Settings
	 */
	private $settings;

	/**
	 * Activity log.
	 *
	 * @var NXWA_Activity_Log
	 */
	private $log;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Conversion_Queue $queue     Queue.
	 * @param NXWA_WebP_Converter   $converter Converter.
	 * @param NXWA_Settings         $settings  Settings.
	 * @param NXWA_Activity_Log     $log       Activity log.
	 */
	public function __construct( NXWA_Conversion_Queue $queue, NXWA_WebP_Converter $converter, NXWA_Settings $settings, NXWA_Activity_Log $log ) {
		$this->queue     = $queue;
		$this->converter = $converter;
		$this->settings  = $settings;
		$this->log       = $log;
	}

	/**
	 * Register the cron handler and self-healing scheduler.
	 *
	 * The worker uses single events scheduled only while queued work exists, so
	 * no custom cron interval is needed and nothing runs on an idle site.
	 *
	 * @return void
	 */
	public function register() {
		add_action( self::CRON_HOOK, array( $this, 'run_batch' ) );
		add_action( 'nxwa_job_enqueued', array( __CLASS__, 'schedule' ), 10, 0 );
		add_action( 'admin_init', array( $this, 'maybe_reschedule' ) );
	}

	/**
	 * Schedule the next worker tick if one is not already pending.
	 *
	 * Safe to call at any time, including during plugin activation, because it
	 * relies only on WordPress core single-event scheduling.
	 *
	 * @param int $delay Seconds from now. Default 30.
	 * @return bool True when an event is (or already was) scheduled.
	 */
	public static function schedule( $delay = 30 ) {
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return true;
		}
		$delay  = max( 1, (int) $delay );
		$result = wp_schedule_single_event( time() + $delay, self::CRON_HOOK );
		return ( true === $result || null === $result );
	}

	/**
	 * Re-create a missing worker event while queued work remains.
	 *
	 * Covers cron events lost by another plugin clearing the schedule, a failed
	 * tick, or a migration. Runs on admin_init only, with one cheap query.
	 *
	 * @return void
	 */
	public function maybe_reschedule() {
		if ( wp_doing_ajax() || wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}
		if ( $this->queue->has_pending() ) {
			self::schedule();
		}
	}

	/**
	 * Process one bounded batch of queued jobs.
	 *
	 * @return array{processed:int,converted:int,failed:int}
	 */
	public function run_batch() {
		$this->queue->recover_stale();

		$batch_size = (int) $this->settings->get( 'batch_size', 10 );
		$ids        = $this->queue->claim( $batch_size );

		$converted = 0;
		$failed    = 0;

		foreach ( $ids as $attachment_id ) {
			$result = $this->converter->convert_attachment( $attachment_id );
			if ( is_wp_error( $result ) ) {
				$this->queue->finish( $attachment_id, 'failed', $result->get_error_message() );
				++$failed;
			} else {
				$this->queue->finish(
					$attachment_id,
					'converted',
					'',
					isset( $result['bytes_before'] ) ? (int) $result['bytes_before'] : 0,
					isset( $result['bytes_after'] ) ? (int) $result['bytes_after'] : 0
				);
				++$converted;
			}
		}

		// Keep going in bounded steps while work remains.
		if ( $this->queue->has_pending() ) {
			self::schedule( 60 );
		}

		return array(
			'processed' => count( $ids ),
			'converted' => $converted,
			'failed'    => $failed,
		);
	}
}
