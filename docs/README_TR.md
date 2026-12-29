# WC Draft Media Cleaner (Türkçe)

> WooCommerce yüklü WordPress sitelerinde taslak ürünleri ve **kesinlikle kullanılmayan** görselleri güvenli şekilde denetleyip temizleyen, `SİL` / `DELETE` onay korumalı profesyonel eklenti.

[English Documentation (README.md)](../README.md)

| Alan | Bilgi |
| --- | --- |
| **Plugin Name** | WC Draft Media Cleaner |
| **Sürüm** | `2.0.2` |
| **Geliştirici / Author** | [Orhan Tekten](https://orhantekten.com/) |
| **Web Sitesi** | https://orhantekten.com/ |
| **GitHub Proje Adresi** | https://github.com/orhantekten/wc-draft-media-cleaner |
| **GitHub Profili** | [github.com/orhantekten](https://github.com/orhantekten) |
| **Lisans** | GPL-2.0-or-later |
| **Telif** | © 2026 Orhan Tekten |
| **Gereksinimler** | WordPress 6.0+ · WooCommerce 7.0+ · PHP 7.4+ (HPOS Uyumlu) |

---

## Eklentinin Amacı

WooCommerce mağazalarında zamanla biriken taslak ürünler ve sahipsiz görseller sunucu disk alanını doldurur ve yedekleme sürelerini uzatır. Ancak rastgele temizlik eklentileri, başka bir ürün veya sayfada kullanılan ortak bir görseli yanlışlıkla silebilir.

**WC Draft Media Cleaner** tek bir altın kurala uyar: **Bir görselin başka bir yerde kullanıldığına dair en ufak bir şüphe varsa asla silmez, yalnızca raporlar.**

---

## Öne Çıkan Özellikler

- **İlk Çalıştırmada Salt Okunur Rapor (Dry-Run):** Eklenti etkinleştirildiğinde veya açıldığında hiçbir işlem yapmaz. Tüm taslak ürünler, varyasyonlar, silinebilir görseller, korunan görseller ve kazanılacak disk alanı önceden raporlanır.
- **Kapsamlı Koruma Denetimi:** Aşağıdaki kaynaklarda kullanılan görseller otomatik korunur:
  - Yayındaki, gizli, bekleyen veya **seçilmemiş diğer taslak ürünler** (`_thumbnail_id`, boşluk toleranslı `_product_image_gallery`)
  - Ürün varyasyonları ve kategori/taksonomi küçük resimleri (`termmeta.thumbnail_id`)
  - Site ikonu (`site_icon`), tema logosu (`custom_logo`) ve WooCommerce varsayılan görseli (`woocommerce_placeholder_image`)
  - Aynı fiziksel dosyaya işaret eden diğer medya kayıtları (`_wp_attached_file`)
  - İndirilebilir ürün dosyaları (`_downloadable_files`)
  - Gutenberg blokları (`wp-image-*`), kısa kodlar, Elementor/WPBakery/Divi/ACF meta alanları, kategori açıklamaları ve transient dışındaki `wp_options` kayıtları
  - Geliştirici filtresi: `wcdmc_is_attachment_protected`
- **Çift Aşamalı Güvenlik Onayı:**
  1. Yedek aldığınızı doğrulayan onay kutusu.
  2. Metin kutusuna tam olarak **`SİL`** (Türkçe) veya **`DELETE`** (İngilizce) yazılması. (Hem tarayıcıda hem sunucuda doğrulanır.)
  3. Temizleme sürerken *"Lütfen bekleyiniz, temizleme işlemi devam ediyor..."* uyarısı, dönen gösterge ve kilitlenen kontroller.
- **Dahili Dil Seçici ve Ürün Önizleme:** Ayarlar bölümünden site dilini değiştirmeden `Otomatik / Türkçe / English` seçilebilir; her taslak ürün `?post_type=product&p={ID}&preview=true` bağlantısıyla yeni sekmede önizlenebilir.
- **Varsayılan Güvenli Mod (Çöp Kutusu):** Dilerseniz ürünleri sadece Çöp Kutusuna taşıyıp görselleri koruyabilir, dilerseniz kesinlikle kullanılmayan görsellerle birlikte kalıcı temizlik yapabilirsiniz.
- **Silme Anında Yeniden Doğrulama:** İşlem başlatıldığında her ürünün hâlâ `draft` durumunda olduğu ve her görselin hâlâ korumasız olduğu sunucuda yeniden kontrol edilir.
- **Tam Türkçe & İngilizce Dil Desteği:** `.l10n.php`, `.pot`, `tr_TR.po` ve `en_US.po` dosyaları dahildir.
- **CSV / JSON Dışa Aktarma:** UTF-8 BOM destekli ve CSV formül enjeksiyonuna karşı korumalı rapor çıktısı.
- **İşlem Geçmişi (Audit Log):** Yapılan tüm temizlik işlemleri tarih, kullanıcı ve adet bilgileriyle kaydedilir.

---

## Ekran Görüntüleri

### 1. Salt Okunur Denetim Raporu (Dry-Run)
![Denetim Raporu](../resimler/01-denetim-raporu.png)

### 2. Görsel Kullanım & Koruma Raporu
![Görsel Koruma Raporu](../resimler/02-gorsel-koruma-raporu.png)

### 3. Onay Penceresi (`SİL` Doğrulaması)
![Onay Penceresi](../resimler/03-onay-penceresi-sil.png)

### 4. İşlem Devam Ediyor Uyarısı
![İşlem Devam Ediyor](../resimler/04-islem-devam-ediyor.png)

### 5. Ayarlar ve Dil Seçimi
![Ayarlar ve Dil Seçimi](../resimler/05-ayarlar-dil-secimi.png)

---

## Kurulum & Sürüm Yayınlama

1. İndirdiğiniz `wc-draft-media-cleaner.zip` dosyasını WordPress panelinden **Eklentiler → Yeni Ekle → Eklenti Yükle** bölümünden yükleyin.
2. Eklentiyi etkinleştirin (WooCommerce kurulu ve aktif olmalıdır).
3. **Araçlar → Taslak Temizleyici** ekranından ilk salt okunur denetim raporunu görüntüleyin.
4. GitHub sürümlerini `git tag v2.0.2 && git push origin v2.0.2` etiketiyle yayınlayın. WordPress.org SVN yüklemesinde `resimler/` içindeki 5 görsel kök dizindeki `/assets/screenshot-1.png` ... `screenshot-5.png` olarak kullanılır.

## Geliştirici & Lisans

[GNU General Public License v2.0 veya sonrası](../LICENSE) kapsamında yayınlanmıştır.
© 2026 [Orhan Tekten](https://orhantekten.com/) · [github.com/orhantekten](https://github.com/orhantekten)
