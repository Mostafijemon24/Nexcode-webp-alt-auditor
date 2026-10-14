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

$results = $data['results'];
$paged   = (int) $data['paged'];
$search  = $data['search'];
$conv    = $data['conv'];

$base_url = admin_url( 'admin.php?page=cwaa-inventory' );
$filters  = array(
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
				<input type="search" id="cwaa-inv-s" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search title or filename', 'clean-webp-alt-auditor' ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'clean-webp-alt-auditor' ); ?></button>
			</p>
			<ul class="subsubsub">
				<?php foreach ( $filters as $key => $label ) : ?>
					<li><a href="<?php echo esc_url( add_query_arg( array( 'conv' => $key, 's' => $search ), $base_url ) ); ?>" class="<?php echo $conv === $key ? 'current' : ''; ?>"><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</form>

		<?php if ( empty( $results['items'] ) ) : ?>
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
				<?php foreach ( $results['items'] as $row ) : ?>
					<tr data-id="<?php echo esc_attr( $row['id'] ); ?>">
						<td class="cwaa-thumb-cell">
							<?php if ( $row['thumb'] ) : ?>
								<img src="<?php echo esc_url( $row['thumb'] ); ?>" alt="" width="40" height="40" loading="lazy" />
							<?php endif; ?>
							<div><strong><?php echo esc_html( $row['title'] ); ?></strong><br /><code><?php echo esc_html( $row['filename'] ); ?></code></div>
						</td>
						<td><?php echo esc_html( str_replace( 'image/', '', (string) $row['mime'] ) ); ?></td>
						<td><?php echo $row['width'] ? esc_html( $row['width'] . '×' . $row['height'] ) : '&mdash;'; ?></td>
						<td><?php echo $row['filesize'] ? esc_html( size_format( $row['filesize'] ) ) : '&mdash;'; ?></td>
						<td class="cwaa-conv-cell"><?php echo wp_kses_post( CWAA_Admin_Pages::badge( $row['conversion'] ) ); ?></td>
						<td><?php echo wp_kses_post( CWAA_Admin_Pages::badge( $row['alt_status'] ) ); ?></td>
						<td class="cwaa-row-actions">
							<?php if ( $row['convertible'] ) : ?>
								<button type="button" class="button button-small cwaa-convert-one"><?php esc_html_e( 'Convert', 'clean-webp-alt-auditor' ); ?></button>
							<?php endif; ?>
							<?php if ( is_array( $row['webp'] ) ) : ?>
								<button type="button" class="button button-small button-link-delete cwaa-cleanup"><?php esc_html_e( 'Remove WebP', 'clean-webp-alt-auditor' ); ?></button>
							<?php endif; ?>
							<a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'clean-webp-alt-auditor' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$links = paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%', add_query_arg( array( 'conv' => $conv, 's' => $search ), $base_url ) ),
					'format'  => '',
					'current' => $paged,
					'total'   => (int) $results['pages'],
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
