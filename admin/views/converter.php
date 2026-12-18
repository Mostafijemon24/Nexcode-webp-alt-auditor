<?php
/**
 * Image Converter view.
 *
 * @package Nexcode_WebP_Alt_Auditor
 * @var array $data Context from NXWA_Admin_Pages::render_converter().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nxwa_report   = $data['report'];
$nxwa_settings = $data['settings'];
$nxwa_queue    = $data['queue'];
$nxwa_recent   = $data['recent'];
$nxwa_can      = ! empty( $nxwa_report['can_convert'] );
?>
<div class="wrap nxwa-wrap">
	<?php NXWA_Admin_Pages::header( __( 'Image Converter', 'nexcode-webp-alt-auditor' ), __( 'Convert existing JPEG/PNG attachments to WebP in bounded batches. Originals are always preserved.', 'nexcode-webp-alt-auditor' ) ); ?>

	<div class="nxwa-panel">
		<h2><?php esc_html_e( 'Processing capability', 'nexcode-webp-alt-auditor' ); ?></h2>
		<table class="nxwa-kv">
			<tr><th><?php esc_html_e( 'Engine', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( $nxwa_report['preferred_engine'] ? $nxwa_report['preferred_engine'] : __( 'none available', 'nexcode-webp-alt-auditor' ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'GD WebP', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo $nxwa_report['gd_webp'] ? esc_html__( 'Yes', 'nexcode-webp-alt-auditor' ) : esc_html__( 'No', 'nexcode-webp-alt-auditor' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Imagick WebP', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo $nxwa_report['imagick_webp'] ? esc_html__( 'Yes', 'nexcode-webp-alt-auditor' ) : esc_html__( 'No', 'nexcode-webp-alt-auditor' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Supported source formats', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( implode( ', ', (array) $nxwa_settings['source_formats'] ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Quality', 'nexcode-webp-alt-auditor' ); ?></th><td><?php echo esc_html( (int) $nxwa_settings['quality'] ); ?></td></tr>
		</table>
		<p class="nxwa-hint"><?php esc_html_e( 'Change quality and limits on the Settings screen. Best quality depends on image content; no fixed file-size reduction is guaranteed.', 'nexcode-webp-alt-auditor' ); ?></p>
	</div>

	<?php if ( ! $nxwa_can ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'Conversion is unavailable: no WebP-capable engine detected.', 'nexcode-webp-alt-auditor' ); ?></p></div>
	<?php endif; ?>

	<div class="nxwa-panel">
		<h2><?php esc_html_e( 'Convert existing library', 'nexcode-webp-alt-auditor' ); ?></h2>
		<p><?php esc_html_e( 'Scan the Media Library and queue eligible images, then process them in bounded batches. Already-converted images are skipped.', 'nexcode-webp-alt-auditor' ); ?></p>
		<div class="nxwa-actions">
			<button type="button" class="button button-primary" id="nxwa-scan" <?php disabled( ! $nxwa_can ); ?>><?php esc_html_e( 'Scan & queue eligible images', 'nexcode-webp-alt-auditor' ); ?></button>
			<button type="button" class="button" id="nxwa-run-batch" <?php disabled( ! $nxwa_can ); ?>><?php esc_html_e( 'Process next batch now', 'nexcode-webp-alt-auditor' ); ?></button>
			<button type="button" class="button" id="nxwa-retry"><?php esc_html_e( 'Retry failed', 'nexcode-webp-alt-auditor' ); ?></button>
			<button type="button" class="button button-link-delete" id="nxwa-cancel"><?php esc_html_e( 'Cancel pending', 'nexcode-webp-alt-auditor' ); ?></button>
		</div>

		<div class="nxwa-progress" id="nxwa-progress" aria-live="polite">
			<div class="nxwa-queue-counts">
				<span data-count="queued"><?php esc_html_e( 'Queued', 'nexcode-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $nxwa_queue['queued'] ) ? (int) $nxwa_queue['queued'] : 0 ); ?></strong></span>
				<span data-count="processing"><?php esc_html_e( 'Processing', 'nexcode-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $nxwa_queue['processing'] ) ? (int) $nxwa_queue['processing'] : 0 ); ?></strong></span>
				<span data-count="converted"><?php esc_html_e( 'Converted', 'nexcode-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $nxwa_queue['converted'] ) ? (int) $nxwa_queue['converted'] : 0 ); ?></strong></span>
				<span data-count="failed"><?php esc_html_e( 'Failed', 'nexcode-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $nxwa_queue['failed'] ) ? (int) $nxwa_queue['failed'] : 0 ); ?></strong></span>
			</div>
			<p class="nxwa-status-line" id="nxwa-status-line"></p>
		</div>
	</div>

	<div class="nxwa-panel">
		<h2><?php esc_html_e( 'Recent conversion jobs', 'nexcode-webp-alt-auditor' ); ?></h2>
		<?php if ( empty( $nxwa_recent ) ) : ?>
			<p class="nxwa-empty"><?php esc_html_e( 'No conversion jobs yet.', 'nexcode-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped nxwa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Attachment', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Status', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Source', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'WebP', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Savings', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Updated', 'nexcode-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				foreach ( $nxwa_recent as $nxwa_job ) :
					$nxwa_before = (int) $nxwa_job['bytes_before'];
					$nxwa_after  = (int) $nxwa_job['bytes_after'];
					$nxwa_saving = ( $nxwa_before > 0 && $nxwa_after > 0 ) ? round( ( 1 - ( $nxwa_after / $nxwa_before ) ) * 100 ) : null;
					?>
					<tr>
						<td>#<?php echo esc_html( (int) $nxwa_job['attachment_id'] ); ?> <?php echo esc_html( get_the_title( (int) $nxwa_job['attachment_id'] ) ); ?></td>
						<td><?php echo wp_kses_post( NXWA_Admin_Pages::badge( $nxwa_job['status'] ) ); ?></td>
						<td><?php echo $nxwa_before ? esc_html( size_format( $nxwa_before ) ) : '&mdash;'; ?></td>
						<td><?php echo $nxwa_after ? esc_html( size_format( $nxwa_after ) ) : '&mdash;'; ?></td>
						<td><?php echo null !== $nxwa_saving ? esc_html( $nxwa_saving . '%' ) : '&mdash;'; ?></td>
						<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $nxwa_job['updated_at'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
