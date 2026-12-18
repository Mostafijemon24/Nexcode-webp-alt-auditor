<?php
/**
 * Overview dashboard view.
 *
 * @package Nexcode_WebP_Alt_Auditor
 * @var array $data Context from NXWA_Admin_Pages::render_overview().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nxwa_report       = $data['report'];
$nxwa_queue        = $data['queue'];
$nxwa_audit        = $data['audit'];
$nxwa_total_images = (int) $data['total_images'];
$nxwa_recent       = $data['recent'];
$nxwa_converted    = isset( $data['converted'] ) ? (int) $data['converted'] : 0;
$nxwa_pending      = ( isset( $nxwa_queue['queued'] ) ? (int) $nxwa_queue['queued'] : 0 ) + ( isset( $nxwa_queue['processing'] ) ? (int) $nxwa_queue['processing'] : 0 );
$nxwa_failed       = isset( $nxwa_queue['failed'] ) ? (int) $nxwa_queue['failed'] : 0;
?>
<div class="wrap nxwa-wrap">
	<?php NXWA_Admin_Pages::header( __( 'Nexcode WebP & Alt Auditor', 'nexcode-webp-alt-auditor' ), __( 'Local WebP conversion and alternative-text auditing.', 'nexcode-webp-alt-auditor' ) ); ?>

	<div class="nxwa-toolbar">
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=nxwa-converter' ) ); ?>"><?php esc_html_e( 'Open Image Converter', 'nexcode-webp-alt-auditor' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=nxwa-auditor' ) ); ?>"><?php esc_html_e( 'Open Alt-Text Auditor', 'nexcode-webp-alt-auditor' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=nxwa-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'nexcode-webp-alt-auditor' ); ?></a>
	</div>

	<?php if ( empty( $nxwa_report['can_convert'] ) ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php esc_html_e( 'No WebP-capable image engine (GD or Imagick) was detected. Conversion is disabled until the server provides one. See Diagnostics.', 'nexcode-webp-alt-auditor' ); ?>
		</p></div>
	<?php endif; ?>

	<h2 class="screen-reader-text"><?php esc_html_e( 'Summary metrics', 'nexcode-webp-alt-auditor' ); ?></h2>
	<div class="nxwa-metrics">
		<div class="nxwa-metric">
			<span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_total_images ) ); ?></span>
			<span class="nxwa-metric-label"><?php esc_html_e( 'Image attachments', 'nexcode-webp-alt-auditor' ); ?></span>
		</div>
		<div class="nxwa-metric">
			<span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_converted ) ); ?></span>
			<span class="nxwa-metric-label"><?php esc_html_e( 'Images converted to WebP', 'nexcode-webp-alt-auditor' ); ?></span>
		</div>
		<div class="nxwa-metric">
			<span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_pending ) ); ?></span>
			<span class="nxwa-metric-label"><?php esc_html_e( 'Awaiting conversion', 'nexcode-webp-alt-auditor' ); ?></span>
		</div>
		<div class="nxwa-metric <?php echo $nxwa_failed > 0 ? 'nxwa-metric-alert' : ''; ?>">
			<span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_failed ) ); ?></span>
			<span class="nxwa-metric-label"><?php esc_html_e( 'Conversion failures', 'nexcode-webp-alt-auditor' ); ?></span>
		</div>
		<div class="nxwa-metric <?php echo $nxwa_audit['missing'] > 0 ? 'nxwa-metric-alert' : ''; ?>">
			<span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_audit['missing'] ) ); ?></span>
			<span class="nxwa-metric-label"><?php esc_html_e( 'Missing alt metadata', 'nexcode-webp-alt-auditor' ); ?></span>
		</div>
		<div class="nxwa-metric">
			<span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_audit['empty'] ) ); ?></span>
			<span class="nxwa-metric-label"><?php esc_html_e( 'Empty alt (may be decorative)', 'nexcode-webp-alt-auditor' ); ?></span>
		</div>
	</div>

	<div class="nxwa-columns">
		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'Conversion overview', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="nxwa-kv">
				<tr><th><?php esc_html_e( 'Automatic conversion', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo $data['auto'] ? esc_html__( 'Enabled', 'nexcode-webp-alt-auditor' ) : esc_html__( 'Disabled', 'nexcode-webp-alt-auditor' ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Image engine', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( $nxwa_report['preferred_engine'] ? $nxwa_report['preferred_engine'] : __( 'none', 'nexcode-webp-alt-auditor' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Pending jobs', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $nxwa_pending ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Failures', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $nxwa_failed ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Frontend delivery', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( 'off' === $data['delivery'] ? __( 'Off (conversion only)', 'nexcode-webp-alt-auditor' ) : $data['delivery'] ); ?></td></tr>
			</table>
		</div>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'Accessibility overview', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="nxwa-kv">
				<tr><th><?php esc_html_e( 'Missing alt metadata', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $nxwa_audit['missing'] ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Empty alt values', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $nxwa_audit['empty'] ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Non-empty alt values', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $nxwa_audit['present'] ) ); ?></td></tr>
			</table>
			<p class="nxwa-hint"><?php esc_html_e( 'An empty alt value can be correct for decorative images. Missing metadata is different from an intentionally empty string.', 'nexcode-webp-alt-auditor' ); ?></p>
		</div>
	</div>

	<div class="nxwa-panel">
		<h2><?php esc_html_e( 'Recent activity', 'nexcode-webp-alt-auditor' ); ?></h2>
		<?php if ( empty( $nxwa_recent ) ) : ?>
			<p class="nxwa-empty"><?php esc_html_e( 'No activity recorded yet. Convert an image or run an audit to get started.', 'nexcode-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped nxwa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Time', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Event', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Message', 'nexcode-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $nxwa_recent as $nxwa_event ) : ?>
					<tr>
						<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $nxwa_event['created_at'] ) ); ?></td>
						<td><?php echo esc_html( $nxwa_event['event_type'] ); ?></td>
						<td><?php echo esc_html( $nxwa_event['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
