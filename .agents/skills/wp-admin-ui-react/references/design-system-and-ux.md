# Craftsman UI/UX Design System (Anti-AI-Slop Standard)

Applies to **both** the WordPress Admin SPA / Frontend Switcher (`plugin/`) and the Laravel Storefront, Checkout & Customer Portal (`license-server/`).

**Design Philosophy:** Calm, high-craft utility inspired by modern precision tools (Stripe, Linear, Raycast, native WordPress Gutenberg). Simple at first glance, powerful when needed, immediately understandable by non-technical Indonesian UMKM owners and senior WordPress agencies alike.

---

## 1. Strict Anti-AI-Slop Ban List (Never Generate These)

1. **NO Purple/Pink/Cyan Neon Gradients:** Never use generic AI SaaS palettes (`#7C3AED` → `#EC4899` gradients, glowing dark-mode neon cards, or rainbow borders).
2. **NO Emoji Clutter in UI Controls:** Zero emojis (`✨`, `🚀`, `🔥`, `⚡`, `💡`) in headings, navigation tabs, buttons, stat cards, or badges. Use crisp `1.5px`-stroke monochrome SVG icons (`@wordpress/icons` or bundled Lucide SVGs).
3. **NO Glassmorphism / Decorative Blob Backgrounds:** Avoid blurred background orbs, heavy colored box-shadows, or floating decorative shapes that distract from content.
4. **NO Wall-of-Settings Forms:** Never dump 30+ toggles onto a single screen. Group cleanly into focused sections with progressive disclosure (*Advanced Settings* collapsed by default).
5. **NO Generic AI Marketing Fluff:** Never write *"Supercharge your workflow with AI magic!"* or *"Unlock limitless potential!"*. Use clear, direct, human copy (*"Terjemahkan 42 produk WooCommerce"*, *"Tes Koneksi API"*, *"1 dari 5 domain aktif"*).
6. **NO Fake Urgency or Spammy UI:** No fake countdown timers, no aggressive popups, no multi-color badges fighting for attention.

---

## 2. Visual Token System (Shared Brand Identity)

90% crisp neutral surfaces + 1 disciplined brand accent + subtle semantic states.

```css
:root {
  /* Surfaces (Clean, breathable, high contrast) */
  --ui-bg-canvas: #f8fafc;       /* Page / workspace backdrop */
  --ui-bg-surface: #ffffff;      /* Cards, panels, tables */
  --ui-bg-subtle: #f1f5f9;       /* Table headers, code pills, secondary controls */

  /* Borders (Crisp 1px hairlines — prefer borders over heavy drop shadows) */
  --ui-border: #e2e8f0;
  --ui-border-strong: #cbd5e1;

  /* Ink Typography (WCAG AA+ contrast) */
  --ui-text-primary: #0f172a;    /* Headings, primary labels */
  --ui-text-secondary: #475569;  /* Helper text, descriptions */
  --ui-text-muted: #64748b;      /* Timestamps, metadata */

  /* Single Disciplined Accent (Deep Teal-Emerald — trustworthy, modern, distinct from AI purple) */
  --ui-accent: #0f766e;
  --ui-accent-hover: #115e59;
  --ui-accent-soft: #f0fdfa;
  --ui-accent-border: #99f6e4;

  /* Semantic States (Muted, calm, readable) */
  --ui-success: #15803d;
  --ui-success-bg: #f0fdf4;
  --ui-warning: #b45309;
  --ui-warning-bg: #fffbeb;
  --ui-danger: #b91c1c;
  --ui-danger-bg: #fef2f2;

  /* Geometry & Rhythm (8px grid) */
  --ui-radius-sm: 6px;
  --ui-radius-md: 10px;
  --ui-radius-lg: 14px;
  --ui-shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.05);
  --ui-shadow-popover: 0 8px 24px rgba(15, 23, 42, 0.08);
}
```

### Typography Rules
- **WP Admin (`plugin/`):** Native system stack (`-apple-system, BlinkMacSystemFont, "Segoe UI", Inter, sans-serif`) so it blends effortlessly with WordPress Core while looking cleaner and sharper.
- **Laravel Storefront (`license-server/`):** Clean geometric humanist sans (`Plus Jakarta Sans` or `Inter`) with tight display headings (`letter-spacing: -0.025em`, `line-height: 1.15`), generous body size (`16px`, `line-height: 1.65`).
- **Numeric Precision:** Apply `font-variant-numeric: tabular-nums;` to **every** price (`Rp 199.000`), domain counter (`2 / 5`), progress percentage (`68%`), and stat table so numbers align vertically and never jitter during live polling.
- **Monospace (`ui-monospace, SFMono-Regular, Menlo, monospace`):** Used exclusively for License Keys (`WPAIT-XXXX-...`), URL slugs (`/en/coffee-beans/`), `.po` placeholders (`%1$s`), and SHA-256 checksums.

---

## 3. UX Clarity & Navigation Rules (Mudah Dipahami dalam 2 Menit)

