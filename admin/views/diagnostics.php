<?php
/**
 * Diagnostics view.
 *
 * @package Clean_WebP_Alt_Auditor
 * @var array $data Context from CWAA_Admin_Pages::render_diagnostics().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$checks = $data['checks'];
$labels = array(
	CWAA_Diagnostics::PASS        => array( 'ok', __( 'Passed', 'clean-webp-alt-auditor' ) ),
	CWAA_Diagnostics::WARN        => array( 'warn', __( 'Warning', 'clean-webp-alt-auditor' ) ),
	CWAA_Diagnostics::FAIL        => array( 'error', __( 'Failed', 'clean-webp-alt-auditor' ) ),
	CWAA_Diagnostics::UNSUPPORTED => array( 'neutral', __( 'Unsupported', 'clean-webp-alt-auditor' ) ),
);
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Diagnostics', 'clean-webp-alt-auditor' ), __( 'Real checks of the current server and WordPress environment.', 'clean-webp-alt-auditor' ) ); ?>

	<div class="cwaa-panel">
		<table class="widefat striped cwaa-table">
			<thead><tr>
				<th><?php esc_html_e( 'Check', 'clean-webp-alt-auditor' ); ?></th>
				<th><?php esc_html_e( 'Result', 'clean-webp-alt-auditor' ); ?></th>
				<th><?php esc_html_e( 'Detail', 'clean-webp-alt-auditor' ); ?></th>
			</tr></thead>
			<tbody>
			<?php
			foreach ( $checks as $check ) :
				$meta = isset( $labels[ $check['state'] ] ) ? $labels[ $check['state'] ] : array( 'neutral', $check['state'] );
				?>
				<tr>
					<td><?php echo esc_html( $check['label'] ); ?></td>
					<td><span class="cwaa-badge cwaa-badge-<?php echo esc_attr( $meta[0] ); ?>"><?php echo esc_html( $meta[1] ); ?></span></td>
					<td><?php echo esc_html( $check['detail'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="cwaa-hint"><?php esc_html_e( 'Sensitive server paths and secrets are intentionally not shown here.', 'clean-webp-alt-auditor' ); ?></p>
	</div>
</div>
