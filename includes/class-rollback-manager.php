<?php
/**
 * Rollback coordination for delivery and derivatives.
 *
 * @package Clean_WebP_Alt_Auditor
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
class CWAA_Rollback_Manager {

	/**
	 * Settings.
	 *
	 * @var CWAA_Settings
	 */
	private $settings;

	/**
	 * Converter (for derivative cleanup).
	 *
	 * @var CWAA_WebP_Converter
	 */
	private $converter;

	/**
	 * Activity log.
	 *
	 * @var CWAA_Activity_Log
	 */
	private $log;

	/**
	 * Constructor.
	 *
	 * @param CWAA_Settings     $settings  Settings.
	 * @param CWAA_WebP_Converter $converter Converter.
	 * @param CWAA_Activity_Log $log       Activity log.
	 */
	public function __construct( CWAA_Settings $settings, CWAA_WebP_Converter $converter, CWAA_Activity_Log $log ) {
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
		update_option( CWAA_Settings::OPTION, $all );

		$this->log->log( 'rollback', 'WebP delivery disabled; original delivery restored.', 0, CWAA_Activity_Log::INFO );

		return array(
			'ok'      => true,
			'message' => __( 'WebP delivery disabled. Original images are served again.', 'clean-webp-alt-auditor' ),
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
				'message' => __( 'Refused: the original source file is missing or unreadable.', 'clean-webp-alt-auditor' ),
			);
		}

		$removed = $this->converter->delete_derivatives( $attachment_id );

		return array(
			'ok'      => true,
			'removed' => $removed,
			'message' => sprintf(
				/* translators: %d: number of derivative files removed. */
				_n( 'Removed %d WebP derivative. Original preserved.', 'Removed %d WebP derivatives. Original preserved.', $removed, 'clean-webp-alt-auditor' ),
				$removed
			),
		);
	}
}
