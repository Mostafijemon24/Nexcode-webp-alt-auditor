<?php
/**
 * Settings view (WordPress Settings API, single option array).
 *
 * @package Clean_WebP_Alt_Auditor
 * @var array $data Context from CWAA_Admin_Pages::render_settings().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cwaa_s      = $data['settings'];
$cwaa_report = $data['report'];
$cwaa_name   = CWAA_Settings::OPTION;
?>
<div class="wrap cwaa-wrap">
	<?php CWAA_Admin_Pages::header( __( 'Settings', 'clean-webp-alt-auditor' ), __( 'All values are validated and clamped on the server.', 'clean-webp-alt-auditor' ) ); ?>

	<form method="post" action="options.php" class="cwaa-settings-form">
		<?php settings_fields( CWAA_Settings::GROUP ); ?>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'General', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Automatic conversion', 'clean-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[auto_convert]" value="1" <?php checked( $cwaa_s['auto_convert'] ); ?> /> <?php esc_html_e( 'Convert supported images automatically on upload', 'clean-webp-alt-auditor' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Admin notices', 'clean-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[admin_notices]" value="1" <?php checked( $cwaa_s['admin_notices'] ); ?> /> <?php esc_html_e( 'Show plugin admin notices', 'clean-webp-alt-auditor' ); ?></label></td>
				</tr>
			</table>
		</div>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'WebP Conversion', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cwaa-quality"><?php esc_html_e( 'WebP quality', 'clean-webp-alt-auditor' ); ?></label></th>
					<td>
						<input type="number" id="cwaa-quality" name="<?php echo esc_attr( $cwaa_name ); ?>[quality]" value="<?php echo esc_attr( (int) $cwaa_s['quality'] ); ?>" min="<?php echo esc_attr( CWAA_Settings::QUALITY_MIN ); ?>" max="<?php echo esc_attr( CWAA_Settings::QUALITY_MAX ); ?>" />
						<p class="description"><?php esc_html_e( 'Lossy quality for WebP output (40–100). Default 82. Best value depends on image content.', 'clean-webp-alt-auditor' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Source formats', 'clean-webp-alt-auditor' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[source_formats][]" value="image/jpeg" <?php checked( in_array( 'image/jpeg', (array) $cwaa_s['source_formats'], true ) ); ?> /> JPEG</label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[source_formats][]" value="image/png" <?php checked( in_array( 'image/png', (array) $cwaa_s['source_formats'], true ) ); ?> /> PNG</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Thumbnails', 'clean-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[convert_thumbnails]" value="1" <?php checked( $cwaa_s['convert_thumbnails'] ); ?> /> <?php esc_html_e( 'Also generate WebP for each registered image size', 'clean-webp-alt-auditor' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="cwaa-maxmb"><?php esc_html_e( 'Max source size (MB)', 'clean-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="cwaa-maxmb" name="<?php echo esc_attr( $cwaa_name ); ?>[max_source_mb]" value="<?php echo esc_attr( (int) $cwaa_s['max_source_mb'] ); ?>" min="1" max="<?php echo esc_attr( CWAA_Settings::MAX_FILESIZE_MB_CEIL ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cwaa-maxdim"><?php esc_html_e( 'Max dimension (px/edge)', 'clean-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="cwaa-maxdim" name="<?php echo esc_attr( $cwaa_name ); ?>[max_dimension]" value="<?php echo esc_attr( (int) $cwaa_s['max_dimension'] ); ?>" min="256" max="<?php echo esc_attr( CWAA_Settings::MAX_DIMENSION_CEIL ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Larger-output policy', 'clean-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[skip_if_larger]" value="1" <?php checked( $cwaa_s['skip_if_larger'] ); ?> /> <?php esc_html_e( 'Discard a WebP derivative if it is not smaller than the source', 'clean-webp-alt-auditor' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Original files', 'clean-webp-alt-auditor' ); ?></th>
					<td>
						<label><input type="checkbox" checked disabled /> <?php esc_html_e( 'Originals are always preserved', 'clean-webp-alt-auditor' ); ?></label>
						<input type="hidden" name="<?php echo esc_attr( $cwaa_name ); ?>[keep_original]" value="1" />
						<p class="description"><?php esc_html_e( 'Deleting originals is intentionally not offered: it would break thumbnails, srcset, and rollback.', 'clean-webp-alt-auditor' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'Image Delivery', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cwaa-delivery"><?php esc_html_e( 'Frontend delivery mode', 'clean-webp-alt-auditor' ); ?></label></th>
					<td>
						<select id="cwaa-delivery" name="<?php echo esc_attr( $cwaa_name ); ?>[delivery_mode]">
							<option value="off" <?php selected( $cwaa_s['delivery_mode'], 'off' ); ?>><?php esc_html_e( 'Off — conversion only (recommended first)', 'clean-webp-alt-auditor' ); ?></option>
							<option value="picture" <?php selected( $cwaa_s['delivery_mode'], 'picture' ); ?>><?php esc_html_e( 'Picture tag (safe fallback)', 'clean-webp-alt-auditor' ); ?></option>
							<option value="rewrite" <?php selected( $cwaa_s['delivery_mode'], 'rewrite' ); ?>><?php esc_html_e( 'Srcset rewrite (experimental)', 'clean-webp-alt-auditor' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Delivery is separate from conversion. "Picture tag" keeps the original image as a universal fallback and never rewrites stored content.', 'clean-webp-alt-auditor' ); ?></p>
						<button type="button" class="button" id="cwaa-rollback-delivery"><?php esc_html_e( 'Disable delivery now (rollback)', 'clean-webp-alt-auditor' ); ?></button>
					</td>
				</tr>
			</table>
		</div>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'Alt-Text Auditing', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cwaa-scope"><?php esc_html_e( 'Audit scope', 'clean-webp-alt-auditor' ); ?></label></th>
					<td>
						<select id="cwaa-scope" name="<?php echo esc_attr( $cwaa_name ); ?>[audit_scope]">
							<option value="image" <?php selected( $cwaa_s['audit_scope'], 'image' ); ?>><?php esc_html_e( 'Convertible images (JPEG/PNG)', 'clean-webp-alt-auditor' ); ?></option>
							<option value="all" <?php selected( $cwaa_s['audit_scope'], 'all' ); ?>><?php esc_html_e( 'All image attachments', 'clean-webp-alt-auditor' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Review heuristics', 'clean-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[review_heuristics]" value="1" <?php checked( $cwaa_s['review_heuristics'] ); ?> /> <?php esc_html_e( 'Flag possibly low-quality alt text for human review (suggestions only)', 'clean-webp-alt-auditor' ); ?></label></td>
				</tr>
			</table>
		</div>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'Processing', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cwaa-batch"><?php esc_html_e( 'Batch size', 'clean-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="cwaa-batch" name="<?php echo esc_attr( $cwaa_name ); ?>[batch_size]" value="<?php echo esc_attr( (int) $cwaa_s['batch_size'] ); ?>" min="<?php echo esc_attr( CWAA_Settings::BATCH_MIN ); ?>" max="<?php echo esc_attr( CWAA_Settings::BATCH_MAX ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cwaa-attempts"><?php esc_html_e( 'Max retry attempts', 'clean-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="cwaa-attempts" name="<?php echo esc_attr( $cwaa_name ); ?>[max_attempts]" value="<?php echo esc_attr( (int) $cwaa_s['max_attempts'] ); ?>" min="1" max="10" /></td>
				</tr>
			</table>
		</div>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'Privacy & Logs', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cwaa-loglevel"><?php esc_html_e( 'Logging level', 'clean-webp-alt-auditor' ); ?></label></th>
					<td>
						<select id="cwaa-loglevel" name="<?php echo esc_attr( $cwaa_name ); ?>[log_level]">
							<?php foreach ( array( 'off', 'error', 'info', 'debug' ) as $cwaa_lvl ) : ?>
								<option value="<?php echo esc_attr( $cwaa_lvl ); ?>" <?php selected( $cwaa_s['log_level'], $cwaa_lvl ); ?>><?php echo esc_html( ucfirst( $cwaa_lvl ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cwaa-retention"><?php esc_html_e( 'Log retention (days)', 'clean-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="cwaa-retention" name="<?php echo esc_attr( $cwaa_name ); ?>[log_retention_days]" value="<?php echo esc_attr( (int) $cwaa_s['log_retention_days'] ); ?>" min="1" max="365" /></td>
				</tr>
			</table>
		</div>

		<div class="cwaa-panel">
			<h2><?php esc_html_e( 'Advanced', 'clean-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Debug mode', 'clean-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $cwaa_name ); ?>[debug_mode]" value="1" <?php checked( $cwaa_s['debug_mode'] ); ?> /> <?php esc_html_e( 'Enable verbose debug logging', 'clean-webp-alt-auditor' ); ?></label></td>
				</tr>
			</table>
		</div>

		<?php submit_button(); ?>
	</form>
</div>
