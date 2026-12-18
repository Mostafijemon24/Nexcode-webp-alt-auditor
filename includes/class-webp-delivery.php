<?php
/**
 * Frontend WebP delivery (opt-in, non-destructive).
 *
 * @package Nexcode_WebP_Alt_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serves WebP derivatives on the frontend without altering stored content.
 *
 * Delivery is a SEPARATE capability from conversion and is OFF by default.
 * The default supported strategy is `picture`: content <img> tags are wrapped
 * in a <picture> element that offers a WebP <source> while keeping the original
 * <img> as a universal fallback. This never breaks srcset/sizes, never rewrites
 * stored database content, and degrades gracefully in browsers without WebP.
 *
 * An experimental `rewrite` mode (srcset URL substitution) is exposed but
 * documented as higher-risk in docs/IMAGE_CONVERSION.md.
 */
class NXWA_WebP_Delivery {

	/**
	 * Settings.
	 *
	 * @var NXWA_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param NXWA_Settings $settings Settings.
	 */
	public function __construct( NXWA_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register frontend filters only when delivery is enabled.
	 *
	 * @return void
	 */
	public function register() {
		$mode = $this->settings->get( 'delivery_mode', 'off' );
		if ( 'off' === $mode || is_admin() ) {
			return;
		}

		if ( 'picture' === $mode ) {
			// WP 6.0+: filter each content image tag individually.
			add_filter( 'wp_content_img_tag', array( $this, 'wrap_in_picture' ), 20, 1 );
		} elseif ( 'rewrite' === $mode ) {
			add_filter( 'wp_calculate_image_srcset', array( $this, 'rewrite_srcset' ), 20, 1 );
		}
	}

	/**
	 * Map a file URL inside the uploads directory to its `.webp` derivative URL
	 * when the derivative actually exists on disk.
	 *
	 * @param string $url Source image URL.
	 * @return string|false WebP URL or false.
	 */
	public function webp_url_for( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}

		$uploads = wp_get_upload_dir();
		if ( empty( $uploads['baseurl'] ) || empty( $uploads['basedir'] ) ) {
			return false;
		}

		// Only operate within the uploads directory.
		if ( 0 !== strpos( $url, $uploads['baseurl'] ) ) {
			return false;
		}

		$relative  = ltrim( substr( $url, strlen( $uploads['baseurl'] ) ), '/' );
		$file_path = trailingslashit( $uploads['basedir'] ) . $relative;
		$webp_path = $file_path . '.webp';

		if ( ! file_exists( $webp_path ) ) {
			return false;
		}

		return $url . '.webp';
	}

	/**
	 * Wrap a content <img> tag in a <picture> with a WebP source.
	 *
	 * @param string $filtered_image The full <img> tag.
	 * @return string
	 */
	public function wrap_in_picture( $filtered_image ) {
		if ( ! is_string( $filtered_image ) || false === strpos( $filtered_image, '<img' ) ) {
			return $filtered_image;
		}
		// Avoid double-wrapping.
		if ( false !== strpos( $filtered_image, '<picture' ) ) {
			return $filtered_image;
		}

		// Pull the src.
		if ( ! preg_match( '/\ssrc=["\']([^"\']+)["\']/i', $filtered_image, $m ) ) {
			return $filtered_image;
		}
		$src      = $m[1];
		$webp_src = $this->webp_url_for( $src );
		if ( ! $webp_src ) {
			return $filtered_image;
		}

		// Build a WebP srcset mirroring any existing srcset where derivatives exist.
		$webp_srcset = '';
		if ( preg_match( '/\ssrcset=["\']([^"\']+)["\']/i', $filtered_image, $sm ) ) {
			$candidates = array_map( 'trim', explode( ',', $sm[1] ) );
			$converted  = array();
			foreach ( $candidates as $candidate ) {
				$parts = preg_split( '/\s+/', $candidate );
				if ( empty( $parts[0] ) ) {
					continue;
				}
				$webp = $this->webp_url_for( $parts[0] );
				if ( $webp ) {
					$descriptor  = isset( $parts[1] ) ? ' ' . $parts[1] : '';
					$converted[] = esc_url( $webp ) . $descriptor;
				}
			}
			if ( $converted ) {
				$webp_srcset = implode( ', ', $converted );
			}
		}

		$source_attr = $webp_srcset
			? 'srcset="' . esc_attr( $webp_srcset ) . '"'
			: 'srcset="' . esc_url( $webp_src ) . '"';

		$sizes = '';
		if ( preg_match( '/\ssizes=["\']([^"\']+)["\']/i', $filtered_image, $zm ) ) {
			$sizes = ' sizes="' . esc_attr( $zm[1] ) . '"';
		}

		return '<picture><source ' . $source_attr . $sizes . ' type="image/webp" />' . $filtered_image . '</picture>';
	}

	/**
	 * Experimental: substitute srcset URLs with WebP derivatives where available.
	 *
	 * @param array $sources srcset sources keyed by width.
	 * @return array
	 */
	public function rewrite_srcset( $sources ) {
		if ( ! is_array( $sources ) ) {
			return $sources;
		}
		foreach ( $sources as $width => $source ) {
			if ( empty( $source['url'] ) ) {
				continue;
			}
			$webp = $this->webp_url_for( $source['url'] );
			if ( $webp ) {
				$sources[ $width ]['url'] = $webp;
			}
		}
		return $sources;
	}
}
