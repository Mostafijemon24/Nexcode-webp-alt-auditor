<?php
/**
 * Uninstall routine.
 *
 * Removes plugin database state (options, custom tables, plugin-owned post meta)
 * on explicit uninstall. It intentionally does NOT delete original image files
 * or generated WebP derivatives from disk, to avoid irreversible data loss; the
 * documentation explains how to remove derivatives beforehand via the UI.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

// Exit if accessed directly or not during an uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Remove options.
delete_option( 'nxwa_settings' );
delete_option( 'nxwa_db_version' );

// Remove plugin-owned post meta.
delete_post_meta_by_key( '_nxwa_webp' );
delete_post_meta_by_key( '_nxwa_status' );
delete_post_meta_by_key( '_nxwa_alt_review' );

// Drop custom tables.
$nxwa_tables = array(
	$wpdb->prefix . 'nxwa_jobs',
	$wpdb->prefix . 'nxwa_activity',
);
foreach ( $nxwa_tables as $nxwa_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own tables on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $nxwa_table ) );
}

// Clear any scheduled events.
wp_clear_scheduled_hook( 'nxwa_process_queue' );
