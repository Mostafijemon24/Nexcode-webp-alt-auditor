<?php
/**
 * AJAX action handlers. Every handler verifies a nonce and capability.
 *
 * @package Clean_WebP_Alt_Auditor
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
class CWAA_Admin_Actions {

	/**
	 * Nonce action/name.
	 */
	const NONCE = 'cwaa_admin';

	/**
	 * Plugin container.
	 *
	 * @var CWAA_Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param CWAA_Plugin $plugin Plugin.
	 */
	public function __construct( CWAA_Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register AJAX handlers.
	 *
	 * @return void
	 */
	public function register() {
		$map = array(
			'cwaa_convert_one'      => 'convert_one',
			'cwaa_scan_existing'    => 'scan_existing',
			'cwaa_run_batch'        => 'run_batch',
			'cwaa_queue_status'     => 'queue_status',
			'cwaa_retry_failed'     => 'retry_failed',
			'cwaa_cancel_queue'     => 'cancel_queue',
			'cwaa_update_alt'       => 'update_alt',
			'cwaa_bulk_alt'         => 'bulk_alt',
			'cwaa_set_review'       => 'set_review',
			'cwaa_cleanup'          => 'cleanup',
			'cwaa_disable_delivery' => 'disable_delivery',
			'cwaa_clear_log'        => 'clear_log',
			'cwaa_export_audit'     => 'export_audit',
		);
		foreach ( $map as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
		}
	}

	/**
	 * Verify nonce + capability. Dies with JSON error on failure.
	 *
	 * @return void
	 */
	private function guard() {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please reload the page.', 'clean-webp-alt-auditor' ) ), 403 );
		}
		if ( ! current_user_can( CWAA_Capabilities::REQUIRED_CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'clean-webp-alt-auditor' ) ), 403 );
		}
	}

	/**
	 * Read and sanitize an attachment ID from the request.
	 *
	 * @return int
	 */
	private function request_attachment_id() {
		return isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard().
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
			wp_send_json_error( array( 'message' => __( 'Invalid attachment.', 'clean-webp-alt-auditor' ) ) );
		}

		$result = $this->plugin->converter->convert_attachment( $id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Converted successfully.', 'clean-webp-alt-auditor' ),
				'row'     => ( new CWAA_Attachment_Repository() )->build_row( $id ),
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

		$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard().
		$repo   = new CWAA_Attachment_Repository();
		$ids    = $repo->eligible_ids( 200, $offset );

		$enqueued = 0;
		foreach ( $ids as $id ) {
			// Skip already-converted attachments.
			if ( 'converted' === get_post_meta( $id, CWAA_WebP_Converter::STATUS_META, true ) ) {
				continue;
			}
			if ( $this->plugin->queue->enqueue( $id ) ) {
				++$enqueued;
			}
		}

		wp_send_json_success(
			array(
				'scanned'   => count( $ids ),
				'enqueued'  => $enqueued,
				'nextOffset' => $offset + count( $ids ),
				'done'      => count( $ids ) < 200,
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
		$table = $wpdb->prefix . 'cwaa_jobs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT attachment_id FROM %i WHERE status = 'failed'", $table ) );
		$n   = 0;
		foreach ( (array) $ids as $id ) {
			if ( $this->plugin->queue->retry( (int) $id ) ) {
				++$n;
			}
		}
		wp_send_json_success( array( 'requeued' => $n, 'counts' => $this->plugin->queue->status_counts() ) );
	}

	/**
	 * Cancel pending/processing jobs.
	 *
	 * @return void
	 */
	public function cancel_queue() {
		$this->guard();
		$removed = $this->plugin->queue->cancel_pending();
		wp_send_json_success( array( 'cancelled' => $removed, 'counts' => $this->plugin->queue->status_counts() ) );
	}

	/**
	 * Update a single attachment's alt text.
	 *
	 * @return void
	 */
	public function update_alt() {
		$this->guard();
		$id  = $this->request_attachment_id();
		$alt = isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard().

		$result = $this->plugin->auditor->update_alt( $id, $alt );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				'message' => __( 'Alt text saved.', 'clean-webp-alt-auditor' ),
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
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard().
		$alt = isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard().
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
				'message' => sprintf( _n( 'Updated %d image.', 'Updated %d images.', $updated, 'clean-webp-alt-auditor' ), $updated ),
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
		$state  = isset( $_POST['state'] ) ? sanitize_key( wp_unslash( $_POST['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in guard().
		$result = $this->plugin->auditor->set_review_state( $id, $state );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => __( 'Review state updated.', 'clean-webp-alt-auditor' ) ) );
	}

	/**
	 * Clean up derivatives for an attachment (confirmed, non-destructive to originals).
	 *
	 * @return void
	 */
	public function cleanup() {
		$this->guard();
		$id       = $this->request_attachment_id();
		$rollback = new CWAA_Rollback_Manager( $this->plugin->settings, $this->plugin->converter, $this->plugin->activity_log );
		$result   = $rollback->cleanup_attachment( $id );
		if ( empty( $result['ok'] ) ) {
			wp_send_json_error( array( 'message' => $result['message'] ) );
		}
		wp_send_json_success(
			array(
				'message' => $result['message'],
				'row'     => ( new CWAA_Attachment_Repository() )->build_row( $id ),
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
		$rollback = new CWAA_Rollback_Manager( $this->plugin->settings, $this->plugin->converter, $this->plugin->activity_log );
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
		wp_send_json_success( array( 'message' => __( 'Activity log cleared.', 'clean-webp-alt-auditor' ) ) );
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

		wp_send_json_success( array( 'csv' => $csv, 'rows' => count( $rows ) ) );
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
