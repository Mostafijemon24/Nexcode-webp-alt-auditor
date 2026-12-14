<?php
/**
 * Bounded activity log.
 *
 * @package Clean_WebP_Alt_Auditor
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
class CWAA_Activity_Log {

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
		return $wpdb->prefix . 'cwaa_activity';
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
		$settings  = new CWAA_Settings();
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

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $args['type'] ) {
			$where[]  = 'event_type = %s';
			$params[] = sanitize_key( $args['type'] );
		}
		if ( '' !== $args['severity'] ) {
			$where[]  = 'severity = %s';
			$params[] = sanitize_key( $args['severity'] );
		}
		if ( $args['attachment_id'] > 0 ) {
			$where[]  = 'attachment_id = %d';
			$params[] = absint( $args['attachment_id'] );
		}

		$where_sql = implode( ' AND ', $where );
		$table     = $this->table();
		$per_page  = max( 1, min( 200, absint( $args['per_page'] ) ) );
		$page      = max( 1, absint( $args['page'] ) );
		$offset    = ( $page - 1 ) * $per_page;

		// $where_sql is built above solely from fixed column/placeholder fragments;
		// every value (and the table name, via %i) is bound through prepare().
		$count_params = array_merge( array( $table ), $params );
		$query_params = array_merge( array( $table ), $params, array( $per_page, $offset ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_sql}", $count_params ) );
		$items = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", $query_params ),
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
		$settings = new CWAA_Settings();
		$days     = absint( $settings->get( 'log_retention_days', 30 ) );
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		$table    = $this->table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $table, $cutoff ) );
	}

	/**
	 * Clear all events.
	 *
	 * @return void
	 */
	public function clear() {
		global $wpdb;
		$table = $this->table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) );
	}
}
