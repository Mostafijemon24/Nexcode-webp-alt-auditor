<?php
/**
 * Alt-Text Auditor view.
 *
 * @package Clean_WebP_Alt_Auditor
 * @var array $data Context from CWAA_Admin_Pages::render_auditor().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$summary    = $data['summary'];
$results    = $data['results'];
$paged      = (int) $data['paged'];
$search     = $data['search'];
$alt_status = $data['alt_status'];
$heuristics = (bool) $data['heuristics'];
$auditor    = $data['auditor'];

$base_url = admin_url( 'admin.php?page=cwaa-auditor' );
$filters  = array(
	''        => __( 'All', 'clean-webp-alt-auditor' ),
	'missing' => __( 'Missing metadata', 'clean-webp-alt-auditor' ),
	'empty'   => __( 'Empty alt', 'clean-webp-alt-auditor' ),
	'present' => __( 'Alt present', 'clean-webp-alt-auditor' ),
);
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Alt-Text Auditor', 'clean-webp-alt-auditor' ), __( 'Review alternative text across the Media Library. Missing metadata, intentionally empty, and present values are shown separately.', 'clean-webp-alt-auditor' ) ); ?>

	<div class="cwaa-metrics cwaa-metrics-compact">
		<div class="cwaa-metric <?php echo $summary['missing'] > 0 ? 'cwaa-metric-alert' : ''; ?>"><span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $summary['missing'] ) ); ?></span><span class="cwaa-metric-label"><?php esc_html_e( 'Missing metadata', 'clean-webp-alt-auditor' ); ?></span></div>
		<div class="cwaa-metric"><span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $summary['empty'] ) ); ?></span><span class="cwaa-metric-label"><?php esc_html_e( 'Empty (may be decorative)', 'clean-webp-alt-auditor' ); ?></span></div>
		<div class="cwaa-metric"><span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $summary['present'] ) ); ?></span><span class="cwaa-metric-label"><?php esc_html_e( 'Alt present', 'clean-webp-alt-auditor' ); ?></span></div>
	</div>

	<div class="notice notice-info inline"><p><?php esc_html_e( 'Guidance: describe the meaningful information an image conveys; keep alt text concise and contextual; use an empty alt for genuinely decorative images; avoid "image of" prefixes and keyword stuffing. This tool does not guarantee WCAG compliance or SEO outcomes.', 'clean-webp-alt-auditor' ); ?></p></div>

	<div class="cwaa-panel">
		<form method="get" class="cwaa-filters">
			<input type="hidden" name="page" value="cwaa-auditor" />
			<p class="search-box">
				<label class="screen-reader-text" for="cwaa-s"><?php esc_html_e( 'Search images', 'clean-webp-alt-auditor' ); ?></label>
				<input type="search" id="cwaa-s" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search title or filename', 'clean-webp-alt-auditor' ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'clean-webp-alt-auditor' ); ?></button>
			</p>
			<ul class="subsubsub">
				<?php foreach ( $filters as $key => $label ) : ?>
					<li>
						<a href="<?php echo esc_url( add_query_arg( array( 'alt' => $key, 's' => $search ), $base_url ) ); ?>" class="<?php echo $alt_status === $key ? 'current' : ''; ?>"><?php echo esc_html( $label ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
			<button type="button" class="button" id="cwaa-export"><?php esc_html_e( 'Export CSV', 'clean-webp-alt-auditor' ); ?></button>
		</form>

		<div class="cwaa-bulk-bar">
			<input type="text" id="cwaa-bulk-alt" placeholder="<?php esc_attr_e( 'Alt text to apply to selected…', 'clean-webp-alt-auditor' ); ?>" />
			<button type="button" class="button" id="cwaa-bulk-apply"><?php esc_html_e( 'Apply to selected', 'clean-webp-alt-auditor' ); ?></button>
			<span class="cwaa-hint"><?php esc_html_e( 'Bulk changes ask for confirmation and never auto-generate text.', 'clean-webp-alt-auditor' ); ?></span>
		</div>

		<?php if ( empty( $results['items'] ) ) : ?>
			<p class="cwaa-empty"><?php esc_html_e( 'No images match this filter.', 'clean-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped cwaa-table cwaa-audit-table">
				<thead><tr>
					<td class="check-column"><input type="checkbox" id="cwaa-check-all" /></td>
					<th><?php esc_html_e( 'Image', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'File', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Status', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Alternative text', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'clean-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				foreach ( $results['items'] as $row ) :
					$detail = $auditor->get_detail( $row['id'] );
					$flags  = ( ! is_wp_error( $detail ) && $heuristics ) ? $detail['flags'] : array();
					?>
					<tr data-id="<?php echo esc_attr( $row['id'] ); ?>">
						<th scope="row" class="check-column"><input type="checkbox" class="cwaa-row-check" value="<?php echo esc_attr( $row['id'] ); ?>" /></th>
						<td class="cwaa-thumb-cell">
							<?php if ( $row['thumb'] ) : ?>
								<img src="<?php echo esc_url( $row['thumb'] ); ?>" alt="" width="48" height="48" loading="lazy" />
							<?php else : ?>
								<span class="cwaa-noimg" aria-hidden="true">&#128247;</span>
							<?php endif; ?>
						</td>
						<td>
							<strong><?php echo esc_html( $row['title'] ); ?></strong><br />
							<code><?php echo esc_html( $row['filename'] ); ?></code>
						</td>
						<td>
							<?php echo wp_kses_post( CWAA_Admin_Pages::badge( $row['alt_status'] ) ); ?>
							<?php if ( ! empty( $flags ) ) : ?>
								<?php echo wp_kses_post( CWAA_Admin_Pages::badge( 'needs_review' ) ); ?>
								<span class="cwaa-flags">
									<?php foreach ( $flags as $flag ) : ?>
										<span class="cwaa-flag"><?php echo esc_html( CWAA_Alt_Review_Rules::flag_label( $flag ) ); ?></span>
									<?php endforeach; ?>
								</span>
							<?php endif; ?>
						</td>
						<td>
							<input type="text" class="cwaa-alt-input regular-text" value="<?php echo esc_attr( $row['alt'] ); ?>" aria-label="<?php esc_attr_e( 'Alternative text', 'clean-webp-alt-auditor' ); ?>" />
						</td>
						<td class="cwaa-row-actions">
							<button type="button" class="button button-small cwaa-save-alt"><?php esc_html_e( 'Save', 'clean-webp-alt-auditor' ); ?></button>
							<button type="button" class="button button-small cwaa-review" data-state="reviewed"><?php esc_html_e( 'Mark reviewed', 'clean-webp-alt-auditor' ); ?></button>
							<button type="button" class="button button-small cwaa-review" data-state="excluded"><?php esc_html_e( 'Exclude', 'clean-webp-alt-auditor' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$links = paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%', add_query_arg( array( 'alt' => $alt_status, 's' => $search ), $base_url ) ),
					'format'    => '',
					'current'   => $paged,
					'total'     => (int) $results['pages'],
					'type'      => 'plain',
					'prev_text' => __( '&laquo;', 'clean-webp-alt-auditor' ),
					'next_text' => __( '&raquo;', 'clean-webp-alt-auditor' ),
				)
			);
			if ( $links ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
			}
			?>
		<?php endif; ?>
	</div>
</div>
