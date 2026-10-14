<?php
/**
 * Activation and schema migration.
 *
 * @package Clean_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles activation, custom table creation, and versioned migrations.
 *
 * Two small custom tables are used (documented in docs/ARCHITECTURE.md):
 *  - {prefix}cwaa_jobs:     conversion queue + per-attachment conversion history.
 *  - {prefix}cwaa_activity: bounded activity log.
 *
 * Attachment-specific facts (WebP paths, audit review state) live in attachment
 * post meta rather than being duplicated into custom tables.
 */
class CWAA_Activator {

	/**
	 * Option key storing the installed DB schema version.
	 */
	const DB_VERSION_OPTION = 'cwaa_db_version';

	/**
	 * Current schema version.
	 */
	const DB_VERSION = '1';

	/**
	 * Run on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::install_tables();
		CWAA_Settings::install_defaults();
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );

		// Schedule the recurring worker tick if not already scheduled.
		if ( ! wp_next_scheduled( CWAA_Conversion_Worker::CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, 'cwaa_minutely', CWAA_Conversion_Worker::CRON_HOOK );
		}
	}

	/**
	 * Run deferred upgrades when the stored version is behind.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$installed = get_option( self::DB_VERSION_OPTION, '0' );
		if ( version_compare( (string) $installed, self::DB_VERSION, '<' ) ) {
			self::install_tables();
			update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
		}
	}

	/**
	 * Create or update custom tables via dbDelta.
	 *
	 * @return void
	 */
	private static function install_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$jobs            = $wpdb->prefix . 'cwaa_jobs';
		$activity        = $wpdb->prefix . 'cwaa_activity';

		$sql_jobs = "CREATE TABLE {$jobs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			attachment_id BIGINT UNSIGNED NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'queued',
			attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			bytes_before BIGINT UNSIGNED NOT NULL DEFAULT 0,
			bytes_after BIGINT UNSIGNED NOT NULL DEFAULT 0,
			message VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY attachment_id (attachment_id),
			KEY status (status)
		) {$charset_collate};";

		$sql_activity = "CREATE TABLE {$activity} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type VARCHAR(40) NOT NULL DEFAULT '',
			attachment_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			severity VARCHAR(10) NOT NULL DEFAULT 'info',
			message VARCHAR(255) NOT NULL DEFAULT '',
			context LONGTEXT NULL,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY event_type (event_type),
			KEY attachment_id (attachment_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql_jobs );
		dbDelta( $sql_activity );
	}
}
