<?php
/**
 * PHPUnit bootstrap for the WordPress test environment.
 *
 * Expects the WordPress test library, located via the WP_TESTS_DIR or
 * WP_PHPUNIT__DIR environment variable (see docs/TESTING.md for setup).
 *
 * @package Clean_WebP_Alt_Auditor
 */

$cwaa_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $cwaa_tests_dir && getenv( 'WP_PHPUNIT__DIR' ) ) {
	$cwaa_tests_dir = getenv( 'WP_PHPUNIT__DIR' );
}

if ( ! $cwaa_tests_dir ) {
	$cwaa_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $cwaa_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "Could not find the WordPress test library at {$cwaa_tests_dir}.\n" ); // phpcs:ignore
	fwrite( STDERR, "See docs/TESTING.md for setup instructions.\n" ); // phpcs:ignore
	exit( 1 );
}

require_once $cwaa_tests_dir . '/includes/functions.php';

/**
 * Load the plugin into the test WordPress instance.
 */
function cwaa_manually_load_plugin() {
	require dirname( __DIR__ ) . '/clean-webp-alt-auditor.php';
}
tests_add_filter( 'muplugins_loaded', 'cwaa_manually_load_plugin' );

require $cwaa_tests_dir . '/includes/bootstrap.php';
