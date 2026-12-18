<?php
/**
 * Settings storage, defaults, and server-side validation.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All plugin configuration lives in a single option array (nxwa_settings).
 *
 * Every value is validated and clamped server-side in sanitize(); the admin
 * interface cannot set arbitrary filesystem paths, memory limits, or unbounded
 * processing values.
 */
class NXWA_Settings {

	/**
	 * Option key.
	 */
	const OPTION = 'nxwa_settings';

	/**
	 * Settings API group.
	 */
	const GROUP = 'nxwa_settings_group';

	/**
	 * Hard safety bounds enforced regardless of UI input.
	 */
	const QUALITY_MIN          = 40;
	const QUALITY_MAX          = 100;
	const BATCH_MIN            = 1;
	const BATCH_MAX            = 50;
	const MAX_FILESIZE_MB_CEIL = 64;   // Absolute ceiling for the configurable source-size limit.
	const MAX_DIMENSION_CEIL   = 12000; // Absolute ceiling for a single edge.

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			// General.
			'auto_convert'       => true,
			'admin_notices'      => true,

			// WebP conversion.
			'quality'            => 82,
			'source_formats'     => array( 'image/jpeg', 'image/png' ),
			'convert_thumbnails' => true,
			'keep_original'      => true, // Non-negotiable default; UI cannot set to false without explicit confirm flow.
			'max_source_mb'      => 16,
			'max_dimension'      => 8000,
			'skip_if_larger'     => true, // If WebP ends up larger than source, discard derivative.

			// Delivery (frontend). Conversion-only by default — delivery is opt-in.
			'delivery_mode'      => 'off', // off | picture | rewrite.

			// Alt-text auditing.
			'audit_scope'        => 'image', // Which attachments to audit.
			'review_heuristics'  => true,

			// Processing.
			'batch_size'         => 10,
			'max_attempts'       => 3,

			// Privacy & logs.
			'log_level'          => 'info', // off | error | info | debug.
			'log_retention_days' => 30,

			// Advanced.
			'debug_mode'         => false,
		);
	}

	/**
	 * Install defaults on activation without clobbering existing settings.
	 *
	 * @return void
	 */
	public static function install_defaults() {
		$existing = get_option( self::OPTION, null );
		if ( null === $existing ) {
			add_option( self::OPTION, self::defaults() );
		} else {
			// Merge any new keys from a plugin update.
			update_option( self::OPTION, wp_parse_args( $existing, self::defaults() ) );
		}
	}

	/**
	 * Retrieve all settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public function all() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return wp_parse_args( $stored, self::defaults() );
	}

	/**
	 * Retrieve a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public function get( $key, $fallback = null ) {
		$all = $this->all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Register the option with the WordPress Settings API.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Validate and clamp a full settings payload.
	 *
	 * @param mixed $input Raw submitted value.
	 * @return array<string,mixed>
	 */
	public function sanitize( $input ) {
		$defaults = self::defaults();
		$current  = $this->all();
		$out      = $current;

		if ( ! is_array( $input ) ) {
			return $current;
		}

		// Booleans.
		foreach ( array( 'auto_convert', 'admin_notices', 'convert_thumbnails', 'skip_if_larger', 'review_heuristics', 'debug_mode' ) as $flag ) {
			$out[ $flag ] = ! empty( $input[ $flag ] );
		}

		// keep_original: explicit guard. Only allow disabling when a confirm token is present.
		if ( isset( $input['keep_original'] ) && empty( $input['keep_original'] ) && ! empty( $input['confirm_delete_originals'] ) ) {
			$out['keep_original'] = false;
		} else {
			$out['keep_original'] = true;
		}

		// Quality (clamped).
		if ( isset( $input['quality'] ) ) {
			$quality        = absint( $input['quality'] );
			$out['quality'] = max( self::QUALITY_MIN, min( self::QUALITY_MAX, $quality ) );
		}

		// Source formats (whitelist).
		$allowed_formats = array( 'image/jpeg', 'image/png' );
		if ( isset( $input['source_formats'] ) && is_array( $input['source_formats'] ) ) {
			$formats               = array_values( array_intersect( $allowed_formats, array_map( 'sanitize_text_field', $input['source_formats'] ) ) );
			$out['source_formats'] = ! empty( $formats ) ? $formats : $defaults['source_formats'];
		}

		// Max source size (MB), clamped.
		if ( isset( $input['max_source_mb'] ) ) {
			$mb                   = absint( $input['max_source_mb'] );
			$out['max_source_mb'] = max( 1, min( self::MAX_FILESIZE_MB_CEIL, $mb ) );
		}

		// Max dimension, clamped.
		if ( isset( $input['max_dimension'] ) ) {
			$dim                  = absint( $input['max_dimension'] );
			$out['max_dimension'] = max( 256, min( self::MAX_DIMENSION_CEIL, $dim ) );
		}

		// Delivery mode (whitelist).
		if ( isset( $input['delivery_mode'] ) ) {
			$mode                 = sanitize_key( $input['delivery_mode'] );
			$out['delivery_mode'] = in_array( $mode, array( 'off', 'picture', 'rewrite' ), true ) ? $mode : 'off';
		}

		// Audit scope (whitelist).
		if ( isset( $input['audit_scope'] ) ) {
			$scope              = sanitize_key( $input['audit_scope'] );
			$out['audit_scope'] = in_array( $scope, array( 'image', 'all' ), true ) ? $scope : 'image';
		}

		// Batch size (clamped).
		if ( isset( $input['batch_size'] ) ) {
			$batch             = absint( $input['batch_size'] );
			$out['batch_size'] = max( self::BATCH_MIN, min( self::BATCH_MAX, $batch ) );
		}

		// Max attempts (clamped).
		if ( isset( $input['max_attempts'] ) ) {
			$attempts            = absint( $input['max_attempts'] );
			$out['max_attempts'] = max( 1, min( 10, $attempts ) );
		}

		// Log level (whitelist).
		if ( isset( $input['log_level'] ) ) {
			$level            = sanitize_key( $input['log_level'] );
			$out['log_level'] = in_array( $level, array( 'off', 'error', 'info', 'debug' ), true ) ? $level : 'info';
		}

		// Log retention (clamped).
		if ( isset( $input['log_retention_days'] ) ) {
			$days                      = absint( $input['log_retention_days'] );
			$out['log_retention_days'] = max( 1, min( 365, $days ) );
		}

		return $out;
	}
}
