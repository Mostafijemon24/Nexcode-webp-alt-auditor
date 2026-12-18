<?php
/**
 * WebP conversion engine (GD / Imagick) and upload integration.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Produces WebP derivatives from JPEG/PNG sources while preserving originals.
 *
 * Derivative naming strategy: a WebP file is written alongside the source with
 * the full source filename plus a `.webp` suffix (e.g. `photo.jpg` ->
 * `photo.jpg.webp`). This is collision-resistant against pre-existing
 * `photo.webp` files and keeps the source<->derivative mapping unambiguous.
 */
class NXWA_WebP_Converter {

	/**
	 * Attachment meta key holding the derivative map and totals.
	 */
	const META_KEY = '_nxwa_webp';

	/**
	 * Attachment meta key holding the latest conversion status string.
	 */
	const STATUS_META = '_nxwa_status';

	/**
	 * Recursion guard for the upload hook.
	 *
	 * @var bool
	 */
	private static $in_upload = false;

	/**
	 * Settings.
	 *
	 * @var NXWA_Settings
	 */
	private $settings;

	/**
	 * Capabilities.
	 *
	 * @var NXWA_Capabilities
	 */
	private $capabilities;

	/**
	 * Activity log.
	 *
	 * @var NXWA_Activity_Log
	 */
	private $log;

	/**
	 * Validator.
	 *
	 * @var NXWA_Image_Validator
	 */
	private $validator;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Settings     $settings     Settings.
	 * @param NXWA_Capabilities $capabilities Capabilities.
	 * @param NXWA_Activity_Log $log          Activity log.
	 */
	public function __construct( NXWA_Settings $settings, NXWA_Capabilities $capabilities, NXWA_Activity_Log $log ) {
		$this->settings     = $settings;
		$this->capabilities = $capabilities;
		$this->log          = $log;
		$this->validator    = new NXWA_Image_Validator( $settings );
	}

	/**
	 * Register upload integration hooks.
	 *
	 * @return void
	 */
	public function register() {
		// Runs after WordPress has generated attachment metadata and thumbnails.
		add_filter( 'wp_generate_attachment_metadata', array( $this, 'maybe_convert_on_upload' ), 20, 2 );
	}

	/**
	 * Convert a newly uploaded attachment when auto-conversion is enabled.
	 *
	 * Fails safe: never throws into the upload pipeline. Returns the metadata
	 * unchanged so the core upload always remains usable.
	 *
	 * @param array $metadata      Attachment metadata.
	 * @param int   $attachment_id Attachment ID.
	 * @return array Unchanged metadata.
	 */
	public function maybe_convert_on_upload( $metadata, $attachment_id ) {
		if ( self::$in_upload ) {
			return $metadata;
		}
		if ( ! $this->settings->get( 'auto_convert', true ) || ! $this->capabilities->can_convert() ) {
			return $metadata;
		}

		self::$in_upload = true;
		try {
			$this->convert_attachment( (int) $attachment_id, $metadata );
		} catch ( Exception $e ) {
			$this->log->log( 'conversion', 'Upload conversion exception: ' . $e->getMessage(), (int) $attachment_id, NXWA_Activity_Log::ERROR );
		} finally {
			self::$in_upload = false;
		}

		return $metadata;
	}

	/**
	 * Convert an attachment's original file and all registered image sizes.
	 *
	 * @param int        $attachment_id Attachment ID.
	 * @param array|null $metadata      Optional metadata (avoids extra lookup).
	 * @return array|WP_Error Result summary or error.
	 */
	public function convert_attachment( $attachment_id, $metadata = null ) {
		$attachment_id = (int) $attachment_id;

		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return new WP_Error( 'nxwa_not_attachment', __( 'Invalid attachment.', 'nexcode-webp-alt-auditor' ) );
		}

		$source = get_attached_file( $attachment_id );
		if ( ! $source || ! file_exists( $source ) ) {
			return $this->record_status( $attachment_id, 'failed', __( 'Source file missing.', 'nexcode-webp-alt-auditor' ), NXWA_Activity_Log::ERROR );
		}

		$valid = $this->validator->validate_source( $source );
		if ( is_wp_error( $valid ) ) {
			$code   = $valid->get_error_code();
			$status = ( 'nxwa_unsupported_format' === $code ) ? 'unsupported' : 'skipped';
			return $this->record_status( $attachment_id, $status, $valid->get_error_message(), NXWA_Activity_Log::WARNING );
		}

		if ( null === $metadata ) {
			$metadata = wp_get_attachment_metadata( $attachment_id );
		}

		$base_dir = trailingslashit( dirname( $source ) );
		$targets  = array( 'full' => $source );

		if ( $this->settings->get( 'convert_thumbnails', true ) && is_array( $metadata ) && ! empty( $metadata['sizes'] ) ) {
			foreach ( $metadata['sizes'] as $size => $data ) {
				if ( ! empty( $data['file'] ) ) {
					$targets[ $size ] = $base_dir . $data['file'];
				}
			}
		}

		$map          = array();
		$bytes_before = 0;
		$bytes_after  = 0;
		$any_success  = false;
		$quality      = (int) $this->settings->get( 'quality', 82 );

