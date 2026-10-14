<?php
/**
 * Background conversion worker (WP-Cron driven, bounded batches).
 *
 * @package Clean_WebP_Alt_Auditor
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
class CWAA_Conversion_Worker {

	/**
	 * Cron hook name.
	 */
	const CRON_HOOK = 'cwaa_process_queue';

	/**
	 * Queue.
	 *
	 * @var CWAA_Conversion_Queue
	 */
	private $queue;

	/**
	 * Converter.
	 *
	 * @var CWAA_WebP_Converter
	 */
	private $converter;

	/**
	 * Settings.
	 *
	 * @var CWAA_Settings
	 */
	private $settings;

	/**
	 * Activity log.
	 *
	 * @var CWAA_Activity_Log
	 */
	private $log;

	/**
	 * Constructor.
	 *
	 * @param CWAA_Conversion_Queue $queue     Queue.
	 * @param CWAA_WebP_Converter   $converter Converter.
	 * @param CWAA_Settings         $settings  Settings.
	 * @param CWAA_Activity_Log     $log       Activity log.
	 */
	public function __construct( CWAA_Conversion_Queue $queue, CWAA_WebP_Converter $converter, CWAA_Settings $settings, CWAA_Activity_Log $log ) {
		$this->queue     = $queue;
		$this->converter = $converter;
		$this->settings  = $settings;
		$this->log       = $log;
	}

	/**
	 * Register cron schedule and handler.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'cron_schedules', array( $this, 'add_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected
		add_action( self::CRON_HOOK, array( $this, 'run_batch' ) );
	}

	/**
	 * Add a one-minute cron interval.
	 *
	 * @param array $schedules Existing schedules.
	 * @return array
	 */
	public function add_schedule( $schedules ) {
		if ( ! isset( $schedules['cwaa_minutely'] ) ) {
			$schedules['cwaa_minutely'] = array(
				'interval' => 60,
				'display'  => __( 'Every minute (Clean WebP & Alt Auditor)', 'clean-webp-alt-auditor' ),
			);
		}
		return $schedules;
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

		return array(
			'processed' => count( $ids ),
			'converted' => $converted,
			'failed'    => $failed,
		);
	}
}
