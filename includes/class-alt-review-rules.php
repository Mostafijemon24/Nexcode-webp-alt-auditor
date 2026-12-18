<?php
/**
 * Alt-text classification and review heuristics.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure classification logic for alternative text.
 *
 * Deliberately distinguishes four states and NEVER conflates an intentionally
 * empty alt (valid for decorative images) with missing metadata. Heuristics are
 * suggestions requiring human review, never definitive accessibility judgments.
 *
 * This class has no WordPress dependencies so it can be unit-tested in isolation.
 */
class NXWA_Alt_Review_Rules {

	const MISSING = 'missing';
	const EMPTY_T = 'empty';
	const PRESENT = 'present';
	const REVIEW  = 'needs_review';

	/**
	 * Classify an alt value given whether the metadata key exists.
	 *
	 * @param bool   $meta_exists Whether `_wp_attachment_image_alt` exists at all.
	 * @param string $alt         Stored alt value (already fetched).
	 * @return string One of MISSING|EMPTY_T|PRESENT.
	 */
	public static function classify( $meta_exists, $alt ) {
		if ( ! $meta_exists ) {
			return self::MISSING;
		}
		$trimmed = trim( (string) $alt );
		if ( '' === $trimmed ) {
			return self::EMPTY_T;
		}
		return self::PRESENT;
	}

	/**
	 * Heuristic: does a non-empty alt value look like it may deserve human review?
	 *
	 * Returns a list of advisory reason codes. An empty list means no flags.
	 * These are suggestions only.
	 *
	 * @param string $alt      Alt text.
	 * @param string $filename Optional source filename for comparison.
	 * @return string[] Reason codes.
	 */
	public static function review_flags( $alt, $filename = '' ) {
		$flags = array();
		$alt   = trim( (string) $alt );

		if ( '' === $alt ) {
			return $flags;
		}

		// Looks like a filename (e.g. "IMG_1234", "DSC00012.jpg", "photo-1.png").
		if ( preg_match( '/\.(jpe?g|png|gif|webp|avif)$/i', $alt ) || preg_match( '/^(img|dsc|dscn|image|photo|screenshot|screen shot)[\s_-]*\d+/i', $alt ) ) {
			$flags[] = 'filename_like';
		}

		// Matches the source filename stem.
		if ( '' !== $filename ) {
			$stem = pathinfo( $filename, PATHINFO_FILENAME );
			$norm = strtolower( str_replace( array( '-', '_' ), ' ', $stem ) );
			if ( $norm && strtolower( $alt ) === $norm ) {
				$flags[] = 'matches_filename';
			}
		}

		// Generic placeholder phrases.
		$lower = strtolower( $alt );
		foreach ( array( 'image', 'picture', 'photo', 'untitled', 'placeholder', 'alt text', 'default' ) as $placeholder ) {
			if ( $lower === $placeholder ) {
				$flags[] = 'generic_placeholder';
				break;
			}
		}

		// Redundant "image of" / "picture of" prefix.
		if ( preg_match( '/^(image|picture|photo|graphic|icon)\s+of\s+/i', $alt ) ) {
			$flags[] = 'redundant_prefix';
		}

		// Unusually long (likely a caption / keyword stuffing).
		if ( mb_strlen( $alt ) > 160 ) {
			$flags[] = 'very_long';
		}

		// Repetitive tokens (possible keyword stuffing).
		$tokens = preg_split( '/\s+/', $lower );
		if ( is_array( $tokens ) && count( $tokens ) >= 4 ) {
			$counts = array_count_values( $tokens );
			foreach ( $counts as $token => $n ) {
				if ( mb_strlen( $token ) > 2 && $n >= 4 ) {
					$flags[] = 'repetitive';
					break;
				}
			}
		}

		return array_values( array_unique( $flags ) );
	}

	/**
	 * Whether a value should be surfaced in the "needs review" filter.
	 *
	 * @param string $alt      Alt text.
	 * @param string $filename Source filename.
	 * @return bool
	 */
	public static function needs_review( $alt, $filename = '' ) {
		return ! empty( self::review_flags( $alt, $filename ) );
	}

	/**
	 * Human-readable label for a reason code.
	 *
	 * @param string $code Reason code.
	 * @return string
	 */
	public static function flag_label( $code ) {
		$labels = array(
			'filename_like'       => __( 'Looks like a filename', 'nexcode-webp-alt-auditor' ),
			'matches_filename'    => __( 'Matches the source filename', 'nexcode-webp-alt-auditor' ),
			'generic_placeholder' => __( 'Generic placeholder word', 'nexcode-webp-alt-auditor' ),
			'redundant_prefix'    => __( 'Redundant "image of" prefix', 'nexcode-webp-alt-auditor' ),
			'very_long'           => __( 'Unusually long', 'nexcode-webp-alt-auditor' ),
			'repetitive'          => __( 'Repetitive wording', 'nexcode-webp-alt-auditor' ),
		);
		return isset( $labels[ $code ] ) ? $labels[ $code ] : $code;
	}
}
