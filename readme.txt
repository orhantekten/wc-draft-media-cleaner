=== WC Draft Media Cleaner ===
Contributors: orhantekten
Tags: woocommerce, draft products, unused images, media cleaner, cleanup
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 7.0
WC tested up to: 9.6
Stable tag: 2.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Safely audit and clean WooCommerce draft products and strictly unused images with dry-run reporting and typed SİL/DELETE confirmation.

== Description ==

**WC Draft Media Cleaner** helps store owners prevent server bloat by safely auditing and removing leftover WooCommerce draft products and their strictly unused images — without risking data loss on live products, categories, pages, or widgets.

Built by **Orhan Tekten** (https://orhantekten.com/) · Source: https://github.com/orhantekten/wc-draft-media-cleaner

= Key Features =

* **Read-Only First Run (Dry-Run)**: Opening the plugin never deletes or alters anything. You immediately get a full audit report showing draft products, deletable images, protected images, and reclaimable disk space.
* **Built-In Language Switcher**: Choose Automatic (WordPress Site Language), Turkish (`tr_TR`), or English (`en_US`) directly in Settings without changing your WordPress site language.
* **Draft Product Preview Column**: Inspect any draft product directly via `?post_type=product&p={ID}&preview=true` in a new tab before deciding to clean it.
* **Fail-Safe Media Protection**: Automatically checks featured images, product galleries, unselected draft products, variations, category/taxonomy thumbnails, Gutenberg blocks, Elementor/WPBakery/Divi/ACF metadata, downloadable product files, theme logo, site icon, WooCommerce placeholder, duplicate media records, and `wp_options`. If there is any doubt, the image is **protected and only reported**.
* **Double Confirmation Safety Gate**: Requires both a backup confirmation checkbox and typing **`SİL`** (Turkish) or **`DELETE`** (English), validated both client-side and server-side.
* **Live Processing Indicator**: Shows a clear waiting banner, spinner, and locked controls while cleanup executes so users never accidentally close or double-submit.
* **Safe Mode vs Permanent Mode**: Move products to Trash while keeping all images, or permanently delete products plus strictly unused images after fresh server-side re-verification.
* **Bilingual Support**: Full Turkish (`tr_TR`) and English (`en_US`) translation catalogs (`.l10n.php`, `.po`, `.pot`) included.
* **Exportable Reports & Audit Log**: Export dry-run audit reports as formula-safe CSV (UTF-8 BOM) or JSON, and review cleanup history.
* **WooCommerce HPOS Ready**: Declares `custom_order_tables` and `Requires Plugins: woocommerce` compatibility.

= Developer Hook =

Third-party plugins and themes can force-protect custom attachments using the `wcdmc_is_attachment_protected` filter.

== Installation ==

1. Upload the `wc-draft-media-cleaner` folder to `/wp-content/plugins/`, or install the `.zip` archive via **Plugins -> Add New -> Upload Plugin**.
2. Activate **WC Draft Media Cleaner** through the **Plugins** screen (WooCommerce must be active).
3. Open **Tools -> Draft Cleaner** to inspect your read-only dry-run audit report.

== Frequently Asked Questions ==

= Does activating or opening this plugin delete anything automatically? =

No. The plugin always opens in read-only dry-run mode. Nothing is moved or deleted until you select products, confirm you have a backup, type `SİL` (Turkish) or `DELETE` (English), and click Confirm Cleanup.

= Will images shared with published products or pages be deleted? =

No. Every image is checked against published, private, pending, and unselected draft products, variations, category thumbnails, Gutenberg blocks, page builder metadata, downloadable files, site branding, duplicate records, and `wp_options`. If any reference or uncertainty exists, the image is automatically protected and listed in the report.

= Can I change the plugin language without changing my WordPress site language? =

Yes. Open **Tools -> Draft Cleaner -> Settings** and choose **Automatic**, **Türkçe (tr_TR)**, or **English (en_US)**.

= Does this plugin collect or transmit any data? =

No. WC Draft Media Cleaner runs 100% locally inside your WordPress database and uploads directory. It makes zero external API requests and collects no telemetry or personal tracking data.

= What happens if I uninstall the plugin? =

The `uninstall.php` handler removes only the plugin's own options (`wcdmc_settings`, `wcdmc_audit_log`) and transient cache (`wcdmc_last_scan_report`). Your WooCommerce products and Media Library files are never touched.

== Screenshots ==

1. Read-only dry-run audit report with summary metrics, batch selector, and draft product preview buttons.
2. Media usage and protection audit table highlighting protected sources versus strictly unused images.
3. Double confirmation modal requiring backup acknowledgement and typed `SİL` / `DELETE` keyword.
4. Active processing banner, spinner, and locked controls during cleanup execution.
5. Settings tab with built-in language switcher, safe mode defaults, deep scan toggles, and developer information.

== Changelog ==

= 2.0.2 =
* Standardized plugin identity, copyright notice, and `readme.txt` metadata for WordPress.org directory publishing.
* Added `Requires Plugins: woocommerce` header and `plugin_row_meta` links (GitHub Repository & Developer Website).
* Added About & Developer section inside the Settings tab and footer repository links.
* Prefixed template loop variables and added explicit PHPCS notes for Plugin Check compatibility.
* Optimized ID-only `WP_Query` calls by disabling unnecessary meta/term cache priming.
* Fixed translation string alignment for the confirmation modal waiting notice.
* Added clear waiting/processing banner, spinner, and locked controls inside the confirmation modal while cleanup runs.
* Added GitHub-ready workflow screenshots under `resimler/` and `.gitattributes` for clean release archives.

= 2.0.1 =
* Added Plugin Language Switcher in Settings (`auto` / `tr_TR` / `en_US`) with native `.l10n.php` catalogs.
* Added Draft Product Preview column (`?post_type=product&p={ID}&preview=true`).
* Hardened AJAX HTTP method checks, batch bounds, uploads directory path boundary check, CSV formula neutralization, nosniff headers, and log sanitization.

= 2.0.0 =
* Complete OOP architecture rewrite with SPL autoloader, modular classes, CSS/JS assets, and uninstall handler.
* Added read-only first-run dry-run dashboard with exact reclaimable disk space calculation.
* Added typed `SİL` / `DELETE` confirmation modal validated on both client and server.
* Added fresh server-side re-verification before deletion and safe Trash mode default.
* Hardened SQL queries with strict parameterized `NOT IN` placeholders and duplicate/whitespace gallery protection.
* Added Elementor, downloadable files, variation, and unselected-draft cross-reference checks.
* Added full Turkish (`tr_TR`) and English (`en_US`) gettext catalogs.
* Added CSV/JSON export (with UTF-8 BOM and formula-injection protection) and activity log.
* Added WooCommerce HPOS compatibility declaration.

= 1.0.0 =
* Initial single-file release.

== Upgrade Notice ==

= 2.0.2 =
WordPress.org directory readiness update with standardized plugin identity, improved Plugin Check compliance, live cleanup progress feedback, and developer/repository links.

== Source Code & Repository ==

Official repository: https://github.com/orhantekten/wc-draft-media-cleaner
Developer website: https://orhantekten.com/
GitHub profile: https://github.com/orhantekten
Copyright (c) 2026 Orhan Tekten — Released under GPLv2 or later.
