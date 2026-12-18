<?php
/**
 * AJAX action handlers. Every handler verifies a nonce and capability.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles all state-changing admin operations over admin-ajax.
 *
 * Security model: a nonce proves intent/origin; current_user_can() enforces
 * authorization. A nonce is never used as a substitute for a capability check.
 */
class NXWA_Admin_Actions {

	/**
	 * Nonce action/name.
	 */
	const NONCE = 'nxwa_admin';

	/**
	 * Plugin container.
	 *
	 * @var NXWA_Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Plugin $plugin Plugin.
	 */
	public function __construct( NXWA_Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register AJAX handlers.
	 *
	 * @return void
	 */
	public function register() {
		$map = array(
			'nxwa_convert_one'      => 'convert_one',
			'nxwa_scan_existing'    => 'scan_existing',
			'nxwa_run_batch'        => 'run_batch',
			'nxwa_queue_status'     => 'queue_status',
			'nxwa_retry_failed'     => 'retry_failed',
			'nxwa_cancel_queue'     => 'cancel_queue',
			'nxwa_update_alt'       => 'update_alt',
			'nxwa_bulk_alt'         => 'bulk_alt',
			'nxwa_set_review'       => 'set_review',
			'nxwa_cleanup'          => 'cleanup',
			'nxwa_disable_delivery' => 'disable_delivery',
			'nxwa_clear_log'        => 'clear_log',
			'nxwa_export_audit'     => 'export_audit',
		);
		foreach ( $map as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
		}
	}

	/**
	 * Request data captured by guard() after nonce verification.
	 *
	 * @var array
	 */
	private $request = array();

	/**
	 * Verify nonce + capability. Dies with JSON error on failure.
	 *
	 * @return void
	 */
	private function guard() {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please reload the page.', 'nexcode-webp-alt-auditor' ) ), 403 );
		}
		if ( ! current_user_can( NXWA_Capabilities::REQUIRED_CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'nexcode-webp-alt-auditor' ) ), 403 );
		}

		// Nonce verified above. Values are sanitized individually where read via input().
		$this->request = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}

	/**
	 * Read a raw (unslashed, not yet sanitized) request value after guard().
	 *
	 * @param string $key     Request key.
	 * @param mixed  $fallback Default when absent.
	 * @return mixed
	 */
	private function input( $key, $fallback = '' ) {
		return isset( $this->request[ $key ] ) ? $this->request[ $key ] : $fallback;
	}

	/**
	 * Read and sanitize an attachment ID from the request.
	 *
	 * @return int
	 */
	private function request_attachment_id() {
		return absint( $this->input( 'attachment_id', 0 ) );
	}

	/**
	 * Convert a single attachment synchronously.
	 *
	 * @return void
	 */
	public function convert_one() {
		$this->guard();
		$id = $this->request_attachment_id();
		if ( $id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid attachment.', 'nexcode-webp-alt-auditor' ) ) );
		}

		$result = $this->plugin->converter->convert_attachment( $id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Converted successfully.', 'nexcode-webp-alt-auditor' ),
				'row'     => ( new NXWA_Attachment_Repository() )->build_row( $id ),
			)
		);
	}

	/**
	 * Scan the library and enqueue eligible attachments in a bounded sweep.
	 *
	 * @return void
	 */
	public function scan_existing() {
		$this->guard();

		$offset = absint( $this->input( 'offset', 0 ) );
		$repo   = new NXWA_Attachment_Repository();
		$ids    = $repo->eligible_ids( 200, $offset );

		$enqueued = 0;
		foreach ( $ids as $id ) {
			// Skip already-converted attachments.
			if ( 'converted' === get_post_meta( $id, NXWA_WebP_Converter::STATUS_META, true ) ) {
				continue;
			}
			if ( $this->plugin->queue->enqueue( $id ) ) {
				++$enqueued;
			}
		}

		wp_send_json_success(
			array(
				'scanned'    => count( $ids ),
				'enqueued'   => $enqueued,
				'nextOffset' => $offset + count( $ids ),
				'done'       => count( $ids ) < 200,
			)
		);
	}

	/**
	 * Manually process one batch now (does not wait for cron).
	 *
	 * @return void
	 */
	public function run_batch() {
		$this->guard();
		$result           = $this->plugin->worker->run_batch();
		$result['counts'] = $this->plugin->queue->status_counts();
		wp_send_json_success( $result );
	}

	/**
	 * Return queue status counts.
	 *
	 * @return void
	 */
	public function queue_status() {
		$this->guard();
		wp_send_json_success( array( 'counts' => $this->plugin->queue->status_counts() ) );
	}

	/**
	 * Retry all failed jobs.
	 *
	 * @return void
	 */
	public function retry_failed() {
		$this->guard();
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT attachment_id FROM %i WHERE status = %s', $wpdb->prefix . 'nxwa_jobs', 'failed' ) );
		$n   = 0;
		foreach ( (array) $ids as $id ) {
			if ( $this->plugin->queue->retry( (int) $id ) ) {
				++$n;
			}
		}
		wp_send_json_success(
			array(
				'requeued' => $n,
				'counts'   => $this->plugin->queue->status_counts(),
			)
		);
	}

	/**
	 * Cancel pending/processing jobs.
	 *
	 * @return void
	 */
	public function cancel_queue() {
		$this->guard();
		$removed = $this->plugin->queue->cancel_pending();
		wp_send_json_success(
			array(
				'cancelled' => $removed,
				'counts'    => $this->plugin->queue->status_counts(),
			)
		);
	}

	/**
	 * Update a single attachment's alt text.
	 *
	 * @return void
	 */
	public function update_alt() {
		$this->guard();
		$id  = $this->request_attachment_id();
		$alt = sanitize_text_field( (string) $this->input( 'alt' ) );

		$result = $this->plugin->auditor->update_alt( $id, $alt );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				'message' => __( 'Alt text saved.', 'nexcode-webp-alt-auditor' ),
				'detail'  => $this->plugin->auditor->get_detail( $id ),
			)
		);
	}

	/**
	 * Bulk-apply the same alt text to selected attachments.
	 *
	 * @return void
	 */
	public function bulk_alt() {
		$this->guard();
		$ids = array_map( 'absint', (array) $this->input( 'ids', array() ) );
		$alt = sanitize_text_field( (string) $this->input( 'alt' ) );
		$ids = array_filter( array_slice( $ids, 0, 200 ) );

		$updated = 0;
		foreach ( $ids as $id ) {
			if ( true === $this->plugin->auditor->update_alt( $id, $alt ) ) {
				++$updated;
			}
		}
		wp_send_json_success(
			array(
				/* translators: %d: number of images updated. */
				'message' => sprintf( _n( 'Updated %d image.', 'Updated %d images.', $updated, 'nexcode-webp-alt-auditor' ), $updated ),
				'updated' => $updated,
			)
		);
	}

	/**
	 * Set review/exclusion state for an attachment.
	 *
	 * @return void
	 */
	public function set_review() {
		$this->guard();
		$id     = $this->request_attachment_id();
		$state  = sanitize_key( (string) $this->input( 'state' ) );
		$result = $this->plugin->auditor->set_review_state( $id, $state );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => __( 'Review state updated.', 'nexcode-webp-alt-auditor' ) ) );
	}

	/**
	 * Clean up derivatives for an attachment (confirmed, non-destructive to originals).
	 *
	 * @return void
	 */
	public function cleanup() {
		$this->guard();
		$id       = $this->request_attachment_id();
		$rollback = new NXWA_Rollback_Manager( $this->plugin->settings, $this->plugin->converter, $this->plugin->activity_log );
		$result   = $rollback->cleanup_attachment( $id );
		if ( empty( $result['ok'] ) ) {
			wp_send_json_error( array( 'message' => $result['message'] ) );
		}
		wp_send_json_success(
			array(
				'message' => $result['message'],
				'row'     => ( new NXWA_Attachment_Repository() )->build_row( $id ),
			)
		);
	}

	/**
	 * Disable WebP delivery globally (rollback).
	 *
	 * @return void
	 */
	public function disable_delivery() {
		$this->guard();
		$rollback = new NXWA_Rollback_Manager( $this->plugin->settings, $this->plugin->converter, $this->plugin->activity_log );
		$result   = $rollback->disable_delivery();
		wp_send_json_success( array( 'message' => $result['message'] ) );
	}

	/**
	 * Clear the activity log.
	 *
	 * @return void
	 */
	public function clear_log() {
		$this->guard();
		$this->plugin->activity_log->clear();
		wp_send_json_success( array( 'message' => __( 'Activity log cleared.', 'nexcode-webp-alt-auditor' ) ) );
	}

	/**
	 * Export sanitized audit results as CSV.
	 *
	 * @return void
	 */
	public function export_audit() {
		$this->guard();
		$rows = $this->plugin->auditor->export_rows( 2000 );

		$csv = "id,filename,alt_status,alt_text,mime\n";
		foreach ( $rows as $row ) {
			$csv .= sprintf(
				"%d,%s,%s,%s,%s\n",
				(int) $row['id'],
				$this->csv_cell( $row['filename'] ),
				$this->csv_cell( $row['alt_status'] ),
				$this->csv_cell( $row['alt_text'] ),
				$this->csv_cell( $row['mime'] )
			);
		}

		wp_send_json_success(
			array(
				'csv'  => $csv,
				'rows' => count( $rows ),
			)
		);
	}

	/**
	 * Escape a CSV cell.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private function csv_cell( $value ) {
		$value = (string) $value;
		if ( preg_match( '/[",\n]/', $value ) ) {
			$value = '"' . str_replace( '"', '""', $value ) . '"';
		}
		return $value;
	}
}
