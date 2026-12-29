<?php
/**
 * Plugin Name:       WC Draft Media Cleaner
 * Plugin URI:        https://github.com/orhantekten/wc-draft-media-cleaner
 * Description:       Safely audits and removes WooCommerce draft products along with strictly unused images. Protects shared media with detailed usage reports, dry-run mode, and typed SİL/DELETE confirmation.
 * Version:           2.0.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   9.6
 * Author:            Orhan Tekten
 * Author URI:        https://orhantekten.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wc-draft-media-cleaner
 * Domain Path:       /languages
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 */

/**
 * Copyright (c) 2026 Orhan Tekten
 * Original project: WC Draft Media Cleaner
 * Official repository:
 * https://github.com/orhantekten/wc-draft-media-cleaner
 * Developer website: https://orhantekten.com/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'WCDMC_VERSION', '2.0.2' );
define( 'WCDMC_FILE', __FILE__ );
define( 'WCDMC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCDMC_URL', plugin_dir_url( __FILE__ ) );
define( 'WCDMC_BASENAME', plugin_basename( __FILE__ ) );
define( 'WCDMC_TEXT_DOMAIN', 'wc-draft-media-cleaner' );

// Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

// Require internal autoloader (no Composer build required for direct ZIP installs).
require_once WCDMC_PATH . 'includes/class-autoloader.php';
\OrhanTekten\WCDraftMediaCleaner\Autoloader::register( WCDMC_PATH . 'includes/' );

/**
 * Bootstrap plugin after all plugins have loaded.
 *
 * @return \OrhanTekten\WCDraftMediaCleaner\Plugin
 */
function wcdmc_bootstrap() {
	return \OrhanTekten\WCDraftMediaCleaner\Plugin::instance();
}
add_action( 'plugins_loaded', 'wcdmc_bootstrap' );

/**
 * Activation hook: initialize safe default settings.
 *
 * No destructive operations are ever executed on activation.
 */
register_activation_hook(
	__FILE__,
	static function () {
		if ( false === get_option( 'wcdmc_settings' ) ) {
			add_option(
				'wcdmc_settings',
				array(
					'batch_size'          => 10,
					'default_delete_mode' => 'trash', // Safe default: trash products & keep media unless user explicitly switches.
					'plugin_language'     => 'auto',  // 'auto' | 'tr_TR' | 'en_US'.
					'scan_page_builders'  => 1,
					'scan_options_table'  => 1,
					'keep_log_entries'    => 100,
				),
				'',
				'no'
			);
		}
	}
);

/**
 * Deactivation hook: remove ephemeral scan cache transients only.
 */
register_deactivation_hook(
	__FILE__,
	static function () {
		delete_transient( 'wcdmc_last_scan_report' );
	}
);
