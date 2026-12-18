<?php
/**
 * Diagnostics view.
 *
 * @package Nexcode_WebP_Alt_Auditor
 * @var array $data Context from NXWA_Admin_Pages::render_diagnostics().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nxwa_checks = $data['checks'];
$nxwa_labels = array(
	NXWA_Diagnostics::PASS        => array( 'ok', __( 'Passed', 'nexcode-webp-alt-auditor' ) ),
	NXWA_Diagnostics::WARN        => array( 'warn', __( 'Warning', 'nexcode-webp-alt-auditor' ) ),
	NXWA_Diagnostics::FAIL        => array( 'error', __( 'Failed', 'nexcode-webp-alt-auditor' ) ),
	NXWA_Diagnostics::UNSUPPORTED => array( 'neutral', __( 'Unsupported', 'nexcode-webp-alt-auditor' ) ),
);
?>
<div class="wrap nxwa-wrap">
	<?php NXWA_Admin_Pages::header( __( 'Diagnostics', 'nexcode-webp-alt-auditor' ), __( 'Real checks of the current server and WordPress environment.', 'nexcode-webp-alt-auditor' ) ); ?>

	<div class="nxwa-panel">
		<table class="widefat striped nxwa-table">
			<thead><tr>
				<th><?php esc_html_e( 'Check', 'nexcode-webp-alt-auditor' ); ?></th>
				<th><?php esc_html_e( 'Result', 'nexcode-webp-alt-auditor' ); ?></th>
				<th><?php esc_html_e( 'Detail', 'nexcode-webp-alt-auditor' ); ?></th>
			</tr></thead>
			<tbody>
			<?php
			foreach ( $nxwa_checks as $nxwa_check ) :
				$nxwa_meta = isset( $nxwa_labels[ $nxwa_check['state'] ] ) ? $nxwa_labels[ $nxwa_check['state'] ] : array( 'neutral', $nxwa_check['state'] );
				?>
				<tr>
					<td><?php echo esc_html( $nxwa_check['label'] ); ?></td>
					<td><span class="nxwa-badge nxwa-badge-<?php echo esc_attr( $nxwa_meta[0] ); ?>"><?php echo esc_html( $nxwa_meta[1] ); ?></span></td>
					<td><?php echo esc_html( $nxwa_check['detail'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="nxwa-hint"><?php esc_html_e( 'Sensitive server paths and secrets are intentionally not shown here.', 'nexcode-webp-alt-auditor' ); ?></p>
	</div>
</div>
