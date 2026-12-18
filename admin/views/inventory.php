<?php
/**
 * Image Inventory view (unified conversion + alt status).
 *
 * @package Nexcode_WebP_Alt_Auditor
 * @var array $data Context from NXWA_Admin_Pages::render_inventory().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nxwa_results = $data['results'];
$nxwa_paged   = (int) $data['paged'];
$nxwa_search  = $data['search'];
$nxwa_conv    = $data['conv'];

$nxwa_base_url = admin_url( 'admin.php?page=nxwa-inventory' );
$nxwa_filters  = array(
	''              => __( 'All', 'nexcode-webp-alt-auditor' ),
	'converted'     => __( 'Converted', 'nexcode-webp-alt-auditor' ),
	'not_converted' => __( 'Not converted', 'nexcode-webp-alt-auditor' ),
	'failed'        => __( 'Failed', 'nexcode-webp-alt-auditor' ),
);
?>
<div class="wrap nxwa-wrap">
	<?php NXWA_Admin_Pages::header( __( 'Image Inventory', 'nexcode-webp-alt-auditor' ), __( 'Every eligible image with its conversion and alt-text status in one place.', 'nexcode-webp-alt-auditor' ) ); ?>

	<div class="nxwa-panel">
		<form method="get" class="nxwa-filters">
			<input type="hidden" name="page" value="nxwa-inventory" />
			<p class="search-box">
				<label class="screen-reader-text" for="nxwa-inv-s"><?php esc_html_e( 'Search images', 'nexcode-webp-alt-auditor' ); ?></label>
				<input type="search" id="nxwa-inv-s" name="s" value="<?php echo esc_attr( $nxwa_search ); ?>" placeholder="<?php esc_attr_e( 'Search title or filename', 'nexcode-webp-alt-auditor' ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'nexcode-webp-alt-auditor' ); ?></button>
			</p>
			<ul class="subsubsub">
				<?php foreach ( $nxwa_filters as $nxwa_key => $nxwa_label ) : ?>
					<li><a href="
					<?php
					echo esc_url(
						add_query_arg(
							array(
								'conv' => $nxwa_key,
								's'    => $nxwa_search,
							),
							$nxwa_base_url
						)
					);
					?>
									" class="<?php echo $nxwa_conv === $nxwa_key ? 'current' : ''; ?>"><?php echo esc_html( $nxwa_label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</form>

		<?php if ( empty( $nxwa_results['items'] ) ) : ?>
			<p class="nxwa-empty"><?php esc_html_e( 'No images match this filter.', 'nexcode-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped nxwa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Image', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Format', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Dimensions', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Size', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'WebP', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Alt', 'nexcode-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'nexcode-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $nxwa_results['items'] as $nxwa_row ) : ?>
					<tr data-id="<?php echo esc_attr( $nxwa_row['id'] ); ?>">
						<td class="nxwa-thumb-cell">
							<?php if ( $nxwa_row['thumb'] ) : ?>
								<img src="<?php echo esc_url( $nxwa_row['thumb'] ); ?>" alt="" width="40" height="40" loading="lazy" />
							<?php endif; ?>
							<div><strong><?php echo esc_html( $nxwa_row['title'] ); ?></strong><br /><code><?php echo esc_html( $nxwa_row['filename'] ); ?></code></div>
						</td>
						<td><?php echo esc_html( str_replace( 'image/', '', (string) $nxwa_row['mime'] ) ); ?></td>
						<td><?php echo $nxwa_row['width'] ? esc_html( $nxwa_row['width'] . '×' . $nxwa_row['height'] ) : '&mdash;'; ?></td>
						<td><?php echo $nxwa_row['filesize'] ? esc_html( size_format( $nxwa_row['filesize'] ) ) : '&mdash;'; ?></td>
						<td class="nxwa-conv-cell"><?php echo wp_kses_post( NXWA_Admin_Pages::badge( $nxwa_row['conversion'] ) ); ?></td>
						<td><?php echo wp_kses_post( NXWA_Admin_Pages::badge( $nxwa_row['alt_status'] ) ); ?></td>
						<td class="nxwa-row-actions">
							<?php if ( $nxwa_row['convertible'] ) : ?>
								<button type="button" class="button button-small nxwa-convert-one"><?php esc_html_e( 'Convert', 'nexcode-webp-alt-auditor' ); ?></button>
							<?php endif; ?>
							<?php if ( is_array( $nxwa_row['webp'] ) ) : ?>
								<button type="button" class="button button-small button-link-delete nxwa-cleanup"><?php esc_html_e( 'Remove WebP', 'nexcode-webp-alt-auditor' ); ?></button>
							<?php endif; ?>
							<a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $nxwa_row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'nexcode-webp-alt-auditor' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$nxwa_links = paginate_links(
				array(
					'base'    => add_query_arg(
						'paged',
						'%#%',
						add_query_arg(
							array(
								'conv' => $nxwa_conv,
								's'    => $nxwa_search,
							),
							$nxwa_base_url
						)
					),
					'format'  => '',
					'current' => $nxwa_paged,
					'total'   => (int) $nxwa_results['pages'],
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
