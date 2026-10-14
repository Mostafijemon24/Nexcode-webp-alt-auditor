<?php
/**
 * Server image-processing capability detection.
 *
 * @package Clean_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detects real GD / Imagick WebP capabilities before any option is offered.
 *
 * Principle: never advertise an unsupported option. The admin UI uses this
 * class to decide which conversion engines and formats are actually usable.
 */
class CWAA_Capabilities {

	/**
	 * Required WordPress capability for all privileged plugin actions.
	 */
	const REQUIRED_CAP = 'manage_options';

	/**
	 * Cached capability report.
	 *
	 * @var array<string,mixed>|null
	 */
	private $cache = null;

	/**
	 * Whether the current user may manage the plugin.
	 *
	 * @return bool
	 */
	public function current_user_can_manage() {
		return current_user_can( self::REQUIRED_CAP );
	}

	/**
	 * Whether GD is loaded and can encode WebP.
	 *
	 * @return bool
	 */
	public function gd_supports_webp() {
		if ( ! function_exists( 'gd_info' ) || ! function_exists( 'imagewebp' ) ) {
			return false;
		}
		$info = gd_info();
		return ! empty( $info['WebP Support'] );
	}

	/**
	 * Whether Imagick is loaded and lists WEBP as a supported format.
	 *
	 * @return bool
	 */
	public function imagick_supports_webp() {
		if ( ! class_exists( 'Imagick' ) ) {
			return false;
		}
		try {
			$formats = Imagick::queryFormats( 'WEBP' );
		} catch ( Exception $e ) {
			return false;
		}
		return ! empty( $formats );
	}

	/**
	 * Whether any engine can produce WebP.
	 *
	 * @return bool
	 */
	public function can_convert() {
		return $this->gd_supports_webp() || $this->imagick_supports_webp();
	}

	/**
	 * Preferred engine identifier: 'imagick', 'gd', or '' when none.
	 *
	 * Imagick is preferred when available because it generally offers better
	 * quality control and metadata handling.
	 *
	 * @return string
	 */
	public function preferred_engine() {
		if ( $this->imagick_supports_webp() ) {
			return 'imagick';
		}
		if ( $this->gd_supports_webp() ) {
			return 'gd';
		}
		return '';
	}

	/**
	 * Full capability report used by Diagnostics and the admin UI.
	 *
	 * @return array<string,mixed>
	 */
	public function report() {
		if ( null !== $this->cache ) {
			return $this->cache;
		}

		$this->cache = array(
			'php_version'          => PHP_VERSION,
			'wp_version'           => get_bloginfo( 'version' ),
			'gd_loaded'            => extension_loaded( 'gd' ),
			'gd_webp'              => $this->gd_supports_webp(),
			'imagick_loaded'       => class_exists( 'Imagick' ),
			'imagick_webp'         => $this->imagick_supports_webp(),
			'preferred_engine'     => $this->preferred_engine(),
			'can_convert'          => $this->can_convert(),
			'memory_limit'         => ini_get( 'memory_limit' ),
			'max_execution_time'   => ini_get( 'max_execution_time' ),
			'getimagesize'         => function_exists( 'getimagesize' ),
			'finfo'                => class_exists( 'finfo' ),
		);

		return $this->cache;
	}
}
