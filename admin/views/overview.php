<?php
/**
 * Overview dashboard view.
 *
 * @package Clean_WebP_Alt_Auditor
 * @var array $data Context from CWAA_Admin_Pages::render_overview().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cwaa_report       = $data['report'];
$cwaa_queue        = $data['queue'];
$cwaa_audit        = $data['audit'];
$cwaa_total_images = (int) $data['total_images'];
$cwaa_recent       = $data['recent'];
$cwaa_converted    = isset( $cwaa_queue['converted'] ) ? (int) $cwaa_queue['converted'] : 0;
$cwaa_pending      = ( isset( $cwaa_queue['queued'] ) ? (int) $cwaa_queue['queued'] : 0 ) + ( isset( $cwaa_queue['processing'] ) ? (int) $cwaa_queue['processing'] : 0 );
$cwaa_failed       = isset( $cwaa_queue['failed'] ) ? (int) $cwaa_queue['failed'] : 0;
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Clean WebP & Alt Auditor', 'clean-webp-alt-auditor' ), __( 'Local WebP conversion and alternative-text auditing.', 'clean-webp-alt-auditor' ) ); ?>

	<div class="cwaa-toolbar">
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=cwaa-converter' ) ); ?>"><?php esc_html_e( 'Open Image Converter', 'clean-webp-alt-auditor' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cwaa-auditor' ) ); ?>"><?php esc_html_e( 'Open Alt-Text Auditor', 'clean-webp-alt-auditor' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cwaa-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'clean-webp-alt-auditor' ); ?></a>
	</div>

	<?php if ( empty( $cwaa_report['can_convert'] ) ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php esc_html_e( 'No WebP-capable image engine (GD or Imagick) was detected. Conversion is disabled until the server provides one. See Diagnostics.', 'clean-webp-alt-auditor' ); ?>
		</p></div>
	<?php endif; ?>

	<h2 class="screen-reader-text"><?php esc_html_e( 'Summary metrics', 'clean-webp-alt-auditor' ); ?></h2>
	<div class="cwaa-metrics">
		<div class="cwaa-metric">
			<span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_total_images ) ); ?></span>
			<span class="cwaa-metric-label"><?php esc_html_e( 'Image attachments', 'clean-webp-alt-auditor' ); ?></span>
		</div>
		<div class="cwaa-metric">
			<span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_converted ) ); ?></span>
			<span class="cwaa-metric-label"><?php esc_html_e( 'WebP derivatives generated', 'clean-webp-alt-auditor' ); ?></span>
		</div>
		<div class="cwaa-metric">
			<span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_pending ) ); ?></span>
			<span class="cwaa-metric-label"><?php esc_html_e( 'Awaiting conversion', 'clean-webp-alt-auditor' ); ?></span>
		</div>
		<div class="cwaa-metric <?php echo $cwaa_failed > 0 ? 'cwaa-metric-alert' : ''; ?>">
			<span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_failed ) ); ?></span>
			<span class="cwaa-metric-label"><?php esc_html_e( 'Conversion failures', 'clean-webp-alt-auditor' ); ?></span>
		</div>
		<div class="cwaa-metric <?php echo $cwaa_audit['missing'] > 0 ? 'cwaa-metric-alert' : ''; ?>">
			<span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_audit['missing'] ) ); ?></span>
			<span class="cwaa-metric-label"><?php esc_html_e( 'Missing alt metadata', 'clean-webp-alt-auditor' ); ?></span>
		</div>
		<div class="cwaa-metric">
			<span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_audit['empty'] ) ); ?></span>
			<span class="cwaa-metric-label"><?php esc_html_e( 'Empty alt (may be decorative)', 'clean-webp-alt-auditor' ); ?></span>
		</div>
	</div>

	<div class="cwaa-columns">
		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'Conversion overview', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="cwaa-kv">
				<tr><th><?php esc_html_e( 'Automatic conversion', 'clean-webp-alt-auditor' ); ?></th><td><?php echo $data['auto'] ? esc_html__( 'Enabled', 'clean-webp-alt-auditor' ) : esc_html__( 'Disabled', 'clean-webp-alt-auditor' ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Image engine', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( $cwaa_report['preferred_engine'] ? $cwaa_report['preferred_engine'] : __( 'none', 'clean-webp-alt-auditor' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Pending jobs', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $cwaa_pending ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Failures', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $cwaa_failed ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Frontend delivery', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( 'off' === $data['delivery'] ? __( 'Off (conversion only)', 'clean-webp-alt-auditor' ) : $data['delivery'] ); ?></td></tr>
			</table>
		</div>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'Accessibility overview', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="cwaa-kv">
				<tr><th><?php esc_html_e( 'Missing alt metadata', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $cwaa_audit['missing'] ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Empty alt values', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $cwaa_audit['empty'] ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Non-empty alt values', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( number_format_i18n( $cwaa_audit['present'] ) ); ?></td></tr>
			</table>
			<p class="cwaa-hint"><?php esc_html_e( 'An empty alt value can be correct for decorative images. Missing metadata is different from an intentionally empty string.', 'clean-webp-alt-auditor' ); ?></p>
		</div>
	</div>

	<div class="cwaa-panel">
		<h2><?php esc_html_e( 'Recent activity', 'clean-webp-alt-auditor' ); ?></h2>
		<?php if ( empty( $cwaa_recent ) ) : ?>
			<p class="cwaa-empty"><?php esc_html_e( 'No activity recorded yet. Convert an image or run an audit to get started.', 'clean-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped cwaa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Time', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Event', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Message', 'clean-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $cwaa_recent as $cwaa_event ) : ?>
					<tr>
						<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $cwaa_event['created_at'] ) ); ?></td>
						<td><?php echo esc_html( $cwaa_event['event_type'] ); ?></td>
						<td><?php echo esc_html( $cwaa_event['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
