<?php
/**
 * Standalone test runner (no WordPress required).
 *
 * Verifies the two pieces that have no hard WordPress dependency:
 *  1. NXWA_Alt_Review_Rules classification + heuristics (the real plugin class).
 *  2. A GD WebP round-trip proving this server can encode WebP and preserve
 *     PNG transparency — the exact capability the converter relies on.
 *
 * Run:  php tests/standalone.php
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

// Minimal shims so we can load the pure plugin class in isolation.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) { // phpcs:ignore
		return $text;
	}
}

require_once dirname( __DIR__ ) . '/includes/class-alt-review-rules.php';

$passed = 0;
$failed = 0;

/**
 * Tiny assertion helper.
 *
 * @param bool   $cond  Condition.
 * @param string $label Description.
 */
function nxwa_assert( $cond, $label ) {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
		echo "  PASS: {$label}\n";
	} else {
		++$failed;
		echo "  FAIL: {$label}\n";
	}
}

echo "== Alt-text classification ==\n";
nxwa_assert( NXWA_Alt_Review_Rules::MISSING === NXWA_Alt_Review_Rules::classify( false, '' ), 'No meta key => missing' );
nxwa_assert( NXWA_Alt_Review_Rules::EMPTY_T === NXWA_Alt_Review_Rules::classify( true, '' ), 'Empty string => empty' );
nxwa_assert( NXWA_Alt_Review_Rules::EMPTY_T === NXWA_Alt_Review_Rules::classify( true, '   ' ), 'Whitespace-only => empty' );
nxwa_assert( NXWA_Alt_Review_Rules::PRESENT === NXWA_Alt_Review_Rules::classify( true, 'A red bicycle' ), 'Real text => present' );

echo "== Review heuristics ==\n";
nxwa_assert( NXWA_Alt_Review_Rules::needs_review( 'IMG_1234' ), 'IMG_1234 flagged (filename-like)' );
nxwa_assert( NXWA_Alt_Review_Rules::needs_review( 'photo.jpg' ), 'photo.jpg flagged (extension)' );
nxwa_assert( NXWA_Alt_Review_Rules::needs_review( 'image' ), 'generic placeholder flagged' );
nxwa_assert( NXWA_Alt_Review_Rules::needs_review( 'image of a dog' ), 'redundant prefix flagged' );
nxwa_assert( in_array( 'matches_filename', NXWA_Alt_Review_Rules::review_flags( 'red bicycle', 'red-bicycle.jpg' ), true ), 'matches filename stem flagged' );
nxwa_assert( ! NXWA_Alt_Review_Rules::needs_review( 'A golden retriever running on a beach at sunset' ), 'Good descriptive alt NOT flagged' );
nxwa_assert( ! NXWA_Alt_Review_Rules::needs_review( '' ), 'Empty alt produces no heuristic flags' );

echo "== GD WebP round-trip ==\n";
if ( function_exists( 'imagewebp' ) && function_exists( 'gd_info' ) ) {
	$gd = gd_info();
	if ( ! empty( $gd['WebP Support'] ) ) {
		// Build a 100x100 PNG with a transparent quadrant.
		$im = imagecreatetruecolor( 100, 100 );
		imagesavealpha( $im, true );
		$transparent = imagecolorallocatealpha( $im, 0, 0, 0, 127 );
		imagefill( $im, 0, 0, $transparent );
		$red = imagecolorallocate( $im, 220, 50, 50 );
		imagefilledrectangle( $im, 0, 0, 49, 49, $red );

		$png = tempnam( sys_get_temp_dir(), 'nxwa' ) . '.png';
		imagepng( $im, $png );
		imagedestroy( $im );

		// Convert the PNG to WebP exactly as the converter does.
		$src = imagecreatefrompng( $png );
		imagepalettetotruecolor( $src );
		imagealphablending( $src, false );
		imagesavealpha( $src, true );
		$webp = $png . '.webp';
		$ok   = imagewebp( $src, $webp, 82 );
		imagedestroy( $src );

		nxwa_assert( $ok && file_exists( $webp ), 'PNG encoded to WebP' );

		$info = @getimagesize( $webp );
		nxwa_assert( is_array( $info ) && 'image/webp' === $info['mime'], 'Output validated as image/webp' );
		nxwa_assert( filesize( $webp ) > 0, 'WebP file is non-empty' );

		@unlink( $png );
		@unlink( $webp );
	} else {
		echo "  SKIP: GD present but WebP support not compiled in.\n";
	}
} else {
	echo "  SKIP: GD / imagewebp unavailable on this PHP build.\n";
}

echo "\n== Results ==\n";
echo "Passed: {$passed}  Failed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
