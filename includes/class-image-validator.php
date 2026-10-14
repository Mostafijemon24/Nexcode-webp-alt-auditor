<?php
/**
 * Image validation and safety checks.
 *
 * @package Clean_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates that a file is a genuine, in-policy image before processing.
 *
 * Checks real content (not the filename extension), enforces size and dimension
 * limits, and guards against decompression-bomb style resource exhaustion.
 */
class CWAA_Image_Validator {

	/**
	 * Settings service.
	 *
	 * @var CWAA_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param CWAA_Settings $settings Settings.
	 */
	public function __construct( CWAA_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Detect the true MIME type by inspecting file content.
	 *
	 * @param string $path Absolute file path.
	 * @return string MIME type or '' when undetectable.
	 */
	public function detect_mime( $path ) {
		if ( ! is_readable( $path ) ) {
			return '';
		}

		// Prefer getimagesize (reads magic bytes) for images.
		$info = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( is_array( $info ) && ! empty( $info['mime'] ) ) {
			return $info['mime'];
		}

		if ( class_exists( 'finfo' ) ) {
			$finfo = new finfo( FILEINFO_MIME_TYPE );
			$mime  = $finfo->file( $path );
			if ( is_string( $mime ) ) {
				return $mime;
			}
		}

		return '';
	}

	/**
	 * Validate a source file against policy. Returns a WP_Error on failure.
	 *
	 * @param string $path Absolute file path.
	 * @return true|WP_Error
	 */
	public function validate_source( $path ) {
		if ( ! is_string( $path ) || '' === $path || ! is_readable( $path ) ) {
			return new WP_Error( 'cwaa_not_readable', __( 'The source file could not be read.', 'clean-webp-alt-auditor' ) );
		}

		$mime    = $this->detect_mime( $path );
		$allowed = (array) $this->settings->get( 'source_formats', array( 'image/jpeg', 'image/png' ) );

		if ( ! in_array( $mime, $allowed, true ) ) {
			return new WP_Error(
				'cwaa_unsupported_format',
				sprintf(
					/* translators: %s: detected MIME type. */
					__( 'Unsupported source format (%s).', 'clean-webp-alt-auditor' ),
					$mime ? $mime : __( 'unknown', 'clean-webp-alt-auditor' )
				)
			);
		}

		// File size limit.
		$max_bytes = absint( $this->settings->get( 'max_source_mb', 16 ) ) * MB_IN_BYTES;
		$size      = (int) @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $size > 0 && $max_bytes > 0 && $size > $max_bytes ) {
			return new WP_Error( 'cwaa_too_large', __( 'The source file exceeds the configured maximum size.', 'clean-webp-alt-auditor' ) );
		}

		// Dimension / decompression-bomb limit.
		$dims = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_array( $dims ) || empty( $dims[0] ) || empty( $dims[1] ) ) {
			return new WP_Error( 'cwaa_invalid_image', __( 'The file does not appear to be a valid image.', 'clean-webp-alt-auditor' ) );
		}

		$max_dim = absint( $this->settings->get( 'max_dimension', 8000 ) );
		if ( $dims[0] > $max_dim || $dims[1] > $max_dim ) {
			return new WP_Error(
				'cwaa_dimensions',
				sprintf(
					/* translators: 1: width, 2: height, 3: limit. */
					__( 'Image dimensions %1$dx%2$d exceed the configured limit of %3$d px per edge.', 'clean-webp-alt-auditor' ),
					$dims[0],
					$dims[1],
					$max_dim
				)
			);
		}

		return true;
	}
}
