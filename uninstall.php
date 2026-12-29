<?php
/**
 * Uninstall handler for WC Draft Media Cleaner.
 *
 * Removes plugin settings, audit log, and transient caches when deleted
 * via the WordPress Plugins screen. Never touches products or media.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 *
 * Copyright (c) 2026 Orhan Tekten
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wcdmc_settings' );
delete_option( 'wcdmc_audit_log' );
delete_transient( 'wcdmc_last_scan_report' );
