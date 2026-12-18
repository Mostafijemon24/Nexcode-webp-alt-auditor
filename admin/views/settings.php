<?php
/**
 * Settings view (WordPress Settings API, single option array).
 *
 * @package Nexcode_WebP_Alt_Auditor
 * @var array $data Context from NXWA_Admin_Pages::render_settings().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nxwa_s      = $data['settings'];
$nxwa_report = $data['report'];
$nxwa_name   = NXWA_Settings::OPTION;
?>
<div class="wrap nxwa-wrap">
	<?php NXWA_Admin_Pages::header( __( 'Settings', 'nexcode-webp-alt-auditor' ), __( 'All values are validated and clamped on the server.', 'nexcode-webp-alt-auditor' ) ); ?>

	<?php settings_errors(); ?>

	<form method="post" action="options.php" class="nxwa-settings-form">
		<?php settings_fields( NXWA_Settings::GROUP ); ?>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'General', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Automatic conversion', 'nexcode-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[auto_convert]" value="1" <?php checked( $nxwa_s['auto_convert'] ); ?> /> <?php esc_html_e( 'Convert supported images automatically on upload', 'nexcode-webp-alt-auditor' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Admin notices', 'nexcode-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[admin_notices]" value="1" <?php checked( $nxwa_s['admin_notices'] ); ?> /> <?php esc_html_e( 'Show plugin admin notices', 'nexcode-webp-alt-auditor' ); ?></label></td>
				</tr>
			</table>
		</div>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'WebP Conversion', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="nxwa-quality"><?php esc_html_e( 'WebP quality', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td>
						<input type="number" id="nxwa-quality" name="<?php echo esc_attr( $nxwa_name ); ?>[quality]" value="<?php echo esc_attr( (int) $nxwa_s['quality'] ); ?>" min="<?php echo esc_attr( NXWA_Settings::QUALITY_MIN ); ?>" max="<?php echo esc_attr( NXWA_Settings::QUALITY_MAX ); ?>" />
						<p class="description"><?php esc_html_e( 'Lossy quality for WebP output (40–100). Default 82. Best value depends on image content.', 'nexcode-webp-alt-auditor' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Source formats', 'nexcode-webp-alt-auditor' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[source_formats][]" value="image/jpeg" <?php checked( in_array( 'image/jpeg', (array) $nxwa_s['source_formats'], true ) ); ?> /> JPEG</label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[source_formats][]" value="image/png" <?php checked( in_array( 'image/png', (array) $nxwa_s['source_formats'], true ) ); ?> /> PNG</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Thumbnails', 'nexcode-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[convert_thumbnails]" value="1" <?php checked( $nxwa_s['convert_thumbnails'] ); ?> /> <?php esc_html_e( 'Also generate WebP for each registered image size', 'nexcode-webp-alt-auditor' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="nxwa-maxmb"><?php esc_html_e( 'Max source size (MB)', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="nxwa-maxmb" name="<?php echo esc_attr( $nxwa_name ); ?>[max_source_mb]" value="<?php echo esc_attr( (int) $nxwa_s['max_source_mb'] ); ?>" min="1" max="<?php echo esc_attr( NXWA_Settings::MAX_FILESIZE_MB_CEIL ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="nxwa-maxdim"><?php esc_html_e( 'Max dimension (px/edge)', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="nxwa-maxdim" name="<?php echo esc_attr( $nxwa_name ); ?>[max_dimension]" value="<?php echo esc_attr( (int) $nxwa_s['max_dimension'] ); ?>" min="256" max="<?php echo esc_attr( NXWA_Settings::MAX_DIMENSION_CEIL ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Larger-output policy', 'nexcode-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[skip_if_larger]" value="1" <?php checked( $nxwa_s['skip_if_larger'] ); ?> /> <?php esc_html_e( 'Discard a WebP derivative if it is not smaller than the source', 'nexcode-webp-alt-auditor' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Original files', 'nexcode-webp-alt-auditor' ); ?></th>
					<td>
						<label><input type="checkbox" checked disabled /> <?php esc_html_e( 'Originals are always preserved', 'nexcode-webp-alt-auditor' ); ?></label>
						<input type="hidden" name="<?php echo esc_attr( $nxwa_name ); ?>[keep_original]" value="1" />
						<p class="description"><?php esc_html_e( 'Deleting originals is intentionally not offered: it would break thumbnails, srcset, and rollback.', 'nexcode-webp-alt-auditor' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'Image Delivery', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="nxwa-delivery"><?php esc_html_e( 'Frontend delivery mode', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td>
						<select id="nxwa-delivery" name="<?php echo esc_attr( $nxwa_name ); ?>[delivery_mode]">
							<option value="off" <?php selected( $nxwa_s['delivery_mode'], 'off' ); ?>><?php esc_html_e( 'Off — conversion only (recommended first)', 'nexcode-webp-alt-auditor' ); ?></option>
							<option value="picture" <?php selected( $nxwa_s['delivery_mode'], 'picture' ); ?>><?php esc_html_e( 'Picture tag (safe fallback)', 'nexcode-webp-alt-auditor' ); ?></option>
							<option value="rewrite" <?php selected( $nxwa_s['delivery_mode'], 'rewrite' ); ?>><?php esc_html_e( 'Srcset rewrite (experimental)', 'nexcode-webp-alt-auditor' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Delivery is separate from conversion. "Picture tag" keeps the original image as a universal fallback and never rewrites stored content.', 'nexcode-webp-alt-auditor' ); ?></p>
						<button type="button" class="button" id="nxwa-rollback-delivery"><?php esc_html_e( 'Disable delivery now (rollback)', 'nexcode-webp-alt-auditor' ); ?></button>
					</td>
				</tr>
			</table>
		</div>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'Alt-Text Auditing', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="nxwa-scope"><?php esc_html_e( 'Audit scope', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td>
						<select id="nxwa-scope" name="<?php echo esc_attr( $nxwa_name ); ?>[audit_scope]">
							<option value="image" <?php selected( $nxwa_s['audit_scope'], 'image' ); ?>><?php esc_html_e( 'Convertible images (JPEG/PNG)', 'nexcode-webp-alt-auditor' ); ?></option>
							<option value="all" <?php selected( $nxwa_s['audit_scope'], 'all' ); ?>><?php esc_html_e( 'All image attachments', 'nexcode-webp-alt-auditor' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Review heuristics', 'nexcode-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[review_heuristics]" value="1" <?php checked( $nxwa_s['review_heuristics'] ); ?> /> <?php esc_html_e( 'Flag possibly low-quality alt text for human review (suggestions only)', 'nexcode-webp-alt-auditor' ); ?></label></td>
				</tr>
			</table>
		</div>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'Processing', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="nxwa-batch"><?php esc_html_e( 'Batch size', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="nxwa-batch" name="<?php echo esc_attr( $nxwa_name ); ?>[batch_size]" value="<?php echo esc_attr( (int) $nxwa_s['batch_size'] ); ?>" min="<?php echo esc_attr( NXWA_Settings::BATCH_MIN ); ?>" max="<?php echo esc_attr( NXWA_Settings::BATCH_MAX ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="nxwa-attempts"><?php esc_html_e( 'Max retry attempts', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="nxwa-attempts" name="<?php echo esc_attr( $nxwa_name ); ?>[max_attempts]" value="<?php echo esc_attr( (int) $nxwa_s['max_attempts'] ); ?>" min="1" max="10" /></td>
				</tr>
			</table>
		</div>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'Privacy & Logs', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="nxwa-loglevel"><?php esc_html_e( 'Logging level', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td>
						<select id="nxwa-loglevel" name="<?php echo esc_attr( $nxwa_name ); ?>[log_level]">
							<?php foreach ( array( 'off', 'error', 'info', 'debug' ) as $nxwa_lvl ) : ?>
								<option value="<?php echo esc_attr( $nxwa_lvl ); ?>" <?php selected( $nxwa_s['log_level'], $nxwa_lvl ); ?>><?php echo esc_html( ucfirst( $nxwa_lvl ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nxwa-retention"><?php esc_html_e( 'Log retention (days)', 'nexcode-webp-alt-auditor' ); ?></label></th>
					<td><input type="number" id="nxwa-retention" name="<?php echo esc_attr( $nxwa_name ); ?>[log_retention_days]" value="<?php echo esc_attr( (int) $nxwa_s['log_retention_days'] ); ?>" min="1" max="365" /></td>
				</tr>
			</table>
		</div>

		<div class="nxwa-panel">
			<h2><?php esc_html_e( 'Advanced', 'nexcode-webp-alt-auditor' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Debug mode', 'nexcode-webp-alt-auditor' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $nxwa_name ); ?>[debug_mode]" value="1" <?php checked( $nxwa_s['debug_mode'] ); ?> /> <?php esc_html_e( 'Enable verbose debug logging', 'nexcode-webp-alt-auditor' ); ?></label></td>
				</tr>
			</table>
		</div>

		<?php submit_button(); ?>
	</form>
</div>
