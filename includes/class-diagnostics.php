<?php
/**
 * Environment diagnostics.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs real server/WordPress checks. Never exposes sensitive server paths or
 * secrets; messages are generic and actionable.
 */
class NXWA_Diagnostics {

	const PASS        = 'pass';
	const WARN        = 'warn';
	const FAIL        = 'fail';
	const UNSUPPORTED = 'unsupported';

	/**
	 * Capabilities.
	 *
	 * @var NXWA_Capabilities
	 */
	private $capabilities;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Capabilities $capabilities Capabilities.
	 */
	public function __construct( NXWA_Capabilities $capabilities ) {
		$this->capabilities = $capabilities;
	}

	/**
	 * Run all checks.
	 *
	 * @return array<int,array{id:string,label:string,state:string,detail:string}>
	 */
	public function run() {
		$report = $this->capabilities->report();
		$checks = array();

		$checks[] = $this->check(
			'wp_version',
			__( 'WordPress version', 'nexcode-webp-alt-auditor' ),
			version_compare( $report['wp_version'], NXWA_MIN_WP, '>=' ) ? self::PASS : self::WARN,
			$report['wp_version']
		);

		$checks[] = $this->check(
			'php_version',
			__( 'PHP version', 'nexcode-webp-alt-auditor' ),
			version_compare( $report['php_version'], NXWA_MIN_PHP, '>=' ) ? self::PASS : self::FAIL,
			$report['php_version']
		);

		$checks[] = $this->check(
			'plugin_version',
			__( 'Plugin version', 'nexcode-webp-alt-auditor' ),
			self::PASS,
			NXWA_VERSION
		);

		$checks[] = $this->check(
			'gd',
			__( 'GD extension', 'nexcode-webp-alt-auditor' ),
			$report['gd_loaded'] ? self::PASS : self::WARN,
			$report['gd_loaded'] ? __( 'Loaded', 'nexcode-webp-alt-auditor' ) : __( 'Not loaded', 'nexcode-webp-alt-auditor' )
		);

		$checks[] = $this->check(
			'gd_webp',
			__( 'GD WebP encoding', 'nexcode-webp-alt-auditor' ),
			$report['gd_webp'] ? self::PASS : self::WARN,
			$report['gd_webp'] ? __( 'Supported', 'nexcode-webp-alt-auditor' ) : __( 'Not supported', 'nexcode-webp-alt-auditor' )
		);

		$checks[] = $this->check(
			'imagick',
			__( 'Imagick extension', 'nexcode-webp-alt-auditor' ),
			$report['imagick_loaded'] ? self::PASS : self::UNSUPPORTED,
			$report['imagick_loaded'] ? __( 'Loaded', 'nexcode-webp-alt-auditor' ) : __( 'Not loaded (optional)', 'nexcode-webp-alt-auditor' )
		);

		$checks[] = $this->check(
			'imagick_webp',
			__( 'Imagick WebP encoding', 'nexcode-webp-alt-auditor' ),
			$report['imagick_webp'] ? self::PASS : self::UNSUPPORTED,
			$report['imagick_webp'] ? __( 'Supported', 'nexcode-webp-alt-auditor' ) : __( 'Not available', 'nexcode-webp-alt-auditor' )
		);

		$checks[] = $this->check(
			'convert',
			__( 'WebP conversion capability', 'nexcode-webp-alt-auditor' ),
			$report['can_convert'] ? self::PASS : self::FAIL,
			$report['can_convert']
				/* translators: %s: engine name. */
				? sprintf( __( 'Available via %s', 'nexcode-webp-alt-auditor' ), $report['preferred_engine'] )
				: __( 'No WebP-capable engine detected. Conversion is disabled.', 'nexcode-webp-alt-auditor' )
		);

		// Writable uploads directory.
		$uploads  = wp_get_upload_dir();
		$writable = empty( $uploads['error'] ) && wp_is_writable( $uploads['basedir'] );
		$checks[] = $this->check(
			'storage',
			__( 'Uploads directory writable', 'nexcode-webp-alt-auditor' ),
			$writable ? self::PASS : self::FAIL,
			$writable ? __( 'Writable', 'nexcode-webp-alt-auditor' ) : __( 'Not writable', 'nexcode-webp-alt-auditor' )
		);

		// Required PHP functions.
		$fns      = array( 'getimagesize' );
		$missing  = array_filter(
			$fns,
			static function ( $function_name ) {
				return ! function_exists( $function_name );
			}
		);
		$checks[] = $this->check(
			'php_functions',
			__( 'Required PHP functions', 'nexcode-webp-alt-auditor' ),
			empty( $missing ) ? self::PASS : self::FAIL,
			empty( $missing ) ? __( 'Available', 'nexcode-webp-alt-auditor' ) : implode( ', ', $missing )
		);

		// WP-Cron status.
		$cron_disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$checks[]      = $this->check(
			'cron',
			__( 'WP-Cron', 'nexcode-webp-alt-auditor' ),
			$cron_disabled ? self::WARN : self::PASS,
			$cron_disabled
				? __( 'Disabled. Configure a real system cron for reliable batch processing.', 'nexcode-webp-alt-auditor' )
				: __( 'Enabled (depends on site traffic unless a system cron is configured).', 'nexcode-webp-alt-auditor' )
		);

		return $checks;
	}

	/**
	 * Build a check row.
	 *
	 * @param string $id     Check id.
	 * @param string $label  Label.
	 * @param string $state  State constant.
	 * @param string $detail Detail text.
	 * @return array{id:string,label:string,state:string,detail:string}
	 */
	private function check( $id, $label, $state, $detail ) {
		return array(
			'id'     => $id,
			'label'  => $label,
			'state'  => $state,
			'detail' => (string) $detail,
		);
	}
}
