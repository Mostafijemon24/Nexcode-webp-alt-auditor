<?php
/**
 * Activity History view.
 *
 * @package Nexcode_WebP_Alt_Auditor
 * @var array $data Context from NXWA_Admin_Pages::render_activity().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nxwa_log      = $data['log'];
$nxwa_paged    = (int) $data['paged'];
$nxwa_type     = $data['type'];
$nxwa_severity = $data['severity'];
$nxwa_per_page = (int) $data['per_page'];
$nxwa_total    = (int) $nxwa_log['total'];
$nxwa_pages    = (int) ceil( $nxwa_total / max( 1, $nxwa_per_page ) );
$nxwa_base_url = admin_url( 'admin.php?page=nxwa-activity' );
?>
<div class="wrap nxwa-wrap">
	<?php NXWA_Admin_Pages::header( __( 'Activity History', 'nexcode-webp-alt-auditor' ), __( 'Conversion, audit, metadata, rollback, and failure events. Retention is configurable in Settings.', 'nexcode-webp-alt-auditor' ) ); ?>

	<div class="nxwa-panel">
		<form method="get" class="nxwa-filters">
			<input type="hidden" name="page" value="nxwa-activity" />
			<label for="nxwa-sev" class="screen-reader-text"><?php esc_html_e( 'Severity', 'nexcode-webp-alt-auditor' ); ?></label>
			<select name="severity" id="nxwa-sev">
				<option value=""><?php esc_html_e( 'All severities', 'nexcode-webp-alt-auditor' ); ?></option>
				<?php foreach ( array( 'info', 'warning', 'error' ) as $nxwa_sev ) : ?>
					<option value="<?php echo esc_attr( $nxwa_sev ); ?>" <?php selected( $nxwa_severity, $nxwa_sev ); ?>><?php echo esc_html( ucfirst( $nxwa_sev ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'nexcode-webp-alt-auditor' ); ?></button>
			<button type="button" class="button button-link-delete" id="nxwa-clear-log"><?php esc_html_e( 'Clear log', 'nexcode-webp-alt-auditor' ); ?></button>
		</form>

		<?php if ( empty( $nxwa_log['items'] ) ) : ?>
			<p class="nxwa-empty"><?php esc_html_e( 'No activity recorded.', 'nexcode-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped nxwa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Time', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Event', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Severity', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Attachment', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Message', 'nexcode-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $nxwa_log['items'] as $nxwa_event ) : ?>
					<tr>
						<td><?php echo esc_html( mysql2date( 'Y-m-d H:i:s', $nxwa_event['created_at'] ) ); ?></td>
						<td><?php echo esc_html( $nxwa_event['event_type'] ); ?></td>
						<td><span class="nxwa-sev nxwa-sev-<?php echo esc_attr( $nxwa_event['severity'] ); ?>"><?php echo esc_html( $nxwa_event['severity'] ); ?></span></td>
						<td><?php echo $nxwa_event['attachment_id'] ? esc_html( '#' . (int) $nxwa_event['attachment_id'] ) : '&mdash;'; ?></td>
						<td><?php echo esc_html( $nxwa_event['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$nxwa_links = paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%', add_query_arg( array( 'severity' => $nxwa_severity ), $nxwa_base_url ) ),
					'format'  => '',
					'current' => $nxwa_paged,
					'total'   => $nxwa_pages,
					'type'    => 'plain',
				)
			);
			if ( $nxwa_links ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $nxwa_links ) . '</div></div>';
			}
			?>
		<?php endif; ?>
	</div>
</div>