		foreach ( $targets as $size_name => $file ) {
			if ( ! file_exists( $file ) ) {
				continue;
			}
			$result = $this->convert_file( $file, null, $quality );
			if ( is_wp_error( $result ) ) {
				$this->log->log( 'conversion', $result->get_error_message(), $attachment_id, NXWA_Activity_Log::WARNING, array( 'size' => $size_name ) );
				continue;
			}

			$map[ $size_name ] = array(
				'file'   => wp_basename( $result['dest'] ),
				'bytes'  => $result['bytes_after'],
				'source' => wp_basename( $file ),
			);
			$bytes_before     += $result['bytes_before'];
			$bytes_after      += $result['bytes_after'];
			$any_success       = true;
		}

		if ( ! $any_success ) {
			return $this->record_status( $attachment_id, 'failed', __( 'No derivatives could be generated.', 'nexcode-webp-alt-auditor' ), NXWA_Activity_Log::ERROR );
		}

		$summary = array(
			'engine'       => $this->capabilities->preferred_engine(),
			'quality'      => $quality,
			'sizes'        => $map,
			'bytes_before' => $bytes_before,
			'bytes_after'  => $bytes_after,
			'converted_at' => time(),
		);
		update_post_meta( $attachment_id, self::META_KEY, $summary );
		$this->record_status( $attachment_id, 'converted', '', NXWA_Activity_Log::INFO );

		$this->log->log(
			'conversion',
			sprintf( 'Converted attachment #%d (%d bytes -> %d bytes).', $attachment_id, $bytes_before, $bytes_after ),
			$attachment_id,
			NXWA_Activity_Log::INFO
		);

