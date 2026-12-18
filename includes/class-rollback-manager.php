<?php
/**
 * Rollback coordination for delivery and derivatives.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reverses plugin-managed delivery changes safely.
 *
 * Rollback never deletes original source files. Global rollback disables the
 * delivery mapping; derivative cleanup is a separate, explicitly confirmed step.
 */
class NXWA_Rollback_Manager {

	/**
	 * Settings.
	 *
	 * @var NXWA_Settings
	 */
	private $settings;

	/**
	 * Converter (for derivative cleanup).
	 *
	 * @var NXWA_WebP_Converter
	 */
	private $converter;

	/**
	 * Activity log.
	 *
	 * @var NXWA_Activity_Log
	 */
	private $log;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Settings       $settings  Settings.
	 * @param NXWA_WebP_Converter $converter Converter.
	 * @param NXWA_Activity_Log   $log       Activity log.
	 */
	public function __construct( NXWA_Settings $settings, NXWA_WebP_Converter $converter, NXWA_Activity_Log $log ) {
		$this->settings  = $settings;
		$this->converter = $converter;
		$this->log       = $log;
	}

	/**
	 * Globally disable WebP delivery, restoring default WordPress behavior.
	 *
	 * @return array{ok:bool,message:string}
	 */
	public function disable_delivery() {
		$all                  = $this->settings->all();
		$all['delivery_mode'] = 'off';
		update_option( NXWA_Settings::OPTION, $all );

		$this->log->log( 'rollback', 'WebP delivery disabled; original delivery restored.', 0, NXWA_Activity_Log::INFO );

		return array(
			'ok'      => true,
			'message' => __( 'WebP delivery disabled. Original images are served again.', 'nexcode-webp-alt-auditor' ),
		);
	}

	/**
	 * Verify an attachment's original source file is still present and readable.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public function original_intact( $attachment_id ) {
		$file = get_attached_file( (int) $attachment_id );
		return (bool) ( $file && file_exists( $file ) && is_readable( $file ) );
	}

	/**
	 * Clean up derivatives for an attachment after verifying the original is intact.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array{ok:bool,removed:int,message:string}
	 */
	public function cleanup_attachment( $attachment_id ) {
		$attachment_id = (int) $attachment_id;

		if ( ! $this->original_intact( $attachment_id ) ) {
			return array(
				'ok'      => false,
				'removed' => 0,
				'message' => __( 'Refused: the original source file is missing or unreadable.', 'nexcode-webp-alt-auditor' ),
			);
		}

		$removed = $this->converter->delete_derivatives( $attachment_id );

		return array(
			'ok'      => true,
			'removed' => $removed,
			'message' => sprintf(
				/* translators: %d: number of derivative files removed. */
				_n( 'Removed %d WebP derivative. Original preserved.', 'Removed %d WebP derivatives. Original preserved.', $removed, 'nexcode-webp-alt-auditor' ),
				$removed
			),
		);
	}
}
