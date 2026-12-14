<?php
/**
 * Image Inventory view (unified conversion + alt status).
 *
 * @package Clean_WebP_Alt_Auditor
 * @var array $data Context from CWAA_Admin_Pages::render_inventory().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cwaa_results = $data['results'];
$cwaa_paged   = (int) $data['paged'];
$cwaa_search  = $data['search'];
$cwaa_conv    = $data['conv'];

$cwaa_base_url = admin_url( 'admin.php?page=cwaa-inventory' );
$cwaa_filters  = array(
	''              => __( 'All', 'clean-webp-alt-auditor' ),
	'converted'     => __( 'Converted', 'clean-webp-alt-auditor' ),
	'not_converted' => __( 'Not converted', 'clean-webp-alt-auditor' ),
	'failed'        => __( 'Failed', 'clean-webp-alt-auditor' ),
);
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Image Inventory', 'clean-webp-alt-auditor' ), __( 'Every eligible image with its conversion and alt-text status in one place.', 'clean-webp-alt-auditor' ) ); ?>

	<div class="cwaa-panel">
		<form method="get" class="cwaa-filters">
			<input type="hidden" name="page" value="cwaa-inventory" />
			<p class="search-box">
				<label class="screen-reader-text" for="cwaa-inv-s"><?php esc_html_e( 'Search images', 'clean-webp-alt-auditor' ); ?></label>
				<input type="search" id="cwaa-inv-s" name="s" value="<?php echo esc_attr( $cwaa_search ); ?>" placeholder="<?php esc_attr_e( 'Search title or filename', 'clean-webp-alt-auditor' ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'clean-webp-alt-auditor' ); ?></button>
			</p>
			<ul class="subsubsub">
				<?php foreach ( $cwaa_filters as $cwaa_key => $cwaa_label ) : ?>
					<li><a href="<?php echo esc_url( add_query_arg( array( 'conv' => $cwaa_key, 's' => $cwaa_search ), $cwaa_base_url ) ); ?>" class="<?php echo $cwaa_conv === $cwaa_key ? 'current' : ''; ?>"><?php echo esc_html( $cwaa_label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</form>

		<?php if ( empty( $cwaa_results['items'] ) ) : ?>
			<p class="cwaa-empty"><?php esc_html_e( 'No images match this filter.', 'clean-webp-alt-auditor' ); ?></p>
		<?php else : ?>
			<table class="widefat striped cwaa-table">
				<thead><tr>
					<th><?php esc_html_e( 'Image', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Format', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Dimensions', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Size', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'WebP', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Alt', 'clean-webp-alt-auditor' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'clean-webp-alt-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $cwaa_results['items'] as $cwaa_row ) : ?>
					<tr data-id="<?php echo esc_attr( $cwaa_row['id'] ); ?>">
						<td class="cwaa-thumb-cell">
							<?php if ( $cwaa_row['thumb'] ) : ?>
								<img src="<?php echo esc_url( $cwaa_row['thumb'] ); ?>" alt="" width="40" height="40" loading="lazy" />
							<?php endif; ?>
							<div><strong><?php echo esc_html( $cwaa_row['title'] ); ?></strong><br /><code><?php echo esc_html( $cwaa_row['filename'] ); ?></code></div>
						</td>
						<td><?php echo esc_html( str_replace( 'image/', '', (string) $cwaa_row['mime'] ) ); ?></td>
						<td><?php echo $cwaa_row['width'] ? esc_html( $cwaa_row['width'] . '×' . $cwaa_row['height'] ) : '&mdash;'; ?></td>
						<td><?php echo $cwaa_row['filesize'] ? esc_html( size_format( $cwaa_row['filesize'] ) ) : '&mdash;'; ?></td>
						<td class="cwaa-conv-cell"><?php echo wp_kses_post( CWAA_Admin_Pages::badge( $cwaa_row['conversion'] ) ); ?></td>
						<td><?php echo wp_kses_post( CWAA_Admin_Pages::badge( $cwaa_row['alt_status'] ) ); ?></td>
						<td class="cwaa-row-actions">
							<?php if ( $cwaa_row['convertible'] ) : ?>
								<button type="button" class="button button-small cwaa-convert-one"><?php esc_html_e( 'Convert', 'clean-webp-alt-auditor' ); ?></button>
							<?php endif; ?>
							<?php if ( is_array( $cwaa_row['webp'] ) ) : ?>
								<button type="button" class="button button-small button-link-delete cwaa-cleanup"><?php esc_html_e( 'Remove WebP', 'clean-webp-alt-auditor' ); ?></button>
							<?php endif; ?>
							<a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $cwaa_row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'clean-webp-alt-auditor' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$cwaa_links = paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%', add_query_arg( array( 'conv' => $cwaa_conv, 's' => $cwaa_search ), $cwaa_base_url ) ),
					'format'  => '',
					'current' => $cwaa_paged,
					'total'   => (int) $cwaa_results['pages'],
					'type'    => 'plain',
				)
			);
			if ( $cwaa_links ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $cwaa_links ) . '</div></div>';
			}
			?>
		<?php endif; ?>
	</div>
</div>
