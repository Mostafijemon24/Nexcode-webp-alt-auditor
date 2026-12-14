<?php
/**
 * Conversion job queue backed by the cwaa_jobs table.
 *
 * @package Clean_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages queued conversion jobs. One row per attachment (unique key) prevents
 * duplicate jobs. Statuses: queued, processing, converted, failed, interrupted.
 */
class CWAA_Conversion_Queue {

	/**
	 * Table name.
	 *
	 * @return string
	 */
	private function table() {
		global $wpdb;
		return $wpdb->prefix . 'cwaa_jobs';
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

		$now   = current_time( 'mysql', true );
		$table = $this->table();

		// Insert or reset an existing row to queued.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO %i (attachment_id, status, attempts, created_at, updated_at)
				 VALUES (%d, 'queued', 0, %s, %s)
				 ON DUPLICATE KEY UPDATE status = 'queued', message = '', updated_at = VALUES(updated_at)",
				$table,
				$attachment_id,
				$now,
				$now
			)
		);

		return false !== $result;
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

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT attachment_id FROM %i WHERE status = 'queued' ORDER BY id ASC LIMIT %d", $table, $limit )
		);

		$ids = array_map( 'intval', (array) $ids );
		if ( empty( $ids ) ) {
			return array();
		}

		// $placeholders contains only "%d" fragments, one per claimed ID.
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$params       = array_merge( array( $table, $now ), $ids );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET status = 'processing', attempts = attempts + 1, updated_at = %s WHERE attachment_id IN ({$placeholders})",
				$params
			)
		);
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
		$table = $this->table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE status IN ('queued','processing')", $table ) );
	}

	/**
	 * Recover orphaned 'processing' rows (e.g. after a crash) back to queued.
	 *
	 * @return int Rows recovered.
	 */
	public function recover_stale() {
		global $wpdb;
		$table  = $this->table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( 10 * MINUTE_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'queued' WHERE status = 'processing' AND updated_at < %s", $table, $cutoff ) );
	}

	/**
	 * Count jobs grouped by status.
	 *
	 * @return array<string,int>
	 */
	public function status_counts() {
		global $wpdb;
		$table = $this->table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n FROM %i GROUP BY status', $table ), ARRAY_A );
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
		$table = $this->table();
		$limit = max( 1, min( 100, absint( $limit ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY updated_at DESC LIMIT %d', $table, $limit ), ARRAY_A );
	}
}
