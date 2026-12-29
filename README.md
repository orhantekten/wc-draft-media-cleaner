# WC Draft Media Cleaner

> A security-first WordPress plugin for safely auditing and cleaning WooCommerce draft products and strictly unused images — with zero guesswork and typed `SİL` / `DELETE` confirmation.

[Türkçe Dokümantasyon (docs/README_TR.md)](./docs/README_TR.md)

| Field | Value |
| --- | --- |
| **Plugin Name** | WC Draft Media Cleaner |
| **Version** | `2.0.2` |
| **Author / Developer** | [Orhan Tekten](https://orhantekten.com/) |
| **Author Website** | https://orhantekten.com/ |
| **Plugin URI / Repository** | https://github.com/orhantekten/wc-draft-media-cleaner |
| **GitHub Profile** | [github.com/orhantekten](https://github.com/orhantekten) |
| **License** | GPL-2.0-or-later |
| **Copyright** | © 2026 Orhan Tekten |
| **Requirements** | WordPress 6.0+ · WooCommerce 7.0+ · PHP 7.4+ (HPOS Compatible) |

---

## Why This Plugin Exists

WooCommerce stores frequently accumulate hundreds of abandoned draft products and orphaned image files that waste disk space and bloat backups. Automated "blind" cleaners are risky because one image can be shared across live products, categories, page builders, or site branding.

**WC Draft Media Cleaner** operates on one strict principle: **if there is any doubt about an image being used elsewhere, protect it and report exactly where it is referenced.**

---

## Key Features

- **Read-Only First Run (Dry-Run):** No data is ever touched on install or page open. You review every product, variation, image, file size, and protection reason first.
- **Fail-Safe Reference Detection:** Protects images referenced in:
  - Published, private, pending, or unselected draft products (`_thumbnail_id`, `_product_image_gallery` with whitespace safety)
  - Product variations & taxonomy/category thumbnails (`termmeta.thumbnail_id`)
  - Site icon (`site_icon`), theme logo (`custom_logo`), and WooCommerce placeholder (`woocommerce_placeholder_image`)
  - Duplicate attachment records pointing to the same physical file (`_wp_attached_file`)
  - Downloadable product files (`_downloadable_files`)
  - Gutenberg blocks (`wp-image-*`), shortcodes, Elementor/WPBakery/Divi/ACF metadata, term descriptions, and non-transient `wp_options`
  - Developer extension hook: `wcdmc_is_attachment_protected`
- **Double Confirmation Safety Gate:**
  1. Backup acknowledgement checkbox.
  2. Exact typed confirmation keyword: **`DELETE`** (English) or **`SİL`** (Turkish), validated on both client and server.
  3. Active processing banner, spinner, and locked controls while cleanup executes.
- **Built-in Language Switcher & Draft Preview:** Choose `auto` / `tr_TR` / `en_US` in Settings without changing the site language, and preview any draft via `?post_type=product&p={ID}&preview=true`.
- **Safe Trash Mode by Default:** Choose between moving draft products to Trash (keeping images) or permanently deleting products and strictly unused images.
- **Fresh Server-Side Re-Verification:** Every selected product's `draft` status and every image's protection status are re-checked immediately before unlinking.
- **Full i18n Support:** Ships with `.l10n.php`, `.pot`, `tr_TR.po`, and `en_US.po`.
- **CSV / JSON Report Export:** Formula-injection safe with UTF-8 BOM for clean Excel display.
- **Activity Log:** Non-autoloaded bounded audit log tracking every cleanup run.

---

## Screenshots

### 1. Read-Only Dry-Run Audit Report
![Audit Report](./resimler/01-denetim-raporu.png)

### 2. Media Usage & Protection Audit
![Media Protection Report](./resimler/02-gorsel-koruma-raporu.png)

### 3. Confirmation Modal (`SİL` / `DELETE`)
![Confirmation Modal](./resimler/03-onay-penceresi-sil.png)

### 4. Active Cleanup Progress Feedback
![Processing State](./resimler/04-islem-devam-ediyor.png)

### 5. Settings & Language Switcher
![Settings & Language Switcher](./resimler/05-ayarlar-dil-secimi.png)

---

## Directory Structure

```text
wc-draft-media-cleaner/
├── wc-draft-media-cleaner.php
├── uninstall.php
├── composer.json
├── readme.txt
├── README.md
├── CHANGELOG.md
├── LICENSE
├── .gitattributes
├── docs/
│   └── README_TR.md
├── includes/
│   ├── class-autoloader.php
│   ├── class-plugin.php
│   ├── class-scanner.php
│   ├── class-usage-detector.php
│   ├── class-cleaner.php
│   ├── class-admin.php
│   ├── class-ajax.php
│   ├── class-logger.php
│   └── class-report-exporter.php
├── templates/
│   ├── admin-page.php
│   └── confirm-modal.php
├── assets/
│   ├── css/admin.css
│   └── js/admin.js
├── languages/
│   ├── wc-draft-media-cleaner.pot
│   ├── wc-draft-media-cleaner-tr_TR.po
│   ├── wc-draft-media-cleaner-en_US.po
│   ├── wc-draft-media-cleaner-tr_TR.l10n.php
│   └── wc-draft-media-cleaner-en_US.l10n.php
└── resimler/
    ├── 01-denetim-raporu.png
    ├── 02-gorsel-koruma-raporu.png
    ├── 03-onay-penceresi-sil.png
    ├── 04-islem-devam-ediyor.png
    └── 05-ayarlar-dil-secimi.png
```

---

## Developer Hook

Protect custom attachment IDs from ever being deleted:

```php
add_filter( 'wcdmc_is_attachment_protected', function ( $protected, $attachment_id, $exclude_ids, $reasons ) {
    if ( get_post_meta( $attachment_id, '_my_plugin_lock', true ) ) {
        return true;
    }
    return $protected;
}, 10, 4 );
```

## Installation & Release Workflow

1. Download the release `.zip` archive from GitHub Releases (or tag a release with `git tag v2.0.2 && git push origin v2.0.2`).
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin**.
3. Upload, activate, and open **Tools → Draft Cleaner**.
4. For WordPress.org SVN submission, copy the 5 images in `resimler/` into the top-level SVN `/assets/` folder as `screenshot-1.png` through `screenshot-5.png`. `.gitattributes` automatically excludes docs and screenshots from `git archive` release packages.

## License

Released under the [GNU General Public License v2.0 or later](./LICENSE).
Copyright © 2026 [Orhan Tekten](https://orhantekten.com/) · [github.com/orhantekten](https://github.com/orhantekten).