		return array_merge( array( 'status' => 'converted' ), $summary );
	}

	/**
	 * Convert a single image file to WebP using the preferred engine.
	 *
	 * Writes to a temporary file first, validates it, then atomically renames.
	 *
	 * @param string      $source  Absolute source path.
	 * @param string|null $dest    Optional destination path. Defaults to `<source>.webp`.
	 * @param int|null    $quality Optional quality override.
	 * @return array|WP_Error { dest, bytes_before, bytes_after } or error.
	 */
	public function convert_file( $source, $dest = null, $quality = null ) {
		if ( ! is_readable( $source ) ) {
			return new WP_Error( 'nxwa_not_readable', __( 'Source file is not readable.', 'nexcode-webp-alt-auditor' ) );
		}

		$engine = $this->capabilities->preferred_engine();
		if ( '' === $engine ) {
			return new WP_Error( 'nxwa_no_engine', __( 'No WebP-capable image engine is available.', 'nexcode-webp-alt-auditor' ) );
		}

		$quality = null === $quality ? (int) $this->settings->get( 'quality', 82 ) : (int) $quality;
		$quality = max( NXWA_Settings::QUALITY_MIN, min( NXWA_Settings::QUALITY_MAX, $quality ) );
		$dest    = $dest ? $dest : $source . '.webp';
		$mime    = $this->validator->detect_mime( $source );

		$bytes_before = (int) filesize( $source );
		$tmp          = $dest . '.tmp-' . wp_generate_password( 8, false );

		if ( 'imagick' === $engine ) {
			$ok = $this->encode_imagick( $source, $tmp, $quality, $mime );
		} else {
			$ok = $this->encode_gd( $source, $tmp, $quality, $mime );
		}

		if ( is_wp_error( $ok ) ) {
			$this->safe_unlink( $tmp );
			return $ok;
		}

		// Validate the generated file is a real WebP.
		if ( ! file_exists( $tmp ) || 'image/webp' !== $this->validator->detect_mime( $tmp ) ) {
			$this->safe_unlink( $tmp );
			return new WP_Error( 'nxwa_invalid_output', __( 'Generated file failed WebP validation.', 'nexcode-webp-alt-auditor' ) );
		}

		$bytes_after = (int) filesize( $tmp );

		// Policy: discard derivative if it is larger than the source.
		if ( $this->settings->get( 'skip_if_larger', true ) && $bytes_after >= $bytes_before && $bytes_before > 0 ) {
			$this->safe_unlink( $tmp );
			return new WP_Error( 'nxwa_larger_output', __( 'WebP output was not smaller than the source; skipped by policy.', 'nexcode-webp-alt-auditor' ) );
		}

		// Move the validated file into place (same directory, so this is a rename).
		$fs = $this->filesystem();
		if ( ! $fs || ! $fs->move( $tmp, $dest, true ) ) {
			$this->safe_unlink( $tmp );
			return new WP_Error( 'nxwa_write_failed', __( 'Failed to write the WebP derivative.', 'nexcode-webp-alt-auditor' ) );
		}

		$fs->chmod( $dest, ( fileperms( $source ) & 0777 ) | 0644 );

		return array(
			'dest'         => $dest,
			'bytes_before' => $bytes_before,
			'bytes_after'  => $bytes_after,
		);
	}

	/**
	 * Encode with GD.
	 *
	 * @param string $source Source path.
	 * @param string $tmp    Temp output path.
	 * @param int    $quality Quality.
	 * @param string $mime   Source MIME.
	 * @return true|WP_Error
	 */
	private function encode_gd( $source, $tmp, $quality, $mime ) {
		$image = false;
		if ( 'image/jpeg' === $mime ) {
			$image = @imagecreatefromjpeg( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} elseif ( 'image/png' === $mime ) {
			$image = @imagecreatefrompng( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( $image ) {
				imagepalettetotruecolor( $image );
				imagealphablending( $image, false );
				imagesavealpha( $image, true ); // Preserve PNG transparency.
			}
		}

		if ( ! $image ) {
			return new WP_Error( 'nxwa_gd_decode', __( 'GD could not decode the source image.', 'nexcode-webp-alt-auditor' ) );
		}

		$result = imagewebp( $image, $tmp, $quality );
		imagedestroy( $image );

		if ( ! $result ) {
			return new WP_Error( 'nxwa_gd_encode', __( 'GD failed to encode WebP.', 'nexcode-webp-alt-auditor' ) );
		}
		return true;
	}

	/**
	 * Encode with Imagick.
	 *
	 * @param string $source Source path.
	 * @param string $tmp    Temp output path.
	 * @param int    $quality Quality.
	 * @param string $mime   Source MIME.
	 * @return true|WP_Error
	 */
	private function encode_imagick( $source, $tmp, $quality, $mime ) {
		try {
			$imagick = new Imagick( $source );
			if ( 'image/png' === $mime ) {
				$imagick->setImageBackgroundColor( new ImagickPixel( 'transparent' ) );
			}
			$imagick->setImageFormat( 'webp' );
			$imagick->setImageCompressionQuality( $quality );
			$imagick->stripImage();
			$imagick->writeImage( $tmp );
			$imagick->clear();
			$imagick->destroy();
		} catch ( Exception $e ) {
			return new WP_Error( 'nxwa_imagick_encode', __( 'Imagick failed to encode WebP: ', 'nexcode-webp-alt-auditor' ) . $e->getMessage() );
		}
		return true;
	}

	/**
	 * Remove plugin-managed WebP derivatives for an attachment.
	 *
	 * Only deletes files the plugin generated (recorded in meta). Never touches
	 * the original source files.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return int Files removed.
	 */
	public function delete_derivatives( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$meta          = get_post_meta( $attachment_id, self::META_KEY, true );
		$removed       = 0;

		if ( is_array( $meta ) && ! empty( $meta['sizes'] ) ) {
			$source   = get_attached_file( $attachment_id );
			$base_dir = $source ? trailingslashit( dirname( $source ) ) : '';
			foreach ( $meta['sizes'] as $data ) {
				if ( '' === $base_dir || empty( $data['file'] ) ) {
					continue;
				}
				$path = $base_dir . $data['file'];
				// Safety: only remove files ending in .webp inside the attachment's own directory.
				if ( file_exists( $path ) && '.webp' === substr( $path, -5 ) && 0 === strpos( realpath( $path ), realpath( dirname( $source ) ) ) ) {
					if ( $this->safe_unlink( $path ) ) {
						++$removed;
					}
				}
			}
		}

		delete_post_meta( $attachment_id, self::META_KEY );
		$this->record_status( $attachment_id, 'not_processed', '', NXWA_Activity_Log::INFO );
		$this->log->log( 'cleanup', sprintf( 'Removed %d derivative(s) for attachment #%d.', $removed, $attachment_id ), $attachment_id );

		return $removed;
	}

	/**
	 * Persist the latest conversion status on the attachment.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $status        Status key.
	 * @param string $message       Optional message (logged, not stored).
	 * @param string $severity      Log severity.
	 * @return WP_Error|array WP_Error for failure statuses, else status array.
	 */
	private function record_status( $attachment_id, $status, $message = '', $severity = NXWA_Activity_Log::INFO ) {
		update_post_meta( $attachment_id, self::STATUS_META, $status );
		if ( '' !== $message ) {
			$this->log->log( 'conversion', $message, $attachment_id, $severity );
		}
		if ( in_array( $status, array( 'failed', 'unsupported', 'skipped' ), true ) ) {
			return new WP_Error( 'nxwa_' . $status, $message ? $message : $status );
		}
		return array( 'status' => $status );
	}

	/**
	 * Safely unlink a file.
	 *
	 * @param string $path Path.
	 * @return bool
	 */
	private function safe_unlink( $path ) {
		if ( ! is_string( $path ) || '' === $path || ! file_exists( $path ) || ! wp_is_writable( $path ) ) {
			return false;
		}
		wp_delete_file( $path );
		return ! file_exists( $path );
	}

	/**
	 * Direct filesystem access for files inside the uploads directory.
	 *
	 * The plugin only touches files it creates next to uploaded media, which
	 * WordPress itself writes directly, so the direct method is always used and
	 * no FTP credentials are ever requested.
	 *
	 * @return WP_Filesystem_Direct|null
	 */
	private function filesystem() {
		static $fs = null;
		if ( null === $fs ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			$fs = new WP_Filesystem_Direct( null );
		}
		return $fs;
	}
}
