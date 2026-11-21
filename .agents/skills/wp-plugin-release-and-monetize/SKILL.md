---
name: wp-plugin-release-and-monetize
description: >-
  Use this skill when separating Free vs Pro features for WordPress.org
  compliance, wiring the self-hosted Laravel license client and Pro
  auto-updater, generating .pot catalogs, or packaging clean dual-edition
  (Free & Pro) production .zip releases with release-manifest.json.
---

# WordPress Plugin Release, Compliance & Self-Hosted Licensing

Use this skill to separate **WordPress.org Free** vs **Self-Hosted Pro** cleanly, integrate with the monorepo's **Laravel License Server** (`laravel-license-server` skill), and package verified `.zip` releases.

---

## Reference Pattern
- **Verified WordPress Pro License Client & 1-Click Auto-Updater:**
  [self-hosted-license-client.php](./examples/self-hosted-license-client.php)
- **Paired Laravel Server API Contract:**
  `../laravel-license-server/references/api-contract-and-schema.md`

---

## 1. Strict WordPress.org Guideline #5 Compliance (Free vs Pro Separation)

WordPress.org reviewers strictly reject **trialware / crippleware** (shipping locked Pro code inside the Free `.zip`).

**Mandatory Architecture Rule:**
- Put all Pro-only classes (including `LicenseClient`, `SelfHostedUpdater`, Bulk Async Pro engine, WooCommerce/Elementor Pro sync, `.po/.mo` 1-click AI auto-translate, and Agency White-Label) strictly inside **`plugin/src/Pro/`** (and Pro-only UI inside `assets/src/pro/`).
- Check feature availability via a clean bootstrap guard (`class_exists( '...\\Pro\\Bootstrap' ) && LicenseClient::is_active()`).
- When running `build-release.sh --edition=free`, `src/Pro/` is **completely removed** from the Free `.zip`, leaving a 100% genuine, standalone WordPress.org plugin with zero dead/locked code!
- When running `build-release.sh --edition=pro`, `src/Pro/` is included and **`dist/release-manifest.json`** (version, sha256, `requires_wp`, `requires_php`) is emitted for instant upload to the Laravel License Server.

---

## 2. Commercial Tier Matrix (Self-Hosted Laravel Storefront)

| Feature | Free (WordPress.org) | Personal (1 Site) | Business (5 Sites) | Agency (Unlimited) |
| :--- | :---: | :---: | :---: | :---: |
| BYOK AI Providers (Gemini, DeepL, OpenAI) | Yes | Yes | Yes | Yes |
| Local DB Caching + `is_manual` Lock | Yes | Yes | Yes | Yes |
| Single Post/Page Translate + Manual Editor | Yes | Yes | Yes | Yes |
| Target Languages | Up to 2 | Unlimited | Unlimited | Unlimited |
| Async Bulk Queue, WooCommerce, Elementor, SEO & Slugs | — | Yes | Yes | Yes |
| `.po`/`.mo`/`.l10n.php` 1-Click AI Auto-Translate | Manual Editor | Yes | Yes | Yes |
| Glossary & Brand Voice CSV Import/Export | Up to 10 Terms | Unlimited | Unlimited | Unlimited |
| Localhost / Staging Domain Whitelist | N/A | Yes | Yes | Yes |
| 1-Click Pro Auto-Updates via Laravel Signed URLs | WP.org | Yes | Yes | Yes |
| **Agency White-Label** (Custom Brand Name & Icon) | — | — | — | **Yes** |

*(Optional: Freemius or Mayar/Lynk.id can also be swapped in later because the license check sits behind one clean interface.)*

---

## 3. Graceful Degradation & Reliability Rules (Pro Client)
1. **24-Hour Validation Cache + 7-Day Grace Period:** Never hit the Laravel server on frontend page loads; if the license server is temporarily offline for maintenance, active sites stay unlocked for up to 7 days.
2. **Graceful Expiration:** When a yearly license expires, **all existing translations in the customer's DB continue rendering normally** — only new Pro AI bulk translations and new Pro plugin updates pause until renewed.
3. **WordPress.org Third-Party Services Disclosure:** Keep `readme.txt` updated with Terms & Privacy links for Gemini, DeepL, and OpenAI (and document the self-hosted update server inside the Pro `readme.txt` only).

---

## 4. Packaging Clean Free & Pro `.zip` Releases

```bash
# Build Free .zip only (WordPress.org ready — src/Pro/ stripped)
bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh plugin dist --edition=free

# Build Pro .zip + dist/release-manifest.json (for Laravel License Server upload)
bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh plugin dist --edition=pro

# Build BOTH editions in one pass
bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh plugin dist --edition=both
```
