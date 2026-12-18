<?php
/**
 * Conversion job queue backed by the nxwa_jobs table.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages queued conversion jobs. One row per attachment (unique key) prevents
 * duplicate jobs. Statuses: queued, processing, converted, failed, interrupted.
 */
class NXWA_Conversion_Queue {

	/**
	 * Table name.
	 *
	 * @return string
	 */
	private function table() {
		global $wpdb;
		return $wpdb->prefix . 'nxwa_jobs';
	}

	/**
	 * Enqueue a single attachment. Idempotent (unique attachment_id).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public function enqueue( $attachment_id ) {
		global $wpdb;
		$attachment_id = (int) $attachment_id;
		if ( $attachment_id <= 0 ) {
			return false;
		}

		$now = current_time( 'mysql', true );

		// Insert or reset an existing row to queued.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO %i (attachment_id, status, attempts, created_at, updated_at)
				 VALUES (%d, 'queued', 0, %s, %s)
				 ON DUPLICATE KEY UPDATE status = 'queued', message = '', updated_at = VALUES(updated_at)",
				$this->table(),
				$attachment_id,
				$now,
				$now
			)
		);

		if ( false === $result ) {
			return false;
		}

		/**
		 * Fires after an attachment is queued for conversion.
		 *
		 * @param int $attachment_id Attachment ID.
		 */
		do_action( 'nxwa_job_enqueued', $attachment_id );

		return true;
	}

	/**
	 * Whether queued (or interrupted processing) jobs remain.
	 *
	 * @return bool
	 */
	public function has_pending() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		$found = $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE status IN (%s, %s) LIMIT 1', $this->table(), 'queued', 'processing' ) );
		return null !== $found;
	}

	/**
	 * Enqueue many attachments in one bounded batch.
	 *
	 * @param int[] $ids Attachment IDs.
	 * @return int Number processed.
	 */
	public function enqueue_many( array $ids ) {
		$count = 0;
		foreach ( array_slice( $ids, 0, 500 ) as $id ) {
			if ( $this->enqueue( (int) $id ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Claim up to $limit queued jobs, marking them processing atomically.
	 *
	 * @param int $limit Batch size.
	 * @return int[] Claimed attachment IDs.
	 */
	public function claim( $limit ) {
		global $wpdb;
		$limit = max( 1, min( 50, absint( $limit ) ) );
		$table = $this->table();
		$now   = current_time( 'mysql', true );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		$candidates = $wpdb->get_col(
			$wpdb->prepare( 'SELECT attachment_id FROM %i WHERE status = %s ORDER BY id ASC LIMIT %d', $table, 'queued', $limit )
		);

		// Claim each row only if it is still queued, so two overlapping workers
		// can never process the same attachment.
		$ids = array();
		foreach ( array_map( 'intval', (array) $candidates ) as $id ) {
			$claimed = $wpdb->query(
				$wpdb->prepare(
					'UPDATE %i SET status = %s, attempts = attempts + 1, updated_at = %s WHERE attachment_id = %d AND status = %s',
					$table,
					'processing',
					$now,
					$id,
					'queued'
				)
			);
			if ( 1 === (int) $claimed ) {
				$ids[] = $id;
			}
		}
		// phpcs:enable

		return $ids;
	}

	/**
	 * Mark a job's final result.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $status        Final status.
	 * @param string $message       Short message.
	 * @param int    $bytes_before  Source bytes.
	 * @param int    $bytes_after   Output bytes.
	 * @return void
	 */
	public function finish( $attachment_id, $status, $message = '', $bytes_before = 0, $bytes_after = 0 ) {
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$this->table(),
			array(
				'status'       => sanitize_key( $status ),
				'message'      => substr( sanitize_text_field( $message ), 0, 255 ),
				'bytes_before' => absint( $bytes_before ),
				'bytes_after'  => absint( $bytes_after ),
				'updated_at'   => current_time( 'mysql', true ),
			),
			array( 'attachment_id' => (int) $attachment_id ),
			array( '%s', '%s', '%d', '%d', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Requeue a failed job for retry.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public function retry( $attachment_id ) {
		return $this->enqueue( $attachment_id );
	}

	/**
	 * Remove queued/processing jobs (cancel). Keeps history rows (converted/failed).
	 *
	 * @return int Rows affected.
	 */
	public function cancel_pending() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE status IN (%s, %s)', $this->table(), 'queued', 'processing' ) );
	}

	/**
	 * Recover orphaned 'processing' rows (e.g. after a crash) back to queued.
	 *
	 * @return int Rows recovered.
	 */
	public function recover_stale() {
		global $wpdb;
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( 10 * MINUTE_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		return (int) $wpdb->query( $wpdb->prepare( 'UPDATE %i SET status = %s WHERE status = %s AND updated_at < %s', $this->table(), 'queued', 'processing', $cutoff ) );
	}

	/**
	 * Count jobs grouped by status.
	 *
	 * @return array<string,int>
	 */
	public function status_counts() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n FROM %i GROUP BY status', $this->table() ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row['status'] ] = (int) $row['n'];
		}
		return $out;
	}

	/**
	 * Recent job rows for display.
	 *
	 * @param int $limit Limit.
	 * @return array
	 */
	public function recent( $limit = 20 ) {
		global $wpdb;
		$limit = max( 1, min( 100, absint( $limit ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned queue table; live state, must not be cached.
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY updated_at DESC LIMIT %d', $this->table(), $limit ), ARRAY_A );
	}
}
