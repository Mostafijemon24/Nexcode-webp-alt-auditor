<?php
/**
 * Admin controller: menus, assets, and screen routing.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the admin menu, loads assets only on plugin screens, and wires up
 * the page renderer and AJAX actions.
 */
class NXWA_Admin {

	/**
	 * Top-level menu slug.
	 */
	const MENU_SLUG = 'nxwa-overview';

	/**
	 * Plugin container.
	 *
	 * @var NXWA_Plugin
	 */
	private $plugin;

	/**
	 * Page renderer.
	 *
	 * @var NXWA_Admin_Pages
	 */
	private $pages;

	/**
	 * AJAX actions.
	 *
	 * @var NXWA_Admin_Actions
	 */
	private $actions;

	/**
	 * Known plugin screen hook suffixes.
	 *
	 * @var string[]
	 */
	private $hooks = array();

	/**
	 * Constructor.
	 *
	 * @param NXWA_Plugin $plugin Plugin container.
	 */
	public function __construct( NXWA_Plugin $plugin ) {
		$this->plugin  = $plugin;
		$this->pages   = new NXWA_Admin_Pages( $plugin );
		$this->actions = new NXWA_Admin_Actions( $plugin );
	}

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this->plugin->settings, 'register' ) );
		$this->actions->register();
	}

	/**
	 * Register the plugin admin menu and submenus.
	 *
	 * @return void
	 */
	public function register_menu() {
		$cap = NXWA_Capabilities::REQUIRED_CAP;

		$this->hooks[] = add_menu_page(
			__( 'Nexcode WebP & Alt Auditor', 'nexcode-webp-alt-auditor' ),
			__( 'WebP & Alt', 'nexcode-webp-alt-auditor' ),
			$cap,
			self::MENU_SLUG,
			array( $this->pages, 'render_overview' ),
			'dashicons-images-alt2',
			81
		);

		$submenus = array(
			array( self::MENU_SLUG, __( 'Overview', 'nexcode-webp-alt-auditor' ), __( 'Overview', 'nexcode-webp-alt-auditor' ), array( $this->pages, 'render_overview' ) ),
			array( 'nxwa-converter', __( 'Image Converter', 'nexcode-webp-alt-auditor' ), __( 'Image Converter', 'nexcode-webp-alt-auditor' ), array( $this->pages, 'render_converter' ) ),
			array( 'nxwa-auditor', __( 'Alt-Text Auditor', 'nexcode-webp-alt-auditor' ), __( 'Alt-Text Auditor', 'nexcode-webp-alt-auditor' ), array( $this->pages, 'render_auditor' ) ),
			array( 'nxwa-inventory', __( 'Image Inventory', 'nexcode-webp-alt-auditor' ), __( 'Image Inventory', 'nexcode-webp-alt-auditor' ), array( $this->pages, 'render_inventory' ) ),
			array( 'nxwa-activity', __( 'Activity History', 'nexcode-webp-alt-auditor' ), __( 'Activity', 'nexcode-webp-alt-auditor' ), array( $this->pages, 'render_activity' ) ),
			array( 'nxwa-settings', __( 'Settings', 'nexcode-webp-alt-auditor' ), __( 'Settings', 'nexcode-webp-alt-auditor' ), array( $this->pages, 'render_settings' ) ),
			array( 'nxwa-diagnostics', __( 'Diagnostics', 'nexcode-webp-alt-auditor' ), __( 'Diagnostics', 'nexcode-webp-alt-auditor' ), array( $this->pages, 'render_diagnostics' ) ),
		);

		foreach ( $submenus as $sm ) {
			$this->hooks[] = add_submenu_page( self::MENU_SLUG, $sm[1], $sm[2], $cap, $sm[0], $sm[3] );
		}
	}

	/**
	 * Enqueue assets only on this plugin's screens.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, $this->hooks, true ) ) {
			return;
		}

		wp_enqueue_style(
			'nxwa-admin',
			NXWA_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			NXWA_VERSION
		);

		wp_enqueue_script(
			'nxwa-admin',
			NXWA_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery', 'wp-i18n' ),
			NXWA_VERSION,
			true
		);

		wp_set_script_translations( 'nxwa-admin', 'nexcode-webp-alt-auditor' );

		wp_localize_script(
			'nxwa-admin',
			'nxwaData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( NXWA_Admin_Actions::NONCE ),
				'strings' => array(
					'confirmBulk'    => __( 'Apply this change to all selected images? This cannot be undone automatically.', 'nexcode-webp-alt-auditor' ),
					'confirmCleanup' => __( 'Delete plugin-generated WebP derivatives for this image? Original files are always preserved.', 'nexcode-webp-alt-auditor' ),
					'working'        => __( 'Working…', 'nexcode-webp-alt-auditor' ),
					'done'           => __( 'Done', 'nexcode-webp-alt-auditor' ),
					'error'          => __( 'Something went wrong. Please try again.', 'nexcode-webp-alt-auditor' ),
				),
			)
		);
	}
}
