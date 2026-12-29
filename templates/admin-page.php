<?php
/**
 * Main WordPress admin page template.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 *
 * @var string $current_tab Active tab slug ('report' | 'logs' | 'settings').
 * @var array  $settings    Plugin settings.
 * @var string $keyword     Locale confirmation keyword ('SİL' or 'DELETE').
 * @var array  $report      Read-only scan report.
 * @var array  $logs        Audit log entries.
 * @var bool   $updated     Whether settings were just saved.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wcdmc_base_url = admin_url( 'tools.php?page=' . \OrhanTekten\WCDraftMediaCleaner\Admin::PAGE_SLUG );
$wcdmc_summary  = $report['summary'];
?>
<div class="wrap wcdmc-wrap">
	<div class="wcdmc-header">
		<div>
			<h1 class="wcdmc-title"><?php esc_html_e( 'WC Draft Media Cleaner', 'wc-draft-media-cleaner' ); ?></h1>
			<p class="wcdmc-subtitle">
				<?php esc_html_e( 'Read-only audit by default. Shared media is always protected and reported before any deletion.', 'wc-draft-media-cleaner' ); ?>
				<span class="wcdmc-sep">·</span>
				<span>v<?php echo esc_html( WCDMC_VERSION ); ?></span>
			</p>
		</div>
		<div class="wcdmc-header-meta">
			<a href="<?php echo esc_url( 'https://orhantekten.com/' ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Orhan Tekten', 'wc-draft-media-cleaner' ); ?>
			</a>
			<span class="wcdmc-sep">·</span>
			<a href="<?php echo esc_url( 'https://github.com/orhantekten/wc-draft-media-cleaner' ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'GitHub', 'wc-draft-media-cleaner' ); ?>
			</a>
		</div>
	</div>

	<nav class="nav-tab-wrapper wcdmc-tabs" aria-label="<?php esc_attr_e( 'Plugin sections', 'wc-draft-media-cleaner' ); ?>">
		<a href="<?php echo esc_url( add_query_arg( 'tab', 'report', $wcdmc_base_url ) ); ?>" class="nav-tab <?php echo 'report' === $current_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'Audit Report', 'wc-draft-media-cleaner' ); ?>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'tab', 'logs', $wcdmc_base_url ) ); ?>" class="nav-tab <?php echo 'logs' === $current_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'Activity Log', 'wc-draft-media-cleaner' ); ?>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $wcdmc_base_url ) ); ?>" class="nav-tab <?php echo 'settings' === $current_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'Settings', 'wc-draft-media-cleaner' ); ?>
		</a>
	</nav>

	<div id="wcdmc-notice" class="wcdmc-notice" hidden role="status" aria-live="polite"></div>

	<?php if ( 'report' === $current_tab ) : ?>
		<div class="wcdmc-notice wcdmc-notice-info">
			<p>
				<strong><?php esc_html_e( 'Dry-run report active:', 'wc-draft-media-cleaner' ); ?></strong>
				<?php esc_html_e( 'No products or images have been modified. Review protected image warnings carefully before opening the confirmation dialog.', 'wc-draft-media-cleaner' ); ?>
			</p>
		</div>

		<div class="wcdmc-stats">
			<div class="wcdmc-stat">
				<span class="wcdmc-stat-label"><?php esc_html_e( 'Draft products (total / batch)', 'wc-draft-media-cleaner' ); ?></span>
				<span class="wcdmc-stat-value tabular-nums">
					<span id="stat-total-drafts"><?php echo (int) $wcdmc_summary['total_draft_products']; ?></span>
					<span class="wcdmc-stat-sub">/ <span id="stat-scanned"><?php echo (int) $wcdmc_summary['scanned_products']; ?></span></span>
				</span>
			</div>
			<div class="wcdmc-stat">
				<span class="wcdmc-stat-label"><?php esc_html_e( 'Unused images (deletable)', 'wc-draft-media-cleaner' ); ?></span>
				<span class="wcdmc-stat-value wcdmc-text-danger tabular-nums" id="stat-deletable"><?php echo (int) $wcdmc_summary['deletable_media']; ?></span>
			</div>
			<div class="wcdmc-stat">
				<span class="wcdmc-stat-label"><?php esc_html_e( 'Protected images (kept)', 'wc-draft-media-cleaner' ); ?></span>
				<span class="wcdmc-stat-value wcdmc-text-safe tabular-nums" id="stat-protected"><?php echo (int) $wcdmc_summary['protected_media']; ?></span>
			</div>
			<div class="wcdmc-stat">
				<span class="wcdmc-stat-label"><?php esc_html_e( 'Reclaimable disk space', 'wc-draft-media-cleaner' ); ?></span>
				<span class="wcdmc-stat-value tabular-nums" id="stat-reclaimable"><?php echo esc_html( $wcdmc_summary['reclaimable_human'] ); ?></span>
			</div>
		</div>

		<div class="wcdmc-toolbar">
			<div class="wcdmc-toolbar-group">
				<label for="wcdmc-batch-size"><?php esc_html_e( 'Batch size', 'wc-draft-media-cleaner' ); ?></label>
				<select id="wcdmc-batch-size">
					<?php foreach ( array( 10, 25, 50, 100 ) as $wcdmc_size ) : ?>
						<option value="<?php echo (int) $wcdmc_size; ?>" <?php selected( (int) $settings['batch_size'], $wcdmc_size ); ?>>
							<?php echo (int) $wcdmc_size; ?>
						</option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="button" id="wcdmc-rescan">
					<?php esc_html_e( 'Rescan (Dry-run)', 'wc-draft-media-cleaner' ); ?>
				</button>
			</div>

			<div class="wcdmc-toolbar-group">
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=wcdmc_export_report&format=csv' ), 'wcdmc_ajax_nonce', 'nonce' ) ); ?>">
					<?php esc_html_e( 'Export CSV', 'wc-draft-media-cleaner' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=wcdmc_export_report&format=json' ), 'wcdmc_ajax_nonce', 'nonce' ) ); ?>">
					<?php esc_html_e( 'Export JSON', 'wc-draft-media-cleaner' ); ?>
				</a>
				<button type="button" class="button button-link-delete wcdmc-btn-danger" id="wcdmc-open-confirm" <?php disabled( empty( $report['products'] ) ); ?>>
					<?php esc_html_e( 'Review & Clean Selected', 'wc-draft-media-cleaner' ); ?>
				</button>
			</div>
		</div>

		<?php if ( empty( $report['products'] ) ) : ?>
			<div class="wcdmc-empty">
				<h2><?php esc_html_e( 'No draft products found', 'wc-draft-media-cleaner' ); ?></h2>
				<p><?php esc_html_e( 'Your WooCommerce store currently has no draft products waiting for cleanup.', 'wc-draft-media-cleaner' ); ?></p>
			</div>
		<?php else : ?>
			<section class="wcdmc-panel">
				<div class="wcdmc-panel-head">
					<h2><?php esc_html_e( 'Draft Products in Current Batch', 'wc-draft-media-cleaner' ); ?></h2>
					<span class="wcdmc-muted tabular-nums" id="wcdmc-selected-count">
						<?php echo (int) count( $report['products'] ); ?> / <?php echo (int) count( $report['products'] ); ?> <?php esc_html_e( 'selected', 'wc-draft-media-cleaner' ); ?>
					</span>
				</div>
				<table class="widefat striped wcdmc-table">
					<thead>
						<tr>
							<td class="check-column"><input type="checkbox" id="wcdmc-select-all" checked aria-label="<?php esc_attr_e( 'Select all products', 'wc-draft-media-cleaner' ); ?>"></td>
							<th><?php esc_html_e( 'Product', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'SKU', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'Type', 'wc-draft-media-cleaner' ); ?></th>
							<th class="num"><?php esc_html_e( 'Variations', 'wc-draft-media-cleaner' ); ?></th>
							<th class="num"><?php esc_html_e( 'Images', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'Modified', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'Preview', 'wc-draft-media-cleaner' ); ?></th>
						</tr>
					</thead>
					<tbody id="wcdmc-products-body">
						<?php foreach ( $report['products'] as $wcdmc_product ) : ?>
							<?php
							$wcdmc_preview_url = ! empty( $wcdmc_product['preview_url'] )
								? $wcdmc_product['preview_url']
								: add_query_arg(
									array(
										'post_type' => 'product',
										'p'         => absint( $wcdmc_product['id'] ),
										'preview'   => 'true',
									),
									home_url( '/' )
								);
							?>
							<tr>
								<th scope="row" class="check-column">
									<input type="checkbox" class="wcdmc-product-cb" value="<?php echo (int) $wcdmc_product['id']; ?>" checked>
								</th>
								<td>
									<strong><?php echo esc_html( $wcdmc_product['title'] ); ?></strong>
									<span class="wcdmc-muted tabular-nums">#<?php echo (int) $wcdmc_product['id']; ?></span>
								</td>
								<td class="wcdmc-mono"><?php echo esc_html( $wcdmc_product['sku'] ? $wcdmc_product['sku'] : '—' ); ?></td>
								<td><?php echo esc_html( ucfirst( $wcdmc_product['type'] ) ); ?></td>
								<td class="num tabular-nums"><?php echo (int) $wcdmc_product['variation_count']; ?></td>
								<td class="num tabular-nums"><?php echo (int) $wcdmc_product['media_count']; ?></td>
								<td class="wcdmc-mono tabular-nums"><?php echo esc_html( $wcdmc_product['modified'] ); ?></td>
								<td>
									<a href="<?php echo esc_url( $wcdmc_preview_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small">
										<?php esc_html_e( 'Preview Product', 'wc-draft-media-cleaner' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</section>

			<section class="wcdmc-panel">
				<div class="wcdmc-panel-head">
					<h2><?php esc_html_e( 'Media Usage Audit', 'wc-draft-media-cleaner' ); ?></h2>
					<div class="wcdmc-filter-bar" role="group" aria-label="<?php esc_attr_e( 'Filter media', 'wc-draft-media-cleaner' ); ?>">
						<button type="button" class="wcdmc-filter-btn is-active" data-filter="all"><?php esc_html_e( 'All', 'wc-draft-media-cleaner' ); ?></button>
						<button type="button" class="wcdmc-filter-btn" data-filter="deletable"><?php esc_html_e( 'Safe to delete', 'wc-draft-media-cleaner' ); ?></button>
						<button type="button" class="wcdmc-filter-btn" data-filter="protected"><?php esc_html_e( 'Protected', 'wc-draft-media-cleaner' ); ?></button>
					</div>
				</div>
				<table class="widefat striped wcdmc-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Preview', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'File', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'Status', 'wc-draft-media-cleaner' ); ?></th>
							<th class="num"><?php esc_html_e( 'Size', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'Usage & Protection Report', 'wc-draft-media-cleaner' ); ?></th>
						</tr>
					</thead>
					<tbody id="wcdmc-media-body">
						<?php foreach ( $report['media'] as $wcdmc_item ) : ?>
							<tr data-status="<?php echo esc_attr( $wcdmc_item['status'] ); ?>">
								<td>
									<?php if ( ! empty( $wcdmc_item['thumb_url'] ) ) : ?>
										<img src="<?php echo esc_url( $wcdmc_item['thumb_url'] ); ?>" alt="<?php echo esc_attr( $wcdmc_item['filename'] ); ?>" class="wcdmc-thumb" width="44" height="44" loading="lazy">
									<?php else : ?>
										<span class="wcdmc-thumb-empty">#<?php echo (int) $wcdmc_item['id']; ?></span>
									<?php endif; ?>
								</td>
								<td>
									<div class="wcdmc-mono"><?php echo esc_html( $wcdmc_item['filename'] ); ?></div>
									<div class="wcdmc-muted tabular-nums">
										#<?php echo (int) $wcdmc_item['id']; ?>
										<?php if ( ! empty( $wcdmc_item['dimensions'] ) ) : ?>
											· <?php echo esc_html( $wcdmc_item['dimensions'] ); ?>
										<?php endif; ?>
									</div>
								</td>
								<td>
									<?php if ( ! empty( $wcdmc_item['protected'] ) ) : ?>
										<span class="wcdmc-text-safe wcdmc-bold"><?php esc_html_e( 'Protected', 'wc-draft-media-cleaner' ); ?></span>
									<?php else : ?>
										<span class="wcdmc-text-danger wcdmc-bold"><?php esc_html_e( 'Safe to delete', 'wc-draft-media-cleaner' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="num wcdmc-mono tabular-nums"><?php echo esc_html( $wcdmc_item['size_human'] ); ?></td>
								<td>
									<?php if ( ! empty( $wcdmc_item['reasons'] ) ) : ?>
										<ul class="wcdmc-reason-list">
											<?php foreach ( $wcdmc_item['reasons'] as $wcdmc_reason ) : ?>
												<li>
													<strong><?php echo esc_html( $wcdmc_reason['source'] ); ?>:</strong>
													<?php echo esc_html( $wcdmc_reason['detail'] ); ?>
												</li>
											<?php endforeach; ?>
										</ul>
									<?php else : ?>
										<span class="wcdmc-muted"><?php esc_html_e( 'No external references found.', 'wc-draft-media-cleaner' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endif; ?>

	<?php elseif ( 'logs' === $current_tab ) : ?>
		<section class="wcdmc-panel">
			<div class="wcdmc-panel-head">
				<h2><?php esc_html_e( 'Activity Log', 'wc-draft-media-cleaner' ); ?></h2>
				<button type="button" class="button" id="wcdmc-clear-logs" <?php disabled( empty( $logs ) ); ?>>
					<?php esc_html_e( 'Clear Log', 'wc-draft-media-cleaner' ); ?>
				</button>
			</div>
			<?php if ( empty( $logs ) ) : ?>
				<div class="wcdmc-empty">
					<p><?php esc_html_e( 'No cleanup operations have been recorded yet.', 'wc-draft-media-cleaner' ); ?></p>
				</div>
			<?php else : ?>
				<table class="widefat striped wcdmc-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'User', 'wc-draft-media-cleaner' ); ?></th>
							<th><?php esc_html_e( 'Action', 'wc-draft-media-cleaner' ); ?></th>
							<th class="num"><?php esc_html_e( 'Products', 'wc-draft-media-cleaner' ); ?></th>
							<th class="num"><?php esc_html_e( 'Images Removed', 'wc-draft-media-cleaner' ); ?></th>
							<th class="num"><?php esc_html_e( 'Protected', 'wc-draft-media-cleaner' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $logs as $wcdmc_entry ) : ?>
							<tr>
								<td class="wcdmc-mono tabular-nums"><?php echo esc_html( $wcdmc_entry['timestamp'] ); ?></td>
								<td><?php echo esc_html( $wcdmc_entry['user'] ); ?></td>
								<td><?php echo esc_html( $wcdmc_entry['action'] ); ?></td>
								<td class="num tabular-nums"><?php echo (int) ( $wcdmc_entry['context']['products_removed'] ?? 0 ); ?></td>
								<td class="num tabular-nums"><?php echo (int) ( $wcdmc_entry['context']['images_removed'] ?? 0 ); ?></td>
								<td class="num tabular-nums"><?php echo (int) ( $wcdmc_entry['context']['images_protected'] ?? 0 ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>

	<?php elseif ( 'settings' === $current_tab ) : ?>
		<?php if ( $updated ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'wc-draft-media-cleaner' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wcdmc-panel wcdmc-settings">
			<input type="hidden" name="action" value="wcdmc_save_settings">
			<?php wp_nonce_field( 'wcdmc_save_settings_nonce' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="settings-language"><?php esc_html_e( 'Plugin Language', 'wc-draft-media-cleaner' ); ?></label></th>
					<td>
						<select name="plugin_language" id="settings-language">
							<option value="auto" <?php selected( $settings['plugin_language'], 'auto' ); ?>><?php esc_html_e( 'Automatic (Use WordPress site language)', 'wc-draft-media-cleaner' ); ?></option>
							<option value="tr_TR" <?php selected( $settings['plugin_language'], 'tr_TR' ); ?>>Türkçe (tr_TR)</option>
							<option value="en_US" <?php selected( $settings['plugin_language'], 'en_US' ); ?>>English (en_US)</option>
						</select>
						<p class="description"><?php esc_html_e( 'Changes only this plugin interface and confirmation keyword (SİL / DELETE).', 'wc-draft-media-cleaner' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="settings-batch-size"><?php esc_html_e( 'Default batch size', 'wc-draft-media-cleaner' ); ?></label></th>
					<td>
						<input name="batch_size" id="settings-batch-size" type="number" min="1" max="100" value="<?php echo (int) $settings['batch_size']; ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Recommended: 10–25 products per batch to avoid PHP timeouts.', 'wc-draft-media-cleaner' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="settings-mode"><?php esc_html_e( 'Default cleanup mode', 'wc-draft-media-cleaner' ); ?></label></th>
					<td>
						<select name="default_delete_mode" id="settings-mode">
							<option value="trash" <?php selected( $settings['default_delete_mode'], 'trash' ); ?>><?php esc_html_e( 'Safe mode: Move products to Trash (keep images)', 'wc-draft-media-cleaner' ); ?></option>
							<option value="permanent" <?php selected( $settings['default_delete_mode'], 'permanent' ); ?>><?php esc_html_e( 'Permanent delete: Products + strictly unused images', 'wc-draft-media-cleaner' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Deep scanning', 'wc-draft-media-cleaner' ); ?></th>
					<td>
						<label><input type="checkbox" name="scan_page_builders" value="1" <?php checked( (int) $settings['scan_page_builders'], 1 ); ?>> <?php esc_html_e( 'Scan postmeta (Elementor, WPBakery, Divi, ACF)', 'wc-draft-media-cleaner' ); ?></label><br>
						<label><input type="checkbox" name="scan_options_table" value="1" <?php checked( (int) $settings['scan_options_table'], 1 ); ?>> <?php esc_html_e( 'Scan wp_options (widgets, sliders, theme settings)', 'wc-draft-media-cleaner' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="settings-logs"><?php esc_html_e( 'Audit log retention', 'wc-draft-media-cleaner' ); ?></label></th>
					<td>
						<input name="keep_log_entries" id="settings-logs" type="number" min="20" max="500" value="<?php echo (int) $settings['keep_log_entries']; ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Maximum number of recent actions kept in the log.', 'wc-draft-media-cleaner' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save Settings', 'wc-draft-media-cleaner' ) ); ?>
		</form>

		<section class="wcdmc-panel wcdmc-about">
			<div class="wcdmc-panel-head">
				<h2><?php esc_html_e( 'About & Developer', 'wc-draft-media-cleaner' ); ?></h2>
			</div>
			<div class="wcdmc-about-grid">
				<div>
					<span class="wcdmc-about-label"><?php esc_html_e( 'Developer', 'wc-draft-media-cleaner' ); ?></span>
					<a href="<?php echo esc_url( 'https://orhantekten.com/' ); ?>" target="_blank" rel="noopener noreferrer">Orhan Tekten</a>
				</div>
				<div>
					<span class="wcdmc-about-label"><?php esc_html_e( 'Website', 'wc-draft-media-cleaner' ); ?></span>
					<a href="<?php echo esc_url( 'https://orhantekten.com/' ); ?>" target="_blank" rel="noopener noreferrer">orhantekten.com</a>
				</div>
				<div>
					<span class="wcdmc-about-label"><?php esc_html_e( 'GitHub Repository', 'wc-draft-media-cleaner' ); ?></span>
					<a href="<?php echo esc_url( 'https://github.com/orhantekten/wc-draft-media-cleaner' ); ?>" target="_blank" rel="noopener noreferrer">github.com/orhantekten/wc-draft-media-cleaner</a>
				</div>
				<div>
					<span class="wcdmc-about-label"><?php esc_html_e( 'License', 'wc-draft-media-cleaner' ); ?></span>
					<span>GPL-2.0-or-later · © 2026 Orhan Tekten</span>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<footer class="wcdmc-footer">
		<span><?php esc_html_e( 'WC Draft Media Cleaner', 'wc-draft-media-cleaner' ); ?> v<?php echo esc_html( WCDMC_VERSION ); ?></span>
		<span>·</span>
		<span>© 2026 <a href="<?php echo esc_url( 'https://orhantekten.com/' ); ?>" target="_blank" rel="noopener noreferrer">Orhan Tekten</a></span>
		<span>·</span>
		<a href="<?php echo esc_url( 'https://github.com/orhantekten/wc-draft-media-cleaner' ); ?>" target="_blank" rel="noopener noreferrer">GitHub</a>
		<span>·</span>
		<span><?php esc_html_e( 'Confirmation keyword:', 'wc-draft-media-cleaner' ); ?> <code><?php echo esc_html( $keyword ); ?></code></span>
	</footer>
</div>
