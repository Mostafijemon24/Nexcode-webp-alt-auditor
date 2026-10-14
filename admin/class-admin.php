<?php
/**
 * Admin controller: menus, assets, and screen routing.
 *
 * @package Clean_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the admin menu, loads assets only on plugin screens, and wires up
 * the page renderer and AJAX actions.
 */
class CWAA_Admin {

	/**
	 * Top-level menu slug.
	 */
	const MENU_SLUG = 'cwaa-overview';

	/**
	 * Plugin container.
	 *
	 * @var CWAA_Plugin
	 */
	private $plugin;

	/**
	 * Page renderer.
	 *
	 * @var CWAA_Admin_Pages
	 */
	private $pages;

	/**
	 * AJAX actions.
	 *
	 * @var CWAA_Admin_Actions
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
	 * @param CWAA_Plugin $plugin Plugin container.
	 */
	public function __construct( CWAA_Plugin $plugin ) {
		$this->plugin  = $plugin;
		$this->pages   = new CWAA_Admin_Pages( $plugin );
		$this->actions = new CWAA_Admin_Actions( $plugin );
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
		$cap = CWAA_Capabilities::REQUIRED_CAP;

		$this->hooks[] = add_menu_page(
			__( 'Clean WebP & Alt Auditor', 'clean-webp-alt-auditor' ),
			__( 'WebP & Alt', 'clean-webp-alt-auditor' ),
			$cap,
			self::MENU_SLUG,
			array( $this->pages, 'render_overview' ),
			'dashicons-images-alt2',
			81
		);

		$submenus = array(
			array( self::MENU_SLUG, __( 'Overview', 'clean-webp-alt-auditor' ), __( 'Overview', 'clean-webp-alt-auditor' ), array( $this->pages, 'render_overview' ) ),
			array( 'cwaa-converter', __( 'Image Converter', 'clean-webp-alt-auditor' ), __( 'Image Converter', 'clean-webp-alt-auditor' ), array( $this->pages, 'render_converter' ) ),
			array( 'cwaa-auditor', __( 'Alt-Text Auditor', 'clean-webp-alt-auditor' ), __( 'Alt-Text Auditor', 'clean-webp-alt-auditor' ), array( $this->pages, 'render_auditor' ) ),
			array( 'cwaa-inventory', __( 'Image Inventory', 'clean-webp-alt-auditor' ), __( 'Image Inventory', 'clean-webp-alt-auditor' ), array( $this->pages, 'render_inventory' ) ),
			array( 'cwaa-activity', __( 'Activity History', 'clean-webp-alt-auditor' ), __( 'Activity', 'clean-webp-alt-auditor' ), array( $this->pages, 'render_activity' ) ),
			array( 'cwaa-settings', __( 'Settings', 'clean-webp-alt-auditor' ), __( 'Settings', 'clean-webp-alt-auditor' ), array( $this->pages, 'render_settings' ) ),
			array( 'cwaa-diagnostics', __( 'Diagnostics', 'clean-webp-alt-auditor' ), __( 'Diagnostics', 'clean-webp-alt-auditor' ), array( $this->pages, 'render_diagnostics' ) ),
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
			'cwaa-admin',
			CWAA_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			CWAA_VERSION
		);

		wp_enqueue_script(
			'cwaa-admin',
			CWAA_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery', 'wp-i18n' ),
			CWAA_VERSION,
			true
		);

		wp_set_script_translations( 'cwaa-admin', 'clean-webp-alt-auditor' );

		wp_localize_script(
			'cwaa-admin',
			'cwaaData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( CWAA_Admin_Actions::NONCE ),
				'strings' => array(
					'confirmBulk'    => __( 'Apply this change to all selected images? This cannot be undone automatically.', 'clean-webp-alt-auditor' ),
					'confirmCleanup' => __( 'Delete plugin-generated WebP derivatives for this image? Original files are always preserved.', 'clean-webp-alt-auditor' ),
					'working'        => __( 'Working…', 'clean-webp-alt-auditor' ),
					'done'           => __( 'Done', 'clean-webp-alt-auditor' ),
					'error'          => __( 'Something went wrong. Please try again.', 'clean-webp-alt-auditor' ),
				),
			)
		);
	}
}
