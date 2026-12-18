<?php
/**
 * Bounded activity log.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes and reads plugin activity events.
 *
 * Logs only operational metadata (event type, attachment id, short message).
 * It never stores secrets, file contents, or sensitive URLs.
 */
class NXWA_Activity_Log {

	/**
	 * Severity levels.
	 */
	const INFO    = 'info';
	const WARNING = 'warning';
	const ERROR   = 'error';

	/**
	 * Table name (with prefix).
	 *
	 * @return string
	 */
	private function table() {
		global $wpdb;
		return $wpdb->prefix . 'nxwa_activity';
	}

	/**
	 * Record an event, honoring the configured log level.
	 *
	 * @param string $event_type    Machine event key (e.g. 'conversion', 'rollback').
	 * @param string $message       Short human-readable message.
	 * @param int    $attachment_id Related attachment, or 0.
	 * @param string $severity      One of info|warning|error.
	 * @param array  $context       Optional small context array (JSON-encoded).
	 * @return void
	 */
	public function log( $event_type, $message, $attachment_id = 0, $severity = self::INFO, $context = array() ) {
		$settings  = new NXWA_Settings();
		$log_level = $settings->get( 'log_level', 'info' );

		if ( 'off' === $log_level ) {
			return;
		}
		if ( 'error' === $log_level && self::ERROR !== $severity ) {
			return;
		}

		global $wpdb;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$this->table(),
			array(
				'event_type'    => substr( sanitize_key( $event_type ), 0, 40 ),
				'attachment_id' => absint( $attachment_id ),
				'severity'      => in_array( $severity, array( self::INFO, self::WARNING, self::ERROR ), true ) ? $severity : self::INFO,
				'message'       => substr( sanitize_text_field( $message ), 0, 255 ),
				'context'       => ! empty( $context ) ? wp_json_encode( $context ) : null,
				'created_at'    => current_time( 'mysql', true ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Query recent events.
	 *
	 * @param array $args { Optional. type, severity, attachment_id, per_page, page }.
	 * @return array{items:array,total:int}
	 */
	public function query( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'type'          => '',
				'severity'      => '',
				'attachment_id' => 0,
				'per_page'      => 25,
				'page'          => 1,
			)
		);

		$type     = sanitize_key( (string) $args['type'] );
		$severity = sanitize_key( (string) $args['severity'] );
		$att_id   = absint( $args['attachment_id'] );
		$per_page = max( 1, min( 200, absint( $args['per_page'] ) ) );
		$page     = max( 1, absint( $args['page'] ) );
		$offset   = ( $page - 1 ) * $per_page;
		$table    = $this->table();

		// Static SQL: an empty filter value disables its condition.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned log table; live data.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE ( %s = \'\' OR event_type = %s ) AND ( %s = \'\' OR severity = %s ) AND ( %d = 0 OR attachment_id = %d )',
				$table,
				$type,
				$type,
				$severity,
				$severity,
				$att_id,
				$att_id
			)
		);
		$items = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE ( %s = \'\' OR event_type = %s ) AND ( %s = \'\' OR severity = %s ) AND ( %d = 0 OR attachment_id = %d ) ORDER BY id DESC LIMIT %d OFFSET %d',
				$table,
				$type,
				$type,
				$severity,
				$severity,
				$att_id,
				$att_id,
				$per_page,
				$offset
			),
			ARRAY_A
		);
		// phpcs:enable

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Delete events older than the retention window.
	 *
	 * @return int Rows removed.
	 */
	public function prune() {
		global $wpdb;
		$settings = new NXWA_Settings();
		$days     = absint( $settings->get( 'log_retention_days', 30 ) );
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned log table.
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $this->table(), $cutoff ) );
	}

	/**
	 * Clear all events.
	 *
	 * @return void
	 */
	public function clear() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Empties the plugin-owned log table.
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $this->table() ) );
	}
}
