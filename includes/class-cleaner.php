<?php
/**
 * Re-verifying cleanup engine.
 *
 * Enforces:
 * 1. Capability check (manage_woocommerce / manage_options).
 * 2. Backup acknowledgement checkbox.
 * 3. Exact typed confirmation keyword ("SİL" for Turkish, "DELETE" for English).
 * 4. Fresh server-side re-verification of every product status and every image reference
 *    immediately before touching any record or file.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Cleaner {

	/**
	 * Scanner instance.
	 *
	 * @var Scanner
	 */
	private $scanner;

	/**
	 * Usage detector instance.
	 *
	 * @var Usage_Detector
	 */
	private $detector;

	/**
	 * Audit logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param Scanner        $scanner  Scanner dependency.
	 * @param Usage_Detector $detector Detector dependency.
	 * @param Logger         $logger   Logger dependency.
	 */
	public function __construct( Scanner $scanner, Usage_Detector $detector, Logger $logger ) {
		$this->scanner  = $scanner;
		$this->detector = $detector;
		$this->logger   = $logger;
	}

	/**
	 * Validate typed confirmation keyword strictly (accepts locale keyword SİL or DELETE).
	 *
	 * @param string $input Raw user input.
	 * @return bool
	 */
	public static function is_confirmation_keyword_valid( $input ) {
		$clean    = trim( (string) $input );
		$tr_upper = str_replace( 'i', 'İ', $clean );
		$tr_upper = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $tr_upper, 'UTF-8' ) : strtoupper( $tr_upper );
		$en_upper = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $clean, 'UTF-8' ) : strtoupper( $clean );

		$expected = Plugin::get_confirmation_keyword();
		return ( $tr_upper === $expected ) || ( $en_upper === $expected ) || ( 'SİL' === $tr_upper ) || ( 'DELETE' === $en_upper );
	}

	/**
	 * Execute validated cleanup on a set of draft product IDs.
	 *
	 * @param int[]  $product_ids    Selected draft product IDs.
	 * @param string $mode           'trash' (safe: trash products, keep images) or 'permanent' (delete products + strictly unused images).
	 * @param bool   $backup_checked Whether backup checkbox was confirmed.
	 * @param string $keyword        Typed confirmation word.
	 * @return array|\WP_Error
	 */
	public function execute( array $product_ids, $mode, $backup_checked, $keyword ) {
		if ( ! Plugin::current_user_can_manage() ) {
			return new \WP_Error( 'forbidden', __( 'You do not have permission to perform cleanup operations.', 'wc-draft-media-cleaner' ) );
		}

		if ( ! $backup_checked ) {
			return new \WP_Error( 'backup_required', __( 'Please confirm that you have taken a site backup before continuing.', 'wc-draft-media-cleaner' ) );
		}

		if ( ! self::is_confirmation_keyword_valid( $keyword ) ) {
			return new \WP_Error(
				'invalid_keyword',
				sprintf(
					/* translators: %s: confirmation keyword */
					__( 'Confirmation failed. Type "%s" exactly to authorize this action.', 'wc-draft-media-cleaner' ),
					Plugin::get_confirmation_keyword()
				)
			);
		}

		$mode = ( 'permanent' === $mode ) ? 'permanent' : 'trash';

		// Fresh verification: keep ONLY posts that are currently WooCommerce draft products.
		$verified_products = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $product_ids ),
					static function ( $id ) {
						return 'product' === get_post_type( $id ) && 'draft' === get_post_status( $id );
					}
				)
			)
		);

		if ( empty( $verified_products ) ) {
			return new \WP_Error( 'no_valid_products', __( 'No eligible draft products were found. They may have been published or already removed.', 'wc-draft-media-cleaner' ) );
		}

		// Raise execution time limit gracefully if permitted by host.
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$family_ids    = $this->scanner->expand_product_family( $verified_products );
		$media_ids     = $this->scanner->collect_family_media_ids( $family_ids );
		$to_delete_img = array();
		$protected_img = array();

		// CRITICAL: Always compute & re-verify protection state BEFORE deleting any product.
		$this->detector->reset_cache();
		foreach ( $media_ids as $gid ) {
			$analysis = $this->detector->analyze( $gid, $family_ids, true );
			if ( $analysis['protected'] ) {
				$protected_img[] = array(
					'id'      => $gid,
					'reasons' => $analysis['reasons'],
				);
			} else {
				$to_delete_img[] = $gid;
			}
		}

		$deleted_products = array();
		$deleted_images   = array();
		$failed_items     = array();

		// Process products.
		foreach ( $verified_products as $product_id ) {
			$title   = get_the_title( $product_id );
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				$failed_items[] = sprintf( 'Product #%d', $product_id );
				continue;
			}

			$force_delete = ( 'permanent' === $mode );
			$removed      = $product->delete( $force_delete );

			if ( $removed ) {
				$deleted_products[] = array(
					'id'    => $product_id,
					'title' => $title,
				);
			} else {
				$failed_items[] = sprintf( 'Product #%d (%s)', $product_id, $title );
			}
		}

		// Only remove strictly unused images when running in permanent mode.
		if ( 'permanent' === $mode ) {
			foreach ( $to_delete_img as $gid ) {
				$filename = basename( (string) get_attached_file( $gid ) );

				// Final micro-check right before unlinking attachment.
				if ( $this->detector->is_protected( $gid, $family_ids, true ) ) {
					$protected_img[] = array(
						'id'      => $gid,
						'reasons' => array(
							array(
								'code'   => 'late_protection',
								'source' => 'Final Check',
								'detail' => __( 'Newly detected reference during deletion. Image was spared.', 'wc-draft-media-cleaner' ),
							),
						),
					);
					continue;
				}

				$deleted = wp_delete_attachment( $gid, true );
				if ( $deleted ) {
					$deleted_images[] = array(
						'id'       => $gid,
						'filename' => $filename,
					);
				} else {
					$failed_items[] = sprintf( 'Image #%d (%s)', $gid, $filename );
				}
			}
		}

		// Clear cached dry-run report.
		delete_transient( 'wcdmc_last_scan_report' );

		$result = array(
			'mode'             => $mode,
			'deleted_products' => $deleted_products,
			'deleted_images'   => $deleted_images,
			'protected_images' => $protected_img,
			'failed_items'     => $failed_items,
			'counts'           => array(
				'products'  => count( $deleted_products ),
				'images'    => count( $deleted_images ),
				'protected' => count( $protected_img ),
				'failed'    => count( $failed_items ),
			),
		);

		$this->logger->add(
			'permanent' === $mode ? 'cleanup_permanent' : 'cleanup_trash',
			array(
				'products_removed' => count( $deleted_products ),
				'images_removed'   => count( $deleted_images ),
				'images_protected' => count( $protected_img ),
				'failed_count'     => count( $failed_items ),
				'product_ids'      => wp_list_pluck( $deleted_products, 'id' ),
			)
		);

		return $result;
	}
}
