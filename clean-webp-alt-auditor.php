<?php
/**
 * Plugin Name:       Clean WebP & Alt Auditor
 * Plugin URI:        https://github.com/mostafijemon/clean-webp-alt-auditor
 * Description:       Local WebP image converter and alternative-text auditor. Converts JPEG/PNG uploads to WebP while preserving originals, processes existing libraries in bounded batches, and audits Media Library alt text (missing vs. intentionally empty vs. present). No external APIs required.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Mostafijemon
 * Author URI:        https://github.com/mostafijemon
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clean-webp-alt-auditor
 * Domain Path:       /languages
 *
 * @package Clean_WebP_Alt_Auditor
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version. Bump on every release; drives migrations and asset cache-busting.
 */
if ( ! defined( 'CWAA_VERSION' ) ) {
	define( 'CWAA_VERSION', '1.0.1' );
}

/**
 * Minimum WordPress / PHP versions declared for runtime guards.
 */
define( 'CWAA_MIN_WP', '6.2' );
define( 'CWAA_MIN_PHP', '7.4' );

/**
 * Absolute path and URL helpers.
 */
define( 'CWAA_PLUGIN_FILE', __FILE__ );
define( 'CWAA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CWAA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CWAA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Simple PSR-ish autoloader mapping our class names to file paths.
 *
 * Class names use the form `CWAA_Something` and live in files named
 * `class-something.php` inside `includes/` or `admin/`.
 *
 * @param string $class Fully qualified class name.
 * @return void
 */
spl_autoload_register(
	static function ( $class ) {
		if ( 0 !== strpos( $class, 'CWAA_' ) ) {
			return;
		}

		$relative = strtolower( substr( $class, strlen( 'CWAA_' ) ) );
		$relative = str_replace( '_', '-', $relative );
		$filename = 'class-' . $relative . '.php';

		$candidates = array(
			CWAA_PLUGIN_DIR . 'includes/' . $filename,
			CWAA_PLUGIN_DIR . 'admin/' . $filename,
		);

		foreach ( $candidates as $file ) {
			if ( is_readable( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
);

register_activation_hook( __FILE__, array( 'CWAA_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CWAA_Deactivator', 'deactivate' ) );

/**
 * Boot the plugin once all plugins are loaded.
 *
 * @return void
 */
function cwaa_bootstrap() {
	// Compatibility guard: fail safe with an admin notice instead of a fatal error.
	if ( version_compare( PHP_VERSION, CWAA_MIN_PHP, '<' ) ) {
		add_action(
			'admin_notices',
			static function () {
				echo '<div class="notice notice-error"><p>';
				echo esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: current PHP version. */
						__( 'Clean WebP & Alt Auditor requires PHP %1$s or higher. You are running %2$s.', 'clean-webp-alt-auditor' ),
						CWAA_MIN_PHP,
						PHP_VERSION
					)
				);
				echo '</p></div>';
			}
		);
		return;
	}

	CWAA_Plugin::instance()->run();
}
add_action( 'plugins_loaded', 'cwaa_bootstrap' );