### A. WordPress Admin SPA (`plugin/`)
1. **Left Rail or Clean Top Bar + Single-Column Focused Forms (`max-width: 960px`):**
   - Never stretch form inputs edge-to-edge on 1920px ultrawide screens.
   - Use two-column setting rows (Left: concise title + 1-line helper description; Right: control input) like Stripe/Linear Settings.
2. **First-Run 3-Step Setup Card (Auto-Dismisses When Done):**
   - Step 1: Pilih bahasa target (misal: English, 日本語)
   - Step 2: Masukkan API Key BYOK (Gemini / DeepL / OpenAI) + klik **Tes Koneksi**
   - Step 3: Terjemahkan 1 halaman pertama & lihat hasilnya
   - Once all 3 steps complete, the setup card disappears so the dashboard stays clean.
3. **One Primary Button Per Screen:**
   - Primary solid accent button (`--ui-accent`) only for the main action (e.g., *Simpan Pengaturan*, *Mulai Terjemahkan*). Secondary actions use crisp white outline buttons (`1px solid var(--ui-border-strong)`).
4. **Side-by-Side Translation Editor (Posts & `.po/.mo`):**
   - Clean 2-pane layout: Source text on the left (read-only, subtle tint `--ui-bg-canvas`), editable Translation on the right (`--ui-bg-surface`), with inline pill badges highlighting preserved tokens (`%1$s`, `[shortcode]`) and a clear lock badge when manually edited (`is_manual = 1`).
5. **Real States — Never Blank or Janky:**
   - **Loading:** Calm skeleton bars matching final layout height (never full-screen blocking spinners).
   - **Empty States:** Concise 1-sentence explanation + 1 direct button (e.g., *"Belum ada istilah di Glossary. Tambahkan nama brand agar tidak ikut diterjemahkan."* + `[+ Tambah Istilah]`).
   - **Inline Feedback:** Quiet toast/snackbar (`Tersimpan`, `Koneksi Gemini berhasil — 240ms`) + specific actionable error messages (never raw JSON stack traces).

### B. Frontend Language Switcher (`plugin/` Frontend)
- Must feel native to **any** WordPress theme (light or dark, minimal or WooCommerce store).
- Clean pill/dropdown with subtle 1px border, tiny crisp local SVG flag (`18x12px`, `border-radius: 2px`), native language name (`Bahasa Indonesia`, `English`), and smooth 150ms open/close transition.
- Uses CSS Logical Properties (`inset-inline-end`, `margin-inline-start`) so RTL locales (`ar`) mirror naturally.

### C. Laravel Storefront, Checkout & Customer Portal (`license-server/`)
1. **Above-the-Fold Clarity (Hero):**
   - Crisp headline stating the exact value in plain language (zero buzzwords), 1 subheadline, 1 primary CTA (*Lihat Paket Harga*) + 1 secondary CTA (*Coba Demo / Versi Gratis*), paired with a **real interactive UI preview** (toggle ID ↔ EN ↔ JA showing live translated WooCommerce card + `/en/` URL + Yoast SEO preview).
2. **Scannable Pricing Cards (Personal / Business / Agency):**
   - Highlight *Business* or *Agency* subtly with a `1.5px solid var(--ui-accent)` border and small top label (*Paling Populer*) — no garish full-gradient cards.
   - Crisp comparison checklist below with clear checkmarks (`✓`) and honest Free vs Pro boundaries.
3. **Frictionless 1-Page Checkout:**
   - Left column: Minimal form (Nama, Email, WhatsApp, Kode Kupon opsional) + clear payment method selector (QRIS, VA BCA/BRI/BNI/Mandiri).
   - Right column: Sticky Order Summary card with exact total (`tabular-nums`) and clear note (*"Lisensi & file Pro .zip dikirim otomatis setelah pembayaran terverifikasi"*).
4. **Calm Customer Portal (`/dashboard`):**
   - Top summary row: Active License card with 1-click **Copy Key**, **Download Pro v1.x.x (.zip)** button, and clear domain slot meter (`2 / 5 domain aktif` + `staging/localhost gratis`).
   - Clean activated domains table with 1-click **Lepas Domain** (with inline confirmation) and invoice PDF download history.

---

## 4. Pre-Delivery Visual Polish Checklist
Before marking any UI screen complete, verify:
- [ ] Zero neon purple/pink gradients, zero emoji buttons/headings, zero glassmorphism blobs.
- [ ] Every screen has a clear visual hierarchy (1 dominant focal point, generous breathing room, `8px` spacing rhythm).
- [ ] All text meets WCAG AA contrast (`>= 4.5:1` body, `>= 3:1` large text & UI borders).
- [ ] All numbers/prices/counters use `tabular-nums`; all keys/slugs use monospace.
- [ ] Responsive cleanly across desktop (`1440px`), laptop (`1280px`), tablet (`768px`), and mobile (`375px`) with zero horizontal overflow.
- [ ] Copywriting reads like a thoughtful human product designer wrote it—short, direct, and jargon-free.
