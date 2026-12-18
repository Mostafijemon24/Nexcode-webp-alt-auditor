<?php
/**
 * Alt-text auditor over Media Library attachments.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and safely updates attachment alternative text, and summarizes audit
 * status across the library.
 *
 * Review/exclusion state is stored in a single plugin-owned post meta key
 * (`_nxwa_alt_review`) rather than a custom table.
 */
class NXWA_Alt_Auditor {

	/**
	 * Meta key for persistent review/exclusion state.
	 */
	const REVIEW_META = '_nxwa_alt_review';

	/**
	 * WordPress core alt meta key.
	 */
	const ALT_META = '_wp_attachment_image_alt';

	/**
	 * Settings.
	 *
	 * @var NXWA_Settings
	 */
	private $settings;

	/**
	 * Activity log.
	 *
	 * @var NXWA_Activity_Log
	 */
	private $log;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Settings     $settings Settings.
	 * @param NXWA_Activity_Log $log      Activity log.
	 */
	public function __construct( NXWA_Settings $settings, NXWA_Activity_Log $log ) {
		$this->settings = $settings;
		$this->log      = $log;
	}

	/**
	 * Get the alt-text audit detail for a single attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>|WP_Error
	 */
	public function get_detail( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return new WP_Error( 'nxwa_not_attachment', __( 'Invalid attachment.', 'nexcode-webp-alt-auditor' ) );
		}

		$exists   = metadata_exists( 'post', $attachment_id, self::ALT_META );
		$alt      = (string) get_post_meta( $attachment_id, self::ALT_META, true );
		$file     = get_attached_file( $attachment_id );
		$filename = $file ? wp_basename( $file ) : '';
		$status   = NXWA_Alt_Review_Rules::classify( $exists, $alt );
		$review   = get_post_meta( $attachment_id, self::REVIEW_META, true );

		$flags = array();
		if ( $this->settings->get( 'review_heuristics', true ) && NXWA_Alt_Review_Rules::PRESENT === $status ) {
			$flags = NXWA_Alt_Review_Rules::review_flags( $alt, $filename );
		}

		return array(
			'id'           => $attachment_id,
			'alt'          => $alt,
			'status'       => $status,
			'review_state' => in_array( $review, array( 'reviewed', 'excluded' ), true ) ? $review : '',
			'flags'        => $flags,
			'filename'     => $filename,
		);
	}

	/**
	 * Update an attachment's alt text. Never auto-generates values.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $alt           New alt value (empty string allowed = intentional).
	 * @return true|WP_Error
	 */
	public function update_alt( $attachment_id, $alt ) {
		$attachment_id = (int) $attachment_id;
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return new WP_Error( 'nxwa_not_attachment', __( 'Invalid attachment.', 'nexcode-webp-alt-auditor' ) );
		}

		// Alt text is plain text; sanitize but preserve an intentional empty string.
		$clean = sanitize_text_field( wp_unslash( $alt ) );
		update_post_meta( $attachment_id, self::ALT_META, $clean );

		$this->log->log(
			'alt_update',
			sprintf( 'Alt text updated for attachment #%d.', $attachment_id ),
			$attachment_id,
			NXWA_Activity_Log::INFO
		);

		return true;
	}

	/**
	 * Mark an attachment as reviewed or excluded (or clear).
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $state         'reviewed' | 'excluded' | '' (clear).
	 * @return true|WP_Error
	 */
	public function set_review_state( $attachment_id, $state ) {
		$attachment_id = (int) $attachment_id;
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return new WP_Error( 'nxwa_not_attachment', __( 'Invalid attachment.', 'nexcode-webp-alt-auditor' ) );
		}

		$state = sanitize_key( $state );
		if ( '' === $state ) {
			delete_post_meta( $attachment_id, self::REVIEW_META );
		} elseif ( in_array( $state, array( 'reviewed', 'excluded' ), true ) ) {
			update_post_meta( $attachment_id, self::REVIEW_META, $state );
		} else {
			return new WP_Error( 'nxwa_bad_state', __( 'Invalid review state.', 'nexcode-webp-alt-auditor' ) );
		}

		$this->log->log( 'alt_review', sprintf( 'Review state set to "%s" for #%d.', $state ? $state : 'cleared', $attachment_id ), $attachment_id );
		return true;
	}

	/**
	 * Summarize audit counts across the library using lightweight meta queries.
	 *
	 * @return array<string,int>
	 */
	public function summary() {
		$mimes = NXWA_Attachment_Repository::convertible_mimes();

		$present = $this->count(
			array(
				array(
					'key'     => self::ALT_META,
					'value'   => '',
					'compare' => '!=',
				),
			),
			$mimes
		);
		$empty   = $this->count(
			array(
				array(
					'key'   => self::ALT_META,
					'value' => '',
				),
			),
			$mimes
		);
		$missing = $this->count(
			array(
				array(
					'key'     => self::ALT_META,
					'compare' => 'NOT EXISTS',
				),
			),
			$mimes
		);

		return array(
			'present' => $present,
			'empty'   => $empty,
			'missing' => $missing,
			'total'   => $present + $empty + $missing,
		);
	}

	/**
	 * Count attachments matching a meta query within the given MIME scope.
	 *
	 * @param array    $meta_query Meta query clauses.
	 * @param string[] $mimes      MIME scope.
	 * @return int
	 */
	private function count( $meta_query, $mimes ) {
		$q = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => $mimes,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => false,
				'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);
		return (int) $q->found_posts;
	}

	/**
	 * Build a sanitized export array of audit results (for CSV/JSON download).
	 *
	 * @param int $limit Max rows.
	 * @return array<int,array<string,string>>
	 */
	public function export_rows( $limit = 1000 ) {
		$repo = new NXWA_Attachment_Repository();
		$data = $repo->query(
			array(
				'per_page' => max( 1, min( 5000, absint( $limit ) ) ),
				'page'     => 1,
				'mime'     => 'all',
			)
		);

		$rows = array();
		foreach ( $data['items'] as $item ) {
			$rows[] = array(
				'id'         => (string) $item['id'],
				'filename'   => $item['filename'],
				'alt_status' => $item['alt_status'],
				'alt_text'   => $item['alt'],
				'mime'       => $item['mime'],
			);
		}
		return $rows;
	}
}
