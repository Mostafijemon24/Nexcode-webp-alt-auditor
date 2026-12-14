<?php
/**
 * Uninstall routine.
 *
 * Removes plugin database state (options, custom tables, plugin-owned post meta)
 * on explicit uninstall. It intentionally does NOT delete original image files
 * or generated WebP derivatives from disk, to avoid irreversible data loss; the
 * documentation explains how to remove derivatives beforehand via the UI.
 *
 * @package Clean_WebP_Alt_Auditor
 */

// Exit if accessed directly or not during an uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Remove options.
delete_option( 'cwaa_settings' );
delete_option( 'cwaa_db_version' );

// Remove plugin-owned post meta.
delete_post_meta_by_key( '_cwaa_webp' );
delete_post_meta_by_key( '_cwaa_status' );
delete_post_meta_by_key( '_cwaa_alt_review' );

// Drop custom tables.
$cwaa_tables = array(
	$wpdb->prefix . 'cwaa_jobs',
	$wpdb->prefix . 'cwaa_activity',
);
foreach ( $cwaa_tables as $cwaa_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Dropping the plugin's own tables on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $cwaa_table ) );
}

// Clear any scheduled events.
wp_clear_scheduled_hook( 'cwaa_process_queue' );
