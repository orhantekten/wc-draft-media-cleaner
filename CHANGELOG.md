# Changelog

All notable changes to **WC Draft Media Cleaner** will be documented in this file.
Developer: Orhan Tekten (https://orhantekten.com/)
Repository: https://github.com/orhantekten/wc-draft-media-cleaner
Copyright © 2026 Orhan Tekten

## [2.0.2] - 2026-12-29

### Added
- **WordPress.org Publishing Readiness:** Standardized plugin header (`WC Draft Media Cleaner`), copyright block, `Requires Plugins: woocommerce`, complete `readme.txt` (FAQ, Screenshots, Privacy, Upgrade Notice), and `.gitattributes` for clean release archives.
- **Developer & Repository Links:** Added About & Developer section inside the Settings tab, `plugin_row_meta` links (GitHub Repository & Developer Website) on the Plugins list, and updated admin header/footer links.
- **Live Processing Feedback** in the confirmation modal: displays a spinner banner (`Please wait, cleanup is in progress...` / `Lütfen bekleyiniz, temizleme işlemi devam ediyor...`), swaps the submit button label to `Processing...` / `İşlem devam ediyor...`, prevents double submission, and locks close/cancel/form controls until the server responds.
- **GitHub Screenshots Gallery (`resimler/`):** Five 1280×720 PNG screenshots illustrating the dry-run report, media protection audit, typed `SİL` confirmation modal, active processing indicator, and Settings language switcher.

### Changed
- Prefixed all loop variables in `templates/admin-page.php` with `wcdmc_` and added explicit PHPCS notes on intentional `load_plugin_textdomain()` and `php://temp` CSV stream usage.
- Disabled meta/term cache priming on ID-only `WP_Query` calls in `Scanner` for lower memory usage.
- Fixed translation string alignment in `templates/confirm-modal.php` (`this window` matching `.po`/`.l10n.php`).
- Added `prefers-reduced-motion: reduce` support for modal spinners in `admin.css`.

## [2.0.1] - 2026-12-29

### Added
- **Plugin Language Switcher** in Settings (`auto` / `tr_TR` / `en_US`) scoped strictly to this plugin's text domain, automatically updating the required confirmation keyword (`SİL` / `DELETE`).
- Native WordPress PHP translation catalogs (`.l10n.php`) with built-in allowlisted fallback loader for WordPress 6.0–6.4 so translations work immediately without compiling `.mo` binaries.
- **Preview column** inside *Draft Products in Current Batch* opening each draft via `?post_type=product&p={ID}&preview=true` in a safe new tab (`rel="noopener noreferrer"`).

### Security
- Enforced `POST`-only HTTP method checks on mutating AJAX endpoints (`wcdmc_scan`, `wcdmc_execute_cleanup`, `wcdmc_clear_logs`).
- Strictly clamped AJAX `batch_size` to `1..100` and capped `product_ids` arrays at `200` items.
- Added `realpath()` uploads-directory boundary validation before reading attachment file sizes on disk.
- Added `X-Content-Type-Options: nosniff` header to CSV/JSON download responses.
- Hardened CSV formula neutralization to strip CR/LF and block whitespace-prefixed formula characters.
- Sanitized all audit log context keys and values before persistence.
- Improved Turkish lowercase `sil` normalization in server-side keyword verification.
- Removed unused HTML-escaping helper from `admin.js`; all dynamic notices render strictly via `textContent`.

## [2.0.0] - 2026-12-29

### Added
- Modular OOP architecture with PSR-4 style SPL autoloader (`includes/`).
- Read-only first-run audit dashboard (`Dry-Run` by default) displaying draft product counts, variations, deletable images, protected images, and reclaimable disk space.
- Double confirmation modal requiring both backup acknowledgement and typing `SİL` (TR) or `DELETE` (EN), enforced client-side and server-side.
- Safe default mode (`trash` — moves products to Trash while keeping all images) plus explicit `permanent` mode.
- Detailed protection reason reporting for every protected image (source ID, post type, status, meta key).
- Detection for unselected draft products sharing an image with a selected draft.
- Detection for WooCommerce `_downloadable_files` references.
- Whitespace-tolerant gallery matching via `REPLACE(m.meta_value, ' ', '')`.
- Developer filter hook `wcdmc_is_attachment_protected`.
- Non-autoloaded activity logger (`wcdmc_audit_log`) and settings panel.
- Formula-injection-safe CSV (with UTF-8 BOM) and JSON report exporter.
- Complete bilingual gettext catalogs (`tr_TR.po`, `en_US.po`, `.pot`).
- WooCommerce High-Performance Order Storage (HPOS) compatibility declaration.
- Clean `uninstall.php` handler.

### Security
- Eliminated direct SQL string interpolation in `NOT IN (...)` clauses using dynamic `%d` placeholders and empty-array guards.
- Added fresh server-side re-verification of every product status and media reference immediately prior to deletion.
- Added strict capability checks (`manage_woocommerce` / `manage_options`), WordPress nonces, input sanitization, and full output escaping.

## [1.0.0] - Initial Release
- Single-file prototype deleting draft products and unused images in batches of 10.
