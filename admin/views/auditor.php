<?php
/**
 * Alt-Text Auditor view.
 *
 * @package Nexcode_WebP_Alt_Auditor
 * @var array $data Context from NXWA_Admin_Pages::render_auditor().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nxwa_summary    = $data['summary'];
$nxwa_results    = $data['results'];
$nxwa_paged      = (int) $data['paged'];
$nxwa_search     = $data['search'];
$nxwa_alt_status = $data['alt_status'];
$nxwa_heuristics = (bool) $data['heuristics'];
$nxwa_auditor    = $data['auditor'];

$nxwa_base_url = admin_url( 'admin.php?page=nxwa-auditor' );
$nxwa_filters  = array(
	''        => __( 'All', 'nexcode-webp-alt-auditor' ),
	'missing' => __( 'Missing metadata', 'nexcode-webp-alt-auditor' ),
	'empty'   => __( 'Empty alt', 'nexcode-webp-alt-auditor' ),
	'present' => __( 'Alt present', 'nexcode-webp-alt-auditor' ),
);
?>
<div class="wrap nxwa-wrap">
	<?php NXWA_Admin_Pages::header( __( 'Alt-Text Auditor', 'nexcode-webp-alt-auditor' ), __( 'Review alternative text across the Media Library. Missing metadata, intentionally empty, and present values are shown separately.', 'nexcode-webp-alt-auditor' ) ); ?>

	<div class="nxwa-metrics nxwa-metrics-compact">
		<div class="nxwa-metric <?php echo $nxwa_summary['missing'] > 0 ? 'nxwa-metric-alert' : ''; ?>"><span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_summary['missing'] ) ); ?></span><span class="nxwa-metric-label"><?php esc_html_e( 'Missing metadata', 'nexcode-webp-alt-auditor' ); ?></span></div>
		<div class="nxwa-metric"><span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_summary['empty'] ) ); ?></span><span class="nxwa-metric-label"><?php esc_html_e( 'Empty (may be decorative)', 'nexcode-webp-alt-auditor' ); ?></span></div>
		<div class="nxwa-metric"><span class="nxwa-metric-value"><?php echo esc_html( number_format_i18n( $nxwa_summary['present'] ) ); ?></span><span class="nxwa-metric-label"><?php esc_html_e( 'Alt present', 'nexcode-webp-alt-auditor' ); ?></span></div>
	</div>

	<div class="notice notice-info inline"><p><?php esc_html_e( 'Guidance: describe the meaningful information an image conveys; keep alt text concise and contextual; use an empty alt for genuinely decorative images; avoid "image of" prefixes and keyword stuffing. This tool does not guarantee WCAG compliance or SEO outcomes.', 'nexcode-webp-alt-auditor' ); ?></p></div>

	<div class="nxwa-panel">
		<form method="get" class="nxwa-filters">
			<input type="hidden" name="page" value="nxwa-auditor" />
			<p class="search-box">
				<label class="screen-reader-text" for="nxwa-s"><?php esc_html_e( 'Search images', 'nexcode-webp-alt-auditor' ); ?></label>
				<input type="search" id="nxwa-s" name="s" value="<?php echo esc_attr( $nxwa_search ); ?>" placeholder="<?php esc_attr_e( 'Search title or filename', 'nexcode-webp-alt-auditor' ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'nexcode-webp-alt-auditor' ); ?></button>
			</p>
			<ul class="subsubsub">
				<?php foreach ( $nxwa_filters as $nxwa_key => $nxwa_label ) : ?>
					<li>
						<a href="
						<?php
						echo esc_url(
							add_query_arg(
								array(
									'alt' => $nxwa_key,
									's'   => $nxwa_search,
								),
								$nxwa_base_url
							)
						);
						?>
									" class="<?php echo $nxwa_alt_status === $nxwa_key ? 'current' : ''; ?>"><?php echo esc_html( $nxwa_label ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
			<button type="button" class="button" id="nxwa-export"><?php esc_html_e( 'Export CSV', 'nexcode-webp-alt-auditor' ); ?></button>
		</form>

		<div class="nxwa-bulk-bar">
			<input type="text" id="nxwa-bulk-alt" placeholder="<?php esc_attr_e( 'Alt text to apply to selected…', 'nexcode-webp-alt-auditor' ); ?>" />
			<button type="button" class="button" id="nxwa-bulk-apply"><?php esc_html_e( 'Apply to selected', 'nexcode-webp-alt-auditor' ); ?></button>
			<span class="nxwa-hint"><?php esc_html_e( 'Bulk changes ask for confirmation and never auto-generate text.', 'nexcode-webp-alt-auditor' ); ?></span>
		</div>

		<?php if ( empty( $nxwa_results['items'] ) ) : ?>
			<p class="nxwa-empty"><?php esc_html_e( 'No images match this filter.', 'nexcode-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped nxwa-table nxwa-audit-table">
				<thead><tr>
					<td class="check-column"><input type="checkbox" id="nxwa-check-all" /></td>
					<th><?php esc_html_e( 'Image', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'File', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Status', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Alternative text', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'nexcode-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				foreach ( $nxwa_results['items'] as $nxwa_row ) :
					$nxwa_detail = $nxwa_auditor->get_detail( $nxwa_row['id'] );
					$nxwa_flags  = ( ! is_wp_error( $nxwa_detail ) && $nxwa_heuristics ) ? $nxwa_detail['flags'] : array();
					?>
					<tr data-id="<?php echo esc_attr( $nxwa_row['id'] ); ?>">
						<th scope="row" class="check-column"><input type="checkbox" class="nxwa-row-check" value="<?php echo esc_attr( $nxwa_row['id'] ); ?>" /></th>
						<td class="nxwa-thumb-cell">
							<?php if ( $nxwa_row['thumb'] ) : ?>
								<img src="<?php echo esc_url( $nxwa_row['thumb'] ); ?>" alt="" width="48" height="48" loading="lazy" />
							<?php else : ?>
								<span class="nxwa-noimg" aria-hidden="true">&#128247;</span>
							<?php endif; ?>
						</td>
						<td>
							<strong><?php echo esc_html( $nxwa_row['title'] ); ?></strong><br />
							<code><?php echo esc_html( $nxwa_row['filename'] ); ?></code>
						</td>
						<td>
							<?php echo wp_kses_post( NXWA_Admin_Pages::badge( $nxwa_row['alt_status'] ) ); ?>
							<?php if ( ! empty( $nxwa_flags ) ) : ?>
								<?php echo wp_kses_post( NXWA_Admin_Pages::badge( 'needs_review' ) ); ?>
								<span class="nxwa-flags">
									<?php foreach ( $nxwa_flags as $nxwa_flag ) : ?>
										<span class="nxwa-flag"><?php echo esc_html( NXWA_Alt_Review_Rules::flag_label( $nxwa_flag ) ); ?></span>
									<?php endforeach; ?>
								</span>
							<?php endif; ?>
						</td>
						<td>
							<input type="text" class="nxwa-alt-input regular-text" value="<?php echo esc_attr( $nxwa_row['alt'] ); ?>" aria-label="<?php esc_attr_e( 'Alternative text', 'nexcode-webp-alt-auditor' ); ?>" />
						</td>
						<td class="nxwa-row-actions">
							<button type="button" class="button button-small nxwa-save-alt"><?php esc_html_e( 'Save', 'nexcode-webp-alt-auditor' ); ?></button>
							<button type="button" class="button button-small nxwa-review" data-state="reviewed"><?php esc_html_e( 'Mark reviewed', 'nexcode-webp-alt-auditor' ); ?></button>
							<button type="button" class="button button-small nxwa-review" data-state="excluded"><?php esc_html_e( 'Exclude', 'nexcode-webp-alt-auditor' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$nxwa_links = paginate_links(
				array(
					'base'      => add_query_arg(
						'paged',
						'%#%',
						add_query_arg(
							array(
								'alt' => $nxwa_alt_status,
								's'   => $nxwa_search,
							),
							$nxwa_base_url
						)
					),
					'format'    => '',
					'current'   => $nxwa_paged,
					'total'     => (int) $nxwa_results['pages'],
					'type'      => 'plain',
					'prev_text' => __( '&laquo;', 'nexcode-webp-alt-auditor' ),
					'next_text' => __( '&raquo;', 'nexcode-webp-alt-auditor' ),
				)
			);
			if ( $nxwa_links ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $nxwa_links ) . '</div></div>';
			}
			?>
		<?php endif; ?>
	</div>
</div>
