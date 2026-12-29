<?php
/**
 * Read-only draft product & media scanner.
 *
 * Produces a detailed dry-run audit report WITHOUT modifying any database records
 * or files on disk.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scanner {

	/**
	 * Usage detector instance.
	 *
	 * @var Usage_Detector
	 */
	private $detector;

	/**
	 * Constructor.
	 *
	 * @param Usage_Detector $detector Usage detector dependency.
	 */
	public function __construct( Usage_Detector $detector ) {
		$this->detector = $detector;
	}

	/**
	 * Get all draft WooCommerce product IDs along with total count.
	 *
	 * @param int $limit  Maximum products to inspect (0 for all).
	 * @param int $offset Query offset.
	 * @return array{ids: int[], total: int}
	 */
	public function get_draft_product_ids( $limit = 0, $offset = 0 ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'draft',
			'posts_per_page' => $limit > 0 ? $limit : -1,
			'offset'         => max( 0, absint( $offset ) ),
			'fields'         => 'ids',
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'no_found_rows'          => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$query = new \WP_Query( $args );

		return array(
			'ids'   => array_map( 'absint', $query->posts ),
			'total' => (int) $query->found_posts,
		);
	}

	/**
	 * Collect a product family: parent draft products plus all their variations.
	 *
	 * @param int[] $product_ids Parent product IDs.
	 * @return int[]
	 */
	public function expand_product_family( array $product_ids ) {
		$product_ids = array_values( array_unique( array_filter( array_map( 'absint', $product_ids ) ) ) );
		$family      = $product_ids;

		foreach ( $product_ids as $product_id ) {
			$variations = get_posts(
				array(
					'post_type'      => 'product_variation',
					'post_parent'    => $product_id,
					'post_status'    => 'any',
					'posts_per_page'         => -1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			if ( ! empty( $variations ) ) {
				$family = array_merge( $family, array_map( 'absint', $variations ) );
			}
		}

		return array_values( array_unique( $family ) );
	}

	/**
	 * Collect every image attachment linked to the supplied product family.
	 *
	 * Covers featured image, product gallery, variation image, and direct post_parent uploads.
	 *
	 * @param int[] $family_ids Product + variation IDs.
	 * @return int[]
	 */
	public function collect_family_media_ids( array $family_ids ) {
		$media_ids = array();

		foreach ( $family_ids as $id ) {
			$thumb_id = get_post_thumbnail_id( $id );
			if ( $thumb_id ) {
				$media_ids[] = absint( $thumb_id );
			}

			$gallery_raw = (string) get_post_meta( $id, '_product_image_gallery', true );
			if ( '' !== trim( $gallery_raw ) ) {
				foreach ( explode( ',', $gallery_raw ) as $gid ) {
					$gid = absint( trim( $gid ) );
					if ( $gid ) {
						$media_ids[] = $gid;
					}
				}
			}

			$children = get_posts(
				array(
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'post_parent'    => $id,
					'post_status'    => 'any',
					'posts_per_page'         => -1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			if ( ! empty( $children ) ) {
				$media_ids = array_merge( $media_ids, array_map( 'absint', $children ) );
			}
		}

		$media_ids = array_values( array_unique( array_filter( $media_ids ) ) );
		return array_values( array_filter( $media_ids, 'wp_attachment_is_image' ) );
	}

	/**
	 * Generate a complete read-only dry-run audit report for a batch (or all) draft products.
	 *
	 * @param int[]|null $selected_ids Optional specific draft product IDs. Null scans batch_size.
	 * @param int        $batch_size   Batch size when $selected_ids is null (0 = all).
	 * @param int        $offset       Query offset.
	 * @return array
	 */
	public function scan( $selected_ids = null, $batch_size = 10, $offset = 0 ) {
		$this->detector->reset_cache();

		$all_drafts = $this->get_draft_product_ids( 0, 0 );

		if ( null === $selected_ids ) {
			$target = $this->get_draft_product_ids( $batch_size, $offset );
			$ids    = $target['ids'];
		} else {
			$ids = array_values(
				array_filter(
					array_map( 'absint', (array) $selected_ids ),
					static function ( $id ) {
						return 'product' === get_post_type( $id ) && 'draft' === get_post_status( $id );
					}
				)
			);
		}

		$family_ids = $this->expand_product_family( $ids );
		$media_ids  = $this->collect_family_media_ids( $family_ids );

		$products_report = array();
		$media_to_owner  = array();
		$variation_total = 0;

		foreach ( $ids as $product_id ) {
			$product     = wc_get_product( $product_id );
			$variations  = get_posts(
				array(
					'post_type'      => 'product_variation',
					'post_parent'    => $product_id,
					'post_status'    => 'any',
					'posts_per_page'         => -1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			$p_family    = array_merge( array( $product_id ), array_map( 'absint', $variations ) );
			$p_media_ids = $this->collect_family_media_ids( $p_family );
			$variation_total += count( $variations );

			foreach ( $p_media_ids as $mid ) {
				if ( ! isset( $media_to_owner[ $mid ] ) ) {
					$media_to_owner[ $mid ] = array();
				}
				$media_to_owner[ $mid ][] = array(
					'id'    => $product_id,
					'title' => get_the_title( $product_id ),
				);
			}

			$preview_url = get_preview_post_link( $product_id );
			if ( ! $preview_url ) {
				$preview_url = add_query_arg(
					array(
						'post_type' => 'product',
						'p'         => absint( $product_id ),
						'preview'   => 'true',
					),
					home_url( '/' )
				);
			}

			$products_report[] = array(
				'id'              => $product_id,
				'title'           => get_the_title( $product_id ) ? get_the_title( $product_id ) : __( '(Untitled draft)', 'wc-draft-media-cleaner' ),
				'sku'             => $product ? (string) $product->get_sku() : '',
				'type'            => $product ? (string) $product->get_type() : 'simple',
				'variation_count' => count( $variations ),
				'media_count'     => count( $p_media_ids ),
				'media_ids'       => $p_media_ids,
				'modified'        => get_post_modified_time( 'Y-m-d H:i', false, $product_id ),
				'edit_url'        => esc_url_raw( (string) get_edit_post_link( $product_id, 'raw' ) ),
				'preview_url'     => esc_url_raw( (string) $preview_url ),
			);
		}

		$media_report         = array();
		$deletable_bytes      = 0;
		$protected_count      = 0;
		$deletable_count      = 0;
		$protected_image_size = 0;

		foreach ( $media_ids as $gid ) {
			$analysis   = $this->detector->analyze( $gid, $family_ids );
			$file_path  = (string) get_attached_file( $gid );
			$file_bytes = $this->get_total_attachment_disk_size( $gid, $file_path );
			$meta       = wp_get_attachment_metadata( $gid );
			$thumb_url  = wp_get_attachment_image_url( $gid, 'thumbnail' );
			$dimensions = ( is_array( $meta ) && isset( $meta['width'], $meta['height'] ) )
				? sprintf( '%dx%d', absint( $meta['width'] ), absint( $meta['height'] ) )
				: '';

			if ( $analysis['protected'] ) {
				++$protected_count;
				$protected_image_size += $file_bytes;
			} else {
				++$deletable_count;
				$deletable_bytes += $file_bytes;
			}

			$media_report[] = array(
				'id'         => $gid,
				'filename'   => $file_path ? basename( $file_path ) : ( '#' . $gid ),
				'mime_type'  => (string) get_post_mime_type( $gid ),
				'dimensions' => $dimensions,
				'size_bytes' => $file_bytes,
				'size_human' => size_format( $file_bytes, 2 ),
				'thumb_url'  => $thumb_url ? esc_url_raw( $thumb_url ) : '',
				'protected'  => $analysis['protected'],
				'status'     => $analysis['protected'] ? 'protected' : 'deletable',
				'reasons'    => $analysis['reasons'],
				'owners'     => isset( $media_to_owner[ $gid ] ) ? $media_to_owner[ $gid ] : array(),
			);
		}

		$report = array(
			'generated_at' => current_time( 'mysql' ),
			'dry_run'      => true,
			'summary'      => array(
				'total_draft_products' => $all_drafts['total'],
				'scanned_products'     => count( $products_report ),
				'total_variations'     => $variation_total,
				'total_media'          => count( $media_report ),
				'deletable_media'      => $deletable_count,
				'protected_media'      => $protected_count,
				'reclaimable_bytes'    => $deletable_bytes,
				'reclaimable_human'    => size_format( $deletable_bytes, 2 ),
				'protected_bytes'      => $protected_image_size,
				'protected_human'      => size_format( $protected_image_size, 2 ),
			),
			'products'     => $products_report,
			'media'        => $media_report,
		);

		set_transient( 'wcdmc_last_scan_report', $report, HOUR_IN_SECONDS );

		return $report;
	}

	/**
	 * Estimate total disk usage of an attachment including generated intermediate thumbnail sizes.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $main_path     Full file path on disk.
	 * @return int Bytes.
	 */
	private function get_total_attachment_disk_size( $attachment_id, $main_path ) {
		$total   = 0;
		$uploads = wp_upload_dir();
		$basedir = ! empty( $uploads['basedir'] ) ? realpath( $uploads['basedir'] ) : false;

		if ( ! $basedir || ! $main_path ) {
			return 0;
		}

		$prefix = trailingslashit( $basedir );

		$real_main = realpath( $main_path );
		if ( $real_main && 0 === strpos( $real_main, $prefix ) && is_file( $real_main ) && is_readable( $real_main ) ) {
			$size = filesize( $real_main );
			if ( false !== $size ) {
				$total += (int) $size;
			}
		}

		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( is_array( $meta ) && ! empty( $meta['sizes'] ) && $real_main && 0 === strpos( $real_main, $prefix ) ) {
			$dir = trailingslashit( dirname( $real_main ) );
			foreach ( $meta['sizes'] as $size_data ) {
				if ( empty( $size_data['file'] ) || ! is_string( $size_data['file'] ) ) {
					continue;
				}
				$thumb_path = realpath( $dir . wp_basename( $size_data['file'] ) );
				if ( $thumb_path && 0 === strpos( $thumb_path, $prefix ) && is_file( $thumb_path ) && is_readable( $thumb_path ) ) {
					$size = filesize( $thumb_path );
					if ( false !== $size ) {
						$total += (int) $size;
					}
				}
			}
		}

		return $total;
	}
}
