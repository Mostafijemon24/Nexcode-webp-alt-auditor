<?php
/**
 * Read-only queries over image attachments for the admin inventory and audits.
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides bounded, paginated access to image attachments and their combined
 * conversion + alt-text status. Never loads the whole library into memory.
 */
class NXWA_Attachment_Repository {

	/**
	 * Supported source MIME types for conversion eligibility.
	 *
	 * @return string[]
	 */
	public static function convertible_mimes() {
		return array( 'image/jpeg', 'image/png' );
	}

	/**
	 * Count of all image attachments.
	 *
	 * @return int
	 */
	public function count_images() {
		$counts = wp_count_attachments();
		$total  = 0;
		foreach ( (array) $counts as $mime => $n ) {
			if ( 0 === strpos( $mime, 'image/' ) ) {
				$total += (int) $n;
			}
		}
		return $total;
	}

	/**
	 * Count image attachments with a given conversion status.
	 *
	 * Covers both automatic (on-upload) and batch conversions, because both
	 * record the status in attachment meta.
	 *
	 * @param string $status Conversion status, e.g. 'converted'.
	 * @return int
	 */
	public function count_by_conversion_status( $status ) {
		$query = new WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'image',
				'fields'                 => 'ids',
				'posts_per_page'         => 1,
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => NXWA_WebP_Converter::STATUS_META,
						'value' => sanitize_key( $status ),
					),
				),
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * Query image attachments with combined status, paginated.
	 *
	 * @param array $args { per_page, page, search, conversion_status, alt_status, orderby, order }.
	 * @return array{items:array,total:int,pages:int}
	 */
	public function query( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'per_page'          => 20,
				'page'              => 1,
				'search'            => '',
				'conversion_status' => '',
				'alt_status'        => '',
				'mime'              => 'image',
				'orderby'           => 'date',
				'order'             => 'DESC',
			)
		);

		$per_page = max( 1, min( 100, absint( $args['per_page'] ) ) );
		$page     = max( 1, absint( $args['page'] ) );

		$query_args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => in_array( $args['orderby'], array( 'date', 'title', 'ID' ), true ) ? $args['orderby'] : 'date',
			'order'          => 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC',
			'no_found_rows'  => false,
		);

		// MIME scope.
		if ( 'all' === $args['mime'] ) {
			$query_args['post_mime_type'] = 'image';
		} else {
			$query_args['post_mime_type'] = self::convertible_mimes();
		}

		if ( '' !== $args['search'] ) {
			$query_args['s'] = sanitize_text_field( $args['search'] );
		}

		// Meta-based filters.
		$meta_query = array();

		if ( '' !== $args['conversion_status'] ) {
			$status = sanitize_key( $args['conversion_status'] );
			if ( 'converted' === $status ) {
				$meta_query[] = array(
					'key'   => NXWA_WebP_Converter::STATUS_META,
					'value' => 'converted',
				);
			} elseif ( 'not_converted' === $status ) {
				$meta_query[] = array(
					'relation' => 'OR',
					array(
						'key'     => NXWA_WebP_Converter::META_KEY,
						'compare' => 'NOT EXISTS',
					),
				);
			} elseif ( 'failed' === $status ) {
				$meta_query[] = array(
					'key'   => NXWA_WebP_Converter::STATUS_META,
					'value' => 'failed',
				);
			}
		}

		if ( '' !== $args['alt_status'] ) {
			$alt = sanitize_key( $args['alt_status'] );
			if ( 'missing' === $alt ) {
				$meta_query[] = array(
					'key'     => '_wp_attachment_image_alt',
					'compare' => 'NOT EXISTS',
				);
			} elseif ( 'empty' === $alt ) {
				$meta_query[] = array(
					'key'   => '_wp_attachment_image_alt',
					'value' => '',
				);
			} elseif ( 'present' === $alt ) {
				$meta_query[] = array(
					'key'     => '_wp_attachment_image_alt',
					'value'   => '',
					'compare' => '!=',
				);
			}
		}

		if ( ! empty( $meta_query ) ) {
			$query_args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$q     = new WP_Query( $query_args );
		$items = array();

		foreach ( $q->posts as $post ) {
			$items[] = $this->build_row( $post->ID );
		}

		return array(
			'items' => $items,
			'total' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
		);
	}

	/**
	 * Build a combined status row for a single attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>
	 */
	public function build_row( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$file          = get_attached_file( $attachment_id );
		$meta          = wp_get_attachment_metadata( $attachment_id );
		$mime          = get_post_mime_type( $attachment_id );
		$alt           = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		$has_alt_meta  = metadata_exists( 'post', $attachment_id, '_wp_attachment_image_alt' );
		$webp          = get_post_meta( $attachment_id, NXWA_WebP_Converter::META_KEY, true );
		$status        = get_post_meta( $attachment_id, NXWA_WebP_Converter::STATUS_META, true );

		$filesize = 0;
		if ( $file && file_exists( $file ) ) {
			$filesize = (int) filesize( $file );
		}

		return array(
			'id'          => $attachment_id,
			'title'       => get_the_title( $attachment_id ),
			'filename'    => $file ? wp_basename( $file ) : '',
			'thumb'       => wp_get_attachment_image_url( $attachment_id, 'thumbnail' ),
			'mime'        => $mime,
			'width'       => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
			'height'      => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
			'filesize'    => $filesize,
			'alt'         => is_string( $alt ) ? $alt : '',
			'alt_status'  => NXWA_Alt_Review_Rules::classify( $has_alt_meta, is_string( $alt ) ? $alt : '' ),
			'conversion'  => $status ? $status : ( in_array( $mime, self::convertible_mimes(), true ) ? 'not_processed' : 'unsupported' ),
			'webp'        => is_array( $webp ) ? $webp : null,
			'convertible' => in_array( $mime, self::convertible_mimes(), true ),
		);
	}

	/**
	 * Retrieve a bounded list of attachment IDs eligible for conversion.
	 *
	 * @param int $limit  Max IDs to return.
	 * @param int $offset Offset for scanning.
	 * @return int[]
	 */
	public function eligible_ids( $limit = 100, $offset = 0 ) {
		$q = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => self::convertible_mimes(),
				'posts_per_page' => max( 1, min( 500, absint( $limit ) ) ),
				'offset'         => max( 0, absint( $offset ) ),
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		return array_map( 'intval', $q->posts );
	}
}
