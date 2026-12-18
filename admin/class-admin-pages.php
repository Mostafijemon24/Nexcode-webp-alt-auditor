<?php
/**
 * Admin page renderers. Gathers real data and includes view partials.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the data context for each of the seven admin screens and renders the
 * corresponding view. All output escaping happens inside the view partials.
 */
class NXWA_Admin_Pages {

	/**
	 * Plugin container.
	 *
	 * @var NXWA_Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Plugin $plugin Plugin.
	 */
	public function __construct( NXWA_Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Include a view partial with a data context.
	 *
	 * @param string $view View file name (without extension).
	 * @param array  $data Data available to the view as $data.
	 * @return void
	 */
	private function view( $view, $data = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $data is read by the included view.
		if ( ! current_user_can( NXWA_Capabilities::REQUIRED_CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'nexcode-webp-alt-auditor' ) );
		}
		$file = NXWA_PLUGIN_DIR . 'admin/views/' . $view . '.php';
		if ( is_readable( $file ) ) {
			include $file;
		}
	}

	/**
	 * Overview dashboard.
	 *
	 * @return void
	 */
	public function render_overview() {
		$report = $this->plugin->capabilities->report();
		$queue  = $this->plugin->queue->status_counts();
		$audit  = $this->plugin->auditor->summary();
		$repo   = new NXWA_Attachment_Repository();
		$recent = $this->plugin->activity_log->query( array( 'per_page' => 8 ) );

		$this->view(
			'overview',
			array(
				'report'       => $report,
				'queue'        => $queue,
				'audit'        => $audit,
				'total_images' => $repo->count_images(),
				'converted'    => $repo->count_by_conversion_status( 'converted' ),
				'recent'       => $recent['items'],
				'delivery'     => $this->plugin->settings->get( 'delivery_mode', 'off' ),
				'auto'         => (bool) $this->plugin->settings->get( 'auto_convert', true ),
			)
		);
	}

	/**
	 * Image Converter screen.
	 *
	 * @return void
	 */
	public function render_converter() {
		$this->view(
			'converter',
			array(
				'report'   => $this->plugin->capabilities->report(),
				'settings' => $this->plugin->settings->all(),
				'queue'    => $this->plugin->queue->status_counts(),
				'recent'   => $this->plugin->queue->recent( 20 ),
			)
		);
	}

	/**
	 * Alt-Text Auditor screen.
	 *
	 * @return void
	 */
	public function render_auditor() {
		$repo       = new NXWA_Attachment_Repository();
		$paged      = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$alt_status = isset( $_GET['alt'] ) ? sanitize_key( wp_unslash( $_GET['alt'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$results = $repo->query(
			array(
				'per_page'   => 20,
				'page'       => $paged,
				'search'     => $search,
				'alt_status' => $alt_status,
				'mime'       => 'all',
			)
		);

		$this->view(
			'auditor',
			array(
				'summary'    => $this->plugin->auditor->summary(),
				'results'    => $results,
				'paged'      => $paged,
				'search'     => $search,
				'alt_status' => $alt_status,
				'heuristics' => (bool) $this->plugin->settings->get( 'review_heuristics', true ),
				'auditor'    => $this->plugin->auditor,
			)
		);
	}

	/**
	 * Image Inventory screen.
	 *
	 * @return void
	 */
	public function render_inventory() {
		$repo   = new NXWA_Attachment_Repository();
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$conv   = isset( $_GET['conv'] ) ? sanitize_key( wp_unslash( $_GET['conv'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$results = $repo->query(
			array(
				'per_page'          => 20,
				'page'              => $paged,
				'search'            => $search,
				'conversion_status' => $conv,
				'mime'              => 'all',
			)
		);

		$this->view(
			'inventory',
			array(
				'results' => $results,
				'paged'   => $paged,
				'search'  => $search,
				'conv'    => $conv,
			)
		);
	}

	/**
	 * Activity History screen.
	 *
	 * @return void
	 */
	public function render_activity() {
		$paged    = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$type     = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$severity = isset( $_GET['severity'] ) ? sanitize_key( wp_unslash( $_GET['severity'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$log = $this->plugin->activity_log->query(
			array(
				'per_page' => 30,
				'page'     => $paged,
				'type'     => $type,
				'severity' => $severity,
			)
		);

		$this->view(
			'activity',
			array(
				'log'      => $log,
				'paged'    => $paged,
				'type'     => $type,
				'severity' => $severity,
				'per_page' => 30,
			)
		);
	}

	/**
	 * Settings screen.
	 *
	 * @return void
	 */
	public function render_settings() {
		$this->view(
			'settings',
			array(
				'settings' => $this->plugin->settings->all(),
				'report'   => $this->plugin->capabilities->report(),
			)
		);
	}

	/**
	 * Diagnostics screen.
	 *
	 * @return void
	 */
	public function render_diagnostics() {
		$diagnostics = new NXWA_Diagnostics( $this->plugin->capabilities );
		$this->view(
			'diagnostics',
			array(
				'checks' => $diagnostics->run(),
			)
		);
	}

	/**
	 * Shared page header component.
	 *
	 * @param string $title    Page title.
	 * @param string $subtitle Short description.
	 * @return void
	 */
	public static function header( $title, $subtitle = '' ) {
		echo '<div class="nxwa-header">';
		echo '<div class="nxwa-header-text">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		if ( '' !== $subtitle ) {
			echo '<p class="nxwa-subtitle">' . esc_html( $subtitle ) . '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * Render a status badge.
	 *
	 * @param string $status Status key.
	 * @return string
	 */
	public static function badge( $status ) {
		$map   = array(
			'converted'     => array( 'ok', __( 'Converted', 'nexcode-webp-alt-auditor' ) ),
			'not_processed' => array( 'neutral', __( 'Not processed', 'nexcode-webp-alt-auditor' ) ),
			'queued'        => array( 'info', __( 'Queued', 'nexcode-webp-alt-auditor' ) ),
			'processing'    => array( 'info', __( 'Processing', 'nexcode-webp-alt-auditor' ) ),
			'failed'        => array( 'error', __( 'Failed', 'nexcode-webp-alt-auditor' ) ),
			'unsupported'   => array( 'neutral', __( 'Unsupported', 'nexcode-webp-alt-auditor' ) ),
			'skipped'       => array( 'warn', __( 'Skipped', 'nexcode-webp-alt-auditor' ) ),
			'missing'       => array( 'error', __( 'Missing alt', 'nexcode-webp-alt-auditor' ) ),
			'empty'         => array( 'warn', __( 'Empty alt', 'nexcode-webp-alt-auditor' ) ),
			'present'       => array( 'ok', __( 'Alt present', 'nexcode-webp-alt-auditor' ) ),
			'needs_review'  => array( 'warn', __( 'Needs review', 'nexcode-webp-alt-auditor' ) ),
		);
		$entry = isset( $map[ $status ] ) ? $map[ $status ] : array( 'neutral', $status );
		return '<span class="nxwa-badge nxwa-badge-' . esc_attr( $entry[0] ) . '">' . esc_html( $entry[1] ) . '</span>';
	}
}
