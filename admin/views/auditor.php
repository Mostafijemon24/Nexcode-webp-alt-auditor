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

$cwaa_summary    = $data['summary'];
$cwaa_results    = $data['results'];
$cwaa_paged      = (int) $data['paged'];
$cwaa_search     = $data['search'];
$cwaa_alt_status = $data['alt_status'];
$cwaa_heuristics = (bool) $data['heuristics'];
$cwaa_auditor    = $data['auditor'];

$cwaa_base_url = admin_url( 'admin.php?page=cwaa-auditor' );
$cwaa_filters  = array(
	''        => __( 'All', 'clean-webp-alt-auditor' ),
	'missing' => __( 'Missing metadata', 'clean-webp-alt-auditor' ),
	'empty'   => __( 'Empty alt', 'clean-webp-alt-auditor' ),
	'present' => __( 'Alt present', 'clean-webp-alt-auditor' ),
);
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Alt-Text Auditor', 'clean-webp-alt-auditor' ), __( 'Review alternative text across the Media Library. Missing metadata, intentionally empty, and present values are shown separately.', 'clean-webp-alt-auditor' ) ); ?>

	<div class="cwaa-metrics cwaa-metrics-compact">
		<div class="cwaa-metric <?php echo $cwaa_summary['missing'] > 0 ? 'cwaa-metric-alert' : ''; ?>"><span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_summary['missing'] ) ); ?></span><span class="cwaa-metric-label"><?php esc_html_e( 'Missing metadata', 'clean-webp-alt-auditor' ); ?></span></div>
		<div class="cwaa-metric"><span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_summary['empty'] ) ); ?></span><span class="cwaa-metric-label"><?php esc_html_e( 'Empty (may be decorative)', 'clean-webp-alt-auditor' ); ?></span></div>
		<div class="cwaa-metric"><span class="cwaa-metric-value"><?php echo esc_html( number_format_i18n( $cwaa_summary['present'] ) ); ?></span><span class="cwaa-metric-label"><?php esc_html_e( 'Alt present', 'clean-webp-alt-auditor' ); ?></span></div>
	</div>

	<div class="notice notice-info inline"><p><?php esc_html_e( 'Guidance: describe the meaningful information an image conveys; keep alt text concise and contextual; use an empty alt for genuinely decorative images; avoid "image of" prefixes and keyword stuffing. This tool does not guarantee WCAG compliance or SEO outcomes.', 'clean-webp-alt-auditor' ); ?></p></div>

	<div class="cwaa-panel">
		<form method="get" class="cwaa-filters">
			<input type="hidden" name="page" value="cwaa-auditor" />
			<p class="search-box">
				<label class="screen-reader-text" for="cwaa-s"><?php esc_html_e( 'Search images', 'clean-webp-alt-auditor' ); ?></label>
				<input type="search" id="cwaa-s" name="s" value="<?php echo esc_attr( $cwaa_search ); ?>" placeholder="<?php esc_attr_e( 'Search title or filename', 'clean-webp-alt-auditor' ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'clean-webp-alt-auditor' ); ?></button>
			</p>
			<ul class="subsubsub">
				<?php foreach ( $cwaa_filters as $cwaa_key => $cwaa_label ) : ?>
					<li>
						<a href="<?php echo esc_url( add_query_arg( array( 'alt' => $cwaa_key, 's' => $cwaa_search ), $cwaa_base_url ) ); ?>" class="<?php echo $cwaa_alt_status === $cwaa_key ? 'current' : ''; ?>"><?php echo esc_html( $cwaa_label ); ?></a>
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

		<?php if ( empty( $cwaa_results['items'] ) ) : ?>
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
				foreach ( $cwaa_results['items'] as $cwaa_row ) :
					$cwaa_detail = $cwaa_auditor->get_detail( $cwaa_row['id'] );
					$cwaa_flags  = ( ! is_wp_error( $cwaa_detail ) && $cwaa_heuristics ) ? $cwaa_detail['flags'] : array();
					?>
					<tr data-id="<?php echo esc_attr( $cwaa_row['id'] ); ?>">
						<th scope="row" class="check-column"><input type="checkbox" class="cwaa-row-check" value="<?php echo esc_attr( $cwaa_row['id'] ); ?>" /></th>
						<td class="cwaa-thumb-cell">
							<?php if ( $cwaa_row['thumb'] ) : ?>
								<img src="<?php echo esc_url( $cwaa_row['thumb'] ); ?>" alt="" width="48" height="48" loading="lazy" />
							<?php else : ?>
								<span class="cwaa-noimg" aria-hidden="true">&#128247;</span>
							<?php endif; ?>
						</td>
						<td>
							<strong><?php echo esc_html( $cwaa_row['title'] ); ?></strong><br />
							<code><?php echo esc_html( $cwaa_row['filename'] ); ?></code>
						</td>
						<td>
							<?php echo wp_kses_post( CWAA_Admin_Pages::badge( $cwaa_row['alt_status'] ) ); ?>
							<?php if ( ! empty( $cwaa_flags ) ) : ?>
								<?php echo wp_kses_post( CWAA_Admin_Pages::badge( 'needs_review' ) ); ?>
								<span class="cwaa-flags">
									<?php foreach ( $cwaa_flags as $cwaa_flag ) : ?>
										<span class="cwaa-flag"><?php echo esc_html( CWAA_Alt_Review_Rules::flag_label( $cwaa_flag ) ); ?></span>
									<?php endforeach; ?>
								</span>
							<?php endif; ?>
						</td>
						<td>
							<input type="text" class="cwaa-alt-input regular-text" value="<?php echo esc_attr( $cwaa_row['alt'] ); ?>" aria-label="<?php esc_attr_e( 'Alternative text', 'clean-webp-alt-auditor' ); ?>" />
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
			$cwaa_links = paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%', add_query_arg( array( 'alt' => $cwaa_alt_status, 's' => $cwaa_search ), $cwaa_base_url ) ),
					'format'    => '',
					'current'   => $cwaa_paged,
					'total'     => (int) $cwaa_results['pages'],
					'type'      => 'plain',
					'prev_text' => __( '&laquo;', 'clean-webp-alt-auditor' ),
					'next_text' => __( '&raquo;', 'clean-webp-alt-auditor' ),
				)
			);
			if ( $cwaa_links ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $cwaa_links ) . '</div></div>';
			}
			?>
		<?php endif; ?>
	</div>
</div>
