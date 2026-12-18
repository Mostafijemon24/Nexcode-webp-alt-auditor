<?php
/**
 * PHPUnit bootstrap for the WordPress test environment.
 *
 * Expects the WordPress test library, located via the WP_TESTS_DIR or
 * WP_PHPUNIT__DIR environment variable (see docs/TESTING.md for setup).
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

$nxwa_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $nxwa_tests_dir && getenv( 'WP_PHPUNIT__DIR' ) ) {
	$nxwa_tests_dir = getenv( 'WP_PHPUNIT__DIR' );
}

if ( ! $nxwa_tests_dir ) {
	$nxwa_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $nxwa_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "Could not find the WordPress test library at {$nxwa_tests_dir}.\n" ); // phpcs:ignore
	fwrite( STDERR, "See docs/TESTING.md for setup instructions.\n" ); // phpcs:ignore
	exit( 1 );
}

require_once $nxwa_tests_dir . '/includes/functions.php';

/**
 * Load the plugin into the test WordPress instance.
 */
function nxwa_manually_load_plugin() {
	require dirname( __DIR__ ) . '/nexcode-webp-alt-auditor.php';
}
tests_add_filter( 'muplugins_loaded', 'nxwa_manually_load_plugin' );

require $nxwa_tests_dir . '/includes/bootstrap.php';
