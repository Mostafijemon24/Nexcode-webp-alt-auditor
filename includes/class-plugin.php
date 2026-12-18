<?php
/**
 * Main plugin orchestrator.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires together every subsystem and registers WordPress hooks.
 *
 * Image conversion, WebP delivery, and alt-text auditing are deliberately kept
 * as independent subsystems so each can be enabled, tested, and reasoned about
 * on its own (see docs/ARCHITECTURE.md).
 */
final class NXWA_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var NXWA_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings service.
	 *
	 * @var NXWA_Settings
	 */
	public $settings;

	/**
	 * Server capability detector.
	 *
	 * @var NXWA_Capabilities
	 */
	public $capabilities;

	/**
	 * Activity log service.
	 *
	 * @var NXWA_Activity_Log
	 */
	public $activity_log;

	/**
	 * WebP converter.
	 *
	 * @var NXWA_WebP_Converter
	 */
	public $converter;

	/**
	 * Conversion queue.
	 *
	 * @var NXWA_Conversion_Queue
	 */
	public $queue;

	/**
	 * Background worker.
	 *
	 * @var NXWA_Conversion_Worker
	 */
	public $worker;

	/**
	 * Frontend delivery.
	 *
	 * @var NXWA_WebP_Delivery
	 */
	public $delivery;

	/**
	 * Alt-text auditor.
	 *
	 * @var NXWA_Alt_Auditor
	 */
	public $auditor;

	/**
	 * Admin controller.
	 *
	 * @var NXWA_Admin|null
	 */
	public $admin = null;

	/**
	 * Whether run() has already executed.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return NXWA_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Build subsystems. Construction has no side effects on WordPress state.
	 */
	private function __construct() {
		$this->settings     = new NXWA_Settings();
		$this->capabilities = new NXWA_Capabilities();
		$this->activity_log = new NXWA_Activity_Log();
		$this->converter    = new NXWA_WebP_Converter( $this->settings, $this->capabilities, $this->activity_log );
		$this->queue        = new NXWA_Conversion_Queue();
		$this->worker       = new NXWA_Conversion_Worker( $this->queue, $this->converter, $this->settings, $this->activity_log );
		$this->delivery     = new NXWA_WebP_Delivery( $this->settings );
		$this->auditor      = new NXWA_Alt_Auditor( $this->settings, $this->activity_log );
	}

	/**
	 * Register hooks. Idempotent.
	 *
	 * @return void
	 */
	public function run() {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// Run deferred migrations if the stored DB version is behind.
		add_action( 'admin_init', array( 'NXWA_Activator', 'maybe_upgrade' ) );

		// Conversion subsystem.
		$this->converter->register();
		$this->worker->register();

		// Delivery subsystem (frontend). Only active when explicitly enabled.
		$this->delivery->register();

		// Alt-text auditor needs no frontend hooks; admin only.

		// Admin UI.
		if ( is_admin() ) {
			$this->admin = new NXWA_Admin( $this );
			$this->admin->register();
		}
	}
}
