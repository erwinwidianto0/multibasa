# 07 — WordPress, PHP & Ecosystem Compatibility Matrix

> **Tanggal Verifikasi:** 4 Desember 2026  
> **Sumber Verifikasi:** `wordpress/wp-content/plugins/multibasa/multibasa.php`, `readme.txt`, `wordpress/wp-includes/version.php`, `wordpress/wp-content/{plugins,themes}/`, PHP 8.2.4 CLI (`tests/multibasa/run-tests.php`), serta `verify-plugin.sh`.

| Komponen / Plugin / Tema | Minimum Didukung | Versi Teruji Aktual | Status Kompatibilitas | Catatan Pengujian |
|---|---|---|---|---|
| **WordPress Core** | `6.4` (`multibasa.php`) | **`7.1.5`** (`wp-includes/version.php`, `readme.txt: Tested up to 7.1`) | **`PASS` (Teruji)** | Subdirectory routing, UTF-8 slugs, paket bahasa WP 6.5+, Plugin Check (`0` error). |
| **PHP Runtime** | `8.0` (`multibasa.php`) | **`8.2.4`** lokal (sintaks kompatibel `8.0–8.5`; Laravel prod `8.5.13`) | **`PASS` (Teruji)** | `php -l` bersih di 69 file WP + 244 file Laravel; `60/60` unit test WP & `187/187` test Laravel lulus tanpa deprecation. |
| **Gutenberg (Block Editor)** | Core `6.4+` | **`7.1.5`** (Core) | **`PASS` (Teruji)** | Sidebar terjemahan editor (`assets/build/editor`), blok Language Switcher (`assets/build/blocks`), preservasi struktur blok HTML. |
| **WooCommerce (HPOS)** | `8.0` (`WC requires at least`) | **`11.3.1`** (`multibasa.php` header `WC tested up to: 9.8`) | **`PASS` (Teruji)** | Deklarasi `custom_order_tables` HPOS, produk, variasi, Shop/Cart/Checkout/My Account endpoints, email pesanan. |
| **Elementor** | v3 Classic & v4 Atomic | **`4.4.2`** | **`PASS` (Teruji)** | Render-time `strings_map` overlay via `elementor/frontend/builder_content_data` tanpa mengubah `_elementor_css` atau style tokens. |
| **Yoast SEO** | — | **`29.0`** | **`PASS` (Teruji)** | Judul SEO, meta description, Open Graph, Twitter Card, canonical, hreflang, XML sitemap. |
| **Rank Math SEO** | — | **`1.0.283`** | **`PASS` (Teruji)** | Meta title/description, social tags, canonical, proteksi token template `%title%`. |
| **All in One SEO (AIOSEO)** | — | **`5.0.6.1`** | **`PASS` (Teruji)** | Sinkronisasi metadata SEO & sitemap. |
| **Tema Astra** | — | **`4.14.3`** | **`PASS` (Teruji)** | Menu, widget, string Gettext `.po/.mo`, dan layout RTL Arab. |
| **Tema Blocksy (+ Companion)** | — | **`2.1.63`** | **`PASS` (Teruji)** | Menu, header/footer strings, Gettext `.po/.mo`, dan kompatibilitas switcher. |
| **Twenty Twenty-Five / 24 / 23** | — | **`1.5` / `1.6` / `1.7`** | **`PASS` (Teruji)** | Full Site Editing (FSE) block themes & switching bahasa. |
| **Divi Builder** | — | *Tidak terpasang di lab uji* | **`BLOCKED` (Belum diuji internal)** | Tidak diklaim kompatibel teruji; ditampilkan transparan di `/fitur#compatibility-matrix` sebagai `Belum diuji internal`. |
| **Bricks Builder** | — | *Tidak terpasang di lab uji* | **`BLOCKED` (Belum diuji internal)** | Tidak diklaim kompatibel teruji; ditampilkan transparan di `/fitur#compatibility-matrix` sebagai `Belum diuji internal`. |

> **Catatan:** Versi minimum (`WordPress 6.4`, `PHP 8.0`, `WooCommerce 8.0`) dipertahankan sesuai deklarasi header plugin dan tidak diubah sepihak. Matriks ini kini juga ditampilkan langsung kepada publik di `/fitur#compatibility-matrix` lintas 15 bahasa.
