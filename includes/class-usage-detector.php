<?php
/**
 * Fail-safe deep media usage detector.
 *
 * Checks every reasonable WordPress, WooCommerce, and page builder reference.
 * Golden rule: if there is ANY doubt or missing metadata, return protected = true.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Usage_Detector {

	/**
	 * Per-request memoization cache keyed by attachment ID + exclude hash.
	 *
	 * @var array
	 */
	private $cache = array();

	/**
	 * Clear memoization cache (useful before re-verification at deletion time).
	 */
	public function reset_cache() {
		$this->cache = array();
	}

	/**
	 * Determine whether an attachment is used anywhere outside the excluded product family IDs.
	 *
	 * Returns structured report array:
	 * array(
	 *   'protected' => bool,
	 *   'reasons'   => array( array( 'code' => string, 'source' => string, 'detail' => string ), ... ),
	 * )
	 *
	 * @param int   $attachment_id Attachment post ID.
	 * @param int[] $exclude_ids   Product and variation IDs currently targeted for removal.
	 * @param bool  $force_fresh   Bypass per-request cache (always true right before deletion).
	 * @return array
	 */
	public function analyze( $attachment_id, array $exclude_ids = array(), $force_fresh = false ) {
		$attachment_id = absint( $attachment_id );
		$exclude_ids   = array_values( array_unique( array_filter( array_map( 'absint', $exclude_ids ) ) ) );
		sort( $exclude_ids );

		$cache_key = $attachment_id . ':' . md5( implode( ',', $exclude_ids ) );
		if ( ! $force_fresh && isset( $this->cache[ $cache_key ] ) ) {
			return $this->cache[ $cache_key ];
		}

		$reasons = array();

		// Guard 1: Verify valid image attachment.
		if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
			$reasons[] = array(
				'code'   => 'not_image',
				'source' => 'Media Library',
				'detail' => __( 'Attachment is missing or not a valid image file. Protected automatically.', 'wc-draft-media-cleaner' ),
			);
			return $this->store_result( $cache_key, $reasons );
		}

		// Guard 2: Missing attached file path — protect on doubt.
		$attached_file = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
		if ( '' === $attached_file ) {
			$reasons[] = array(
				'code'   => 'missing_meta',
				'source' => 'Post Meta',
				'detail' => __( 'Missing _wp_attached_file metadata. Protected as a precaution.', 'wc-draft-media-cleaner' ),
			);
			return $this->store_result( $cache_key, $reasons );
		}

		// Guard 3: Core site options & WooCommerce placeholder / theme logo.
		$this->check_core_options( $attachment_id, $reasons );

		// Guard 4: Duplicate media records pointing to the exact same file path on disk.
		$this->check_duplicate_file_records( $attachment_id, $attached_file, $reasons );

		// Guard 5: Structured ID references (_thumbnail_id, _product_image_gallery, category thumbnails).
		$this->check_id_references( $attachment_id, $exclude_ids, $reasons );

		// Guard 6: WooCommerce downloadable files protection.
		$this->check_downloadable_files( $attached_file, $reasons );

		// Guard 7: Filename, thumbnail variant, Gutenberg block, Elementor & shortcode references.
		$settings = Plugin::get_settings();
		if ( ! empty( $settings['scan_page_builders'] ) || ! empty( $settings['scan_options_table'] ) ) {
			$this->check_content_and_meta_references( $attachment_id, $attached_file, $exclude_ids, $settings, $reasons );
		}

		// Guard 8: Allow developers / third-party themes to protect custom attachments via filter.
		$custom_protected = apply_filters( 'wcdmc_is_attachment_protected', false, $attachment_id, $exclude_ids, $reasons );
		if ( $custom_protected && empty( $reasons ) ) {
			$reasons[] = array(
				'code'   => 'custom_filter',
				'source' => 'Filter Hook',
				'detail' => __( 'Protected by a custom wcdmc_is_attachment_protected filter.', 'wc-draft-media-cleaner' ),
			);
		}

		return $this->store_result( $cache_key, $reasons );
	}

	/**
	 * Quick boolean wrapper.
	 *
	 * @param int   $attachment_id Attachment ID.
	 * @param int[] $exclude_ids   Excluded product/variation IDs.
	 * @param bool  $force_fresh   Bypass cache.
	 * @return bool True when image MUST be protected.
	 */
	public function is_protected( $attachment_id, array $exclude_ids = array(), $force_fresh = false ) {
		$result = $this->analyze( $attachment_id, $exclude_ids, $force_fresh );
		return ! empty( $result['protected'] );
	}

	/**
	 * Store and return standardized result structure.
	 *
	 * @param string $cache_key Memoization key.
	 * @param array  $reasons   Detected protection reasons.
	 * @return array
	 */
	private function store_result( $cache_key, array $reasons ) {
		$result                    = array(
			'protected' => ! empty( $reasons ),
			'reasons'   => $reasons,
		);
		$this->cache[ $cache_key ] = $result;
		return $result;
	}

	/**
	 * Check site icon, WooCommerce placeholder, and theme logo.
	 *
	 * @param int   $attachment_id Attachment ID.
	 * @param array $reasons       Reasons accumulator.
	 */
	private function check_core_options( $attachment_id, array &$reasons ) {
		$option_labels = array(
			'site_icon'                     => __( 'Used as the WordPress Site Icon (favicon).', 'wc-draft-media-cleaner' ),
			'woocommerce_placeholder_image' => __( 'Used as the WooCommerce default placeholder image.', 'wc-draft-media-cleaner' ),
		);

		foreach ( $option_labels as $option_name => $label ) {
			if ( (int) get_option( $option_name ) === $attachment_id ) {
				$reasons[] = array(
					'code'   => 'site_option',
					'source' => $option_name,
					'detail' => $label,
				);
			}
		}

		if ( (int) get_theme_mod( 'custom_logo' ) === $attachment_id ) {
			$reasons[] = array(
				'code'   => 'custom_logo',
				'source' => 'Theme Customizer',
				'detail' => __( 'Used as the active theme custom logo.', 'wc-draft-media-cleaner' ),
			);
		}
	}

	/**
	 * Check if another attachment record shares the exact same file path on disk.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $attached_file Relative path inside uploads.
	 * @param array  $reasons       Reasons accumulator.
	 */
	private function check_duplicate_file_records( $attachment_id, $attached_file, array &$reasons ) {
		global $wpdb;

		$duplicate_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s AND post_id <> %d LIMIT 1",
				$attached_file,
				$attachment_id
			)
		);

		if ( $duplicate_id ) {
			$reasons[] = array(
				'code'   => 'duplicate_record',
				'source' => sprintf( 'Attachment #%d', absint( $duplicate_id ) ),
				'detail' => sprintf(
					/* translators: %d: duplicate attachment ID */
					__( 'Another Media Library entry (#%d) points to the same physical file on disk.', 'wc-draft-media-cleaner' ),
					absint( $duplicate_id )
				),
			);
		}
	}

	/**
	 * Check featured image (_thumbnail_id), product gallery (_product_image_gallery), and taxonomy thumbnails.
	 *
	 * Uses strictly parameterized NOT IN placeholders (safe even if $exclude_ids is empty).
	 *
	 * @param int   $attachment_id Attachment ID.
	 * @param int[] $exclude_ids   Excluded product/variation IDs.
	 * @param array $reasons       Reasons accumulator.
	 */
	private function check_id_references( $attachment_id, array $exclude_ids, array &$reasons ) {
		global $wpdb;

		list( $exclude_clause, $exclude_params ) = $this->build_not_in_clause( 'p.ID', $exclude_ids );

		// Featured image on another post, product, variation, or unselected draft.
		$sql    = "SELECT p.ID, p.post_title, p.post_type, p.post_status
			FROM {$wpdb->postmeta} m
			INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE {$exclude_clause}
			AND p.post_type <> 'revision'
			AND m.meta_key = '_thumbnail_id'
			AND m.meta_value = %s
			LIMIT 5";
		$params = array_merge( $exclude_params, array( (string) $attachment_id ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$thumb_rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		foreach ( (array) $thumb_rows as $row ) {
			$reasons[] = array(
				'code'   => 'featured_image',
				'source' => sprintf( '%s #%d', ucfirst( $row->post_type ), absint( $row->ID ) ),
				'detail' => sprintf(
					/* translators: 1: post type, 2: post status, 3: post title, 4: post ID */
					__( 'Used as featured image in %1$s (%2$s): "%3$s" (#%4$d).', 'wc-draft-media-cleaner' ),
					$row->post_type,
					$row->post_status,
					$row->post_title ? $row->post_title : __( '(No title)', 'wc-draft-media-cleaner' ),
					absint( $row->ID )
				),
			);
		}

		// Product gallery (handles whitespace around commas cleanly).
		$gallery_sql    = "SELECT p.ID, p.post_title, p.post_type, p.post_status
			FROM {$wpdb->postmeta} m
			INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE {$exclude_clause}
			AND p.post_type <> 'revision'
			AND m.meta_key = '_product_image_gallery'
			AND FIND_IN_SET(%d, REPLACE(m.meta_value, ' ', '')) > 0
			LIMIT 5";
		$gallery_params = array_merge( $exclude_params, array( $attachment_id ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$gallery_rows = $wpdb->get_results( $wpdb->prepare( $gallery_sql, $gallery_params ) );

		foreach ( (array) $gallery_rows as $row ) {
			$reasons[] = array(
				'code'   => 'product_gallery',
				'source' => sprintf( '%s #%d', ucfirst( $row->post_type ), absint( $row->ID ) ),
				'detail' => sprintf(
					/* translators: 1: post status, 2: post title, 3: post ID */
					__( 'Used in product gallery of (%1$s): "%2$s" (#%3$d).', 'wc-draft-media-cleaner' ),
					$row->post_status,
					$row->post_title ? $row->post_title : __( '(No title)', 'wc-draft-media-cleaner' ),
					absint( $row->ID )
				),
			);
		}

		// Taxonomy / Category thumbnail.
		$term_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT term_id FROM {$wpdb->termmeta} WHERE meta_key = 'thumbnail_id' AND meta_value = %s LIMIT 1",
				(string) $attachment_id
			)
		);
		if ( $term_id ) {
			$term      = get_term( absint( $term_id ) );
			$term_name = ( $term && ! is_wp_error( $term ) ) ? $term->name : ( '#' . absint( $term_id ) );
			$reasons[] = array(
				'code'   => 'category_thumbnail',
				'source' => sprintf( 'Term #%d', absint( $term_id ) ),
				'detail' => sprintf(
					/* translators: %s: taxonomy term name */
					__( 'Used as thumbnail image for taxonomy term "%s".', 'wc-draft-media-cleaner' ),
					$term_name
				),
			);
		}
	}

	/**
	 * Protect files referenced inside WooCommerce downloadable product metadata.
	 *
	 * @param string $attached_file Attached relative path.
	 * @param array  $reasons       Reasons accumulator.
	 */
	private function check_downloadable_files( $attached_file, array &$reasons ) {
		global $wpdb;

		$basename = basename( $attached_file );
		$like     = '%' . $wpdb->esc_like( $basename ) . '%';

		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_downloadable_files' AND meta_value LIKE %s LIMIT 1",
				$like
			)
		);
		if ( $found ) {
			$reasons[] = array(
				'code'   => 'downloadable_file',
				'source' => sprintf( 'Product #%d', absint( $found ) ),
				'detail' => sprintf(
					/* translators: %d: product ID */
					__( 'Referenced inside downloadable files of product #%d.', 'wc-draft-media-cleaner' ),
					absint( $found )
				),
			);
		}
	}

	/**
	 * Deep scan across post content, postmeta (Elementor, WPBakery, ACF, Divi), termmeta, descriptions, and options.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $attached_file Relative path inside uploads.
	 * @param int[]  $exclude_ids   Excluded product/variation IDs.
	 * @param array  $settings      Plugin settings.
	 * @param array  $reasons       Reasons accumulator.
	 */
	private function check_content_and_meta_references( $attachment_id, $attached_file, array $exclude_ids, array $settings, array &$reasons ) {
		global $wpdb;

		$base_name = preg_replace( '/-scaled$/', '', pathinfo( $attached_file, PATHINFO_FILENAME ) );
		$needles   = array_values(
			array_unique(
				array_filter(
					array(
						$base_name . '.',
						$base_name . '-',
						'wp-image-' . $attachment_id . '"',
						'wp-image-' . $attachment_id . ' ',
						'image_id="' . $attachment_id . '|',
						'image_id="' . $attachment_id . '"',
						'"id":' . $attachment_id . ',',
						'"id":' . $attachment_id . '}',
						'images="' . $attachment_id . '"',
						'image="' . $attachment_id . '"',
					)
				)
			)
		);

		list( $exclude_clause, $exclude_params ) = $this->build_not_in_clause( 'ID', $exclude_ids );
		list( $meta_excl_clause, $meta_params )  = $this->build_not_in_clause( 'p.ID', $exclude_ids );

		$transient_like      = $wpdb->esc_like( '_transient' ) . '%';
		$site_transient_like = $wpdb->esc_like( '_site_transient' ) . '%';

		foreach ( $needles as $needle ) {
			$like = '%' . $wpdb->esc_like( $needle ) . '%';

			// 1. Post content & excerpt (Gutenberg, Classic Editor, shortcodes).
			$content_sql    = "SELECT ID, post_title, post_type FROM {$wpdb->posts}
				WHERE {$exclude_clause}
				AND post_type NOT IN ('revision', 'attachment')
				AND (post_content LIKE %s OR post_excerpt LIKE %s)
				LIMIT 1";
			$content_params = array_merge( $exclude_params, array( $like, $like ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$post_match = $wpdb->get_row( $wpdb->prepare( $content_sql, $content_params ) );
			if ( $post_match ) {
				$reasons[] = array(
					'code'   => 'post_content',
					'source' => sprintf( '%s #%d', ucfirst( $post_match->post_type ), absint( $post_match->ID ) ),
					'detail' => sprintf(
						/* translators: 1: post title, 2: post ID, 3: matched token */
						__( 'Found inside content/excerpt of "%1$s" (#%2$d) matching "%3$s".', 'wc-draft-media-cleaner' ),
						$post_match->post_title ? $post_match->post_title : __( '(No title)', 'wc-draft-media-cleaner' ),
						absint( $post_match->ID ),
						$needle
					),
				);
				return;
			}

			// 2. Post meta (Elementor JSON, ACF, Divi, WPBakery, custom fields).
			if ( ! empty( $settings['scan_page_builders'] ) ) {
				$meta_sql    = "SELECT m.post_id, m.meta_key, p.post_title, p.post_type
					FROM {$wpdb->postmeta} m
					INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
					WHERE {$meta_excl_clause}
					AND p.post_type NOT IN ('revision', 'attachment')
					AND m.meta_key NOT IN ('_edit_lock', '_edit_last')
					AND m.meta_value LIKE %s
					LIMIT 1";
				$meta_search = array_merge( $meta_params, array( $like ) );
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$meta_match = $wpdb->get_row( $wpdb->prepare( $meta_sql, $meta_search ) );
				if ( $meta_match ) {
					$reasons[] = array(
						'code'   => 'page_builder_meta',
						'source' => sprintf( '%s #%d (%s)', ucfirst( $meta_match->post_type ), absint( $meta_match->post_id ), $meta_match->meta_key ),
						'detail' => sprintf(
							/* translators: 1: meta key, 2: post title, 3: post ID */
							__( 'Found in metadata (%1$s) on "%2$s" (#%3$d).', 'wc-draft-media-cleaner' ),
							$meta_match->meta_key,
							$meta_match->post_title ? $meta_match->post_title : __( '(No title)', 'wc-draft-media-cleaner' ),
							absint( $meta_match->post_id )
						),
					);
					return;
				}
			}

			// 3. Term meta and taxonomy descriptions.
			$term_match = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT term_id FROM {$wpdb->termmeta} WHERE meta_value LIKE %s LIMIT 1",
					$like
				)
			);
			if ( $term_match ) {
				$reasons[] = array(
					'code'   => 'term_meta',
					'source' => sprintf( 'Term #%d', absint( $term_match ) ),
					'detail' => sprintf(
						/* translators: %d: term ID */
						__( 'Referenced inside taxonomy metadata for term #%d.', 'wc-draft-media-cleaner' ),
						absint( $term_match )
					),
				);
				return;
			}

			$desc_match = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT term_id FROM {$wpdb->term_taxonomy} WHERE description LIKE %s LIMIT 1",
					$like
				)
			);
			if ( $desc_match ) {
				$reasons[] = array(
					'code'   => 'term_description',
					'source' => sprintf( 'Term #%d', absint( $desc_match ) ),
					'detail' => sprintf(
						/* translators: %d: term ID */
						__( 'Referenced inside taxonomy description for term #%d.', 'wc-draft-media-cleaner' ),
						absint( $desc_match )
					),
				);
				return;
			}

			// 4. Options table (widgets, sliders, theme settings; excludes transients and plugin cache).
			if ( ! empty( $settings['scan_options_table'] ) ) {
				$opt_match = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT option_name FROM {$wpdb->options}
						WHERE option_name NOT LIKE %s
						AND option_name NOT LIKE %s
						AND option_name NOT IN ('wcdmc_audit_log', 'wcdmc_settings')
						AND option_value LIKE %s
						LIMIT 1",
						$transient_like,
						$site_transient_like,
						$like
					)
				);
				if ( $opt_match ) {
					$reasons[] = array(
						'code'   => 'option_value',
						'source' => (string) $opt_match,
						'detail' => sprintf(
							/* translators: %s: option name */
							__( 'Referenced inside WordPress option "%s" (widget, slider, or theme setting).', 'wc-draft-media-cleaner' ),
							(string) $opt_match
						),
					);
					return;
				}
			}
		}
	}

	/**
	 * Build a safe parameterized SQL NOT IN clause that handles empty arrays without SQL errors.
	 *
	 * @param string $column SQL column name.
	 * @param int[]  $ids    IDs to exclude.
	 * @return array{0: string, 1: int[]}
	 */
	private function build_not_in_clause( $column, array $ids ) {
		if ( empty( $ids ) ) {
			return array( '1=1', array() );
		}
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		return array( "{$column} NOT IN ({$placeholders})", $ids );
	}
}
