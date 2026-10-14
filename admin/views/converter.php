<?php
/**
 * Image Converter view.
 *
 * @package Clean_WebP_Alt_Auditor
 * @var array $data Context from CWAA_Admin_Pages::render_converter().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$report   = $data['report'];
$settings = $data['settings'];
$queue    = $data['queue'];
$recent   = $data['recent'];
$can      = ! empty( $report['can_convert'] );
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Image Converter', 'clean-webp-alt-auditor' ), __( 'Convert existing JPEG/PNG attachments to WebP in bounded batches. Originals are always preserved.', 'clean-webp-alt-auditor' ) ); ?>

	<div class="cwaa-panel">
		<h2><?php esc_html_e( 'Processing capability', 'clean-webp-alt-auditor' ); ?></h2>
		<table class="cwaa-kv">
			<tr><th><?php esc_html_e( 'Engine', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( $report['preferred_engine'] ? $report['preferred_engine'] : __( 'none available', 'clean-webp-alt-auditor' ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'GD WebP', 'clean-webp-alt-auditor' ); ?></th><td><?php echo $report['gd_webp'] ? esc_html__( 'Yes', 'clean-webp-alt-auditor' ) : esc_html__( 'No', 'clean-webp-alt-auditor' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Imagick WebP', 'clean-webp-alt-auditor' ); ?></th><td><?php echo $report['imagick_webp'] ? esc_html__( 'Yes', 'clean-webp-alt-auditor' ) : esc_html__( 'No', 'clean-webp-alt-auditor' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Supported source formats', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( implode( ', ', (array) $settings['source_formats'] ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Quality', 'clean-webp-alt-auditor' ); ?></th><td><?php echo esc_html( (int) $settings['quality'] ); ?></td></tr>
		</table>
		<p class="cwaa-hint"><?php esc_html_e( 'Change quality and limits on the Settings screen. Best quality depends on image content; no fixed file-size reduction is guaranteed.', 'clean-webp-alt-auditor' ); ?></p>
	</div>

	<?php if ( ! $can ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'Conversion is unavailable: no WebP-capable engine detected.', 'clean-webp-alt-auditor' ); ?></p></div>
	<?php endif; ?>

	<div class="cwaa-panel">
		<h2><?php esc_html_e( 'Convert existing library', 'clean-webp-alt-auditor' ); ?></h2>
		<p><?php esc_html_e( 'Scan the Media Library and queue eligible images, then process them in bounded batches. Already-converted images are skipped.', 'clean-webp-alt-auditor' ); ?></p>
		<div class="cwaa-actions">
			<button type="button" class="button button-primary" id="cwaa-scan" <?php disabled( ! $can ); ?>><?php esc_html_e( 'Scan & queue eligible images', 'clean-webp-alt-auditor' ); ?></button>
			<button type="button" class="button" id="cwaa-run-batch" <?php disabled( ! $can ); ?>><?php esc_html_e( 'Process next batch now', 'clean-webp-alt-auditor' ); ?></button>
			<button type="button" class="button" id="cwaa-retry"><?php esc_html_e( 'Retry failed', 'clean-webp-alt-auditor' ); ?></button>
			<button type="button" class="button button-link-delete" id="cwaa-cancel"><?php esc_html_e( 'Cancel pending', 'clean-webp-alt-auditor' ); ?></button>
		</div>

		<div class="cwaa-progress" id="cwaa-progress" aria-live="polite">
			<div class="cwaa-queue-counts">
				<span data-count="queued"><?php esc_html_e( 'Queued', 'clean-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $queue['queued'] ) ? (int) $queue['queued'] : 0 ); ?></strong></span>
				<span data-count="processing"><?php esc_html_e( 'Processing', 'clean-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $queue['processing'] ) ? (int) $queue['processing'] : 0 ); ?></strong></span>
				<span data-count="converted"><?php esc_html_e( 'Converted', 'clean-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $queue['converted'] ) ? (int) $queue['converted'] : 0 ); ?></strong></span>
				<span data-count="failed"><?php esc_html_e( 'Failed', 'clean-webp-alt-auditor' ); ?>: <strong><?php echo esc_html( isset( $queue['failed'] ) ? (int) $queue['failed'] : 0 ); ?></strong></span>
			</div>
			<p class="cwaa-status-line" id="cwaa-status-line"></p>
		</div>
	</div>

	<div class="cwaa-panel">
		<h2><?php esc_html_e( 'Recent conversion jobs', 'clean-webp-alt-auditor' ); ?></h2>
		<?php if ( empty( $recent ) ) : ?>
			<p class="cwaa-empty"><?php esc_html_e( 'No conversion jobs yet.', 'clean-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped cwaa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Attachment', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Status', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Source', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'WebP', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Savings', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Updated', 'clean-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				foreach ( $recent as $job ) :
					$before = (int) $job['bytes_before'];
					$after  = (int) $job['bytes_after'];
					$saving = ( $before > 0 && $after > 0 ) ? round( ( 1 - ( $after / $before ) ) * 100 ) : null;
					?>
					<tr>
						<td>#<?php echo esc_html( (int) $job['attachment_id'] ); ?> <?php echo esc_html( get_the_title( (int) $job['attachment_id'] ) ); ?></td>
						<td><?php echo wp_kses_post( CWAA_Admin_Pages::badge( $job['status'] ) ); ?></td>
						<td><?php echo $before ? esc_html( size_format( $before ) ) : '&mdash;'; ?></td>
						<td><?php echo $after ? esc_html( size_format( $after ) ) : '&mdash;'; ?></td>
						<td><?php echo null !== $saving ? esc_html( $saving . '%' ) : '&mdash;'; ?></td>
						<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $job['updated_at'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
