<?php
/**
 * Activity History view.
 *
 * @package Clean_WebP_Alt_Auditor
 * @var array $data Context from CWAA_Admin_Pages::render_activity().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$log      = $data['log'];
$paged    = (int) $data['paged'];
$type     = $data['type'];
$severity = $data['severity'];
$per_page = (int) $data['per_page'];
$total    = (int) $log['total'];
$pages    = (int) ceil( $total / max( 1, $per_page ) );
$base_url = admin_url( 'admin.php?page=cwaa-activity' );
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Activity History', 'clean-webp-alt-auditor' ), __( 'Conversion, audit, metadata, rollback, and failure events. Retention is configurable in Settings.', 'clean-webp-alt-auditor' ) ); ?>

	<div class="cwaa-panel">
		<form method="get" class="cwaa-filters">
			<input type="hidden" name="page" value="cwaa-activity" />
			<label for="cwaa-sev" class="screen-reader-text"><?php esc_html_e( 'Severity', 'clean-webp-alt-auditor' ); ?></label>
			<select name="severity" id="cwaa-sev">
				<option value=""><?php esc_html_e( 'All severities', 'clean-webp-alt-auditor' ); ?></option>
				<?php foreach ( array( 'info', 'warning', 'error' ) as $sev ) : ?>
					<option value="<?php echo esc_attr( $sev ); ?>" <?php selected( $severity, $sev ); ?>><?php echo esc_html( ucfirst( $sev ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'clean-webp-alt-auditor' ); ?></button>
			<button type="button" class="button button-link-delete" id="cwaa-clear-log"><?php esc_html_e( 'Clear log', 'clean-webp-alt-auditor' ); ?></button>
		</form>

		<?php if ( empty( $log['items'] ) ) : ?>
			<p class="cwaa-empty"><?php esc_html_e( 'No activity recorded.', 'clean-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped cwaa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Time', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Event', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Severity', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Attachment', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Message', 'clean-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $log['items'] as $event ) : ?>
					<tr>
						<td><?php echo esc_html( mysql2date( 'Y-m-d H:i:s', $event['created_at'] ) ); ?></td>
						<td><?php echo esc_html( $event['event_type'] ); ?></td>
						<td><span class="cwaa-sev cwaa-sev-<?php echo esc_attr( $event['severity'] ); ?>"><?php echo esc_html( $event['severity'] ); ?></span></td>
						<td><?php echo $event['attachment_id'] ? esc_html( '#' . (int) $event['attachment_id'] ) : '&mdash;'; ?></td>
						<td><?php echo esc_html( $event['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$links = paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%', add_query_arg( array( 'severity' => $severity ), $base_url ) ),
					'format'  => '',
					'current' => $paged,
					'total'   => $pages,
					'type'    => 'plain',
				)
			);
			if ( $links ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
			}
			?>
		<?php endif; ?>
	</div>
</div>
