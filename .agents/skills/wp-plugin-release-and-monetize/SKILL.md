---
name: wp-plugin-release-and-monetize
description: >-
  Use this skill when separating Free vs Pro features for WordPress.org
  compliance, wiring the self-hosted Laravel license client and Pro
  auto-updater, generating .pot catalogs, packaging clean dual-edition
  (Free & Pro) production .zip releases with release-manifest.json, or
  staging and releasing WordPress.org SVN updates in ~/multibasa-svn.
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
| BYOK AI Providers (Gemini, DeepL, OpenAI, LibreTranslate) | Yes | Yes | Yes | Yes |
| Local DB Caching + `is_manual` Lock | Yes | Yes | Yes | Yes |
| Single Post/Page Translate, Side-by-Side & Live Visual Editor | Yes | Yes | Yes | Yes |
| Target Languages & Automatic RTL / `hreflang` Routing | **Unlimited** | Unlimited | Unlimited | Unlimited |
| WooCommerce HPOS & Elementor v3/v4 Atomic + Widget | Yes | Yes | Yes | Yes |
| Theme / Plugin / Core `.po`/`.mo`/`.json` Manual Editor | Yes | Yes | Yes | Yes |
| Glossary & Brand Voice CSV Import/Export | Yes | Yes | Yes | Yes |
| Async Bulk Queue, Translated UTF-8 Slugs, Yoast/Rank Math SEO Meta, XML Sitemaps & Analytics | — | Yes | Yes | Yes |
| `.po`/`.mo` 1-Click AI Auto-Translate | — | Yes | Yes | Yes |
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
bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh wordpress/wp-content/plugins/multibasa dist --edition=free

# Build Pro .zip + dist/release-manifest.json (for Laravel License Server upload)
bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh wordpress/wp-content/plugins/multibasa dist --edition=pro

# Build BOTH editions in one pass
bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh wordpress/wp-content/plugins/multibasa dist --edition=both
```

---

## 5. WordPress.org Official SVN Update Workflow (`~/multibasa-svn`)

MultiBasa Free Edition is live on WordPress.org. Always use this exact SVN coordinates & staging workflow whenever the user asks to update the plugin or directory assets on WordPress.org:

- **Local SVN Working Copy:** `/Users/sfstore09/multibasa-svn` (`~/multibasa-svn`)
- **Official SVN Repository URL:** `https://plugins.svn.wordpress.org/multibasa`
- **Public Plugin Page:** `https://wordpress.org/plugins/multibasa/`
- **SVN Username:** `multibasa` *(case-sensitive — never use email)*
- **SVN Password Setup / Reset:** `https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password`
- **Source Directory Assets:** `dist/wp-org-assets/` *(allowlist ONLY: `icon.svg`, `icon-128x128.png`, `icon-256x256.png`, `banner-772x250.png`, `banner-1544x500.png`, `screenshot-*.png` — **NEVER** upload `banner.svg` or `.DS_Store`)*

### A. Releasing a New Plugin Version (e.g. `1.0.1`, `1.1.0`)
1. **Bump version in all required files:**
   - `Version:` header + version constant (if any) in `wordpress/wp-content/plugins/multibasa/multibasa.php`
   - `Stable tag:` and add `= X.Y.Z =` entry under `== Changelog ==` in `wordpress/wp-content/plugins/multibasa/readme.txt`
2. **Audit, test & build clean Free `.zip`:**
   ```bash
   bash .agents/skills/wp-plugin-release-and-monetize/scripts/build-release.sh wordpress/wp-content/plugins/multibasa dist --edition=free
   ```
   *(If Pro companion also changed, pass `--edition=both` so `dist/multibasa-pro-X.Y.Z.zip` & `Laravel/` stay in sync.)*
3. **Stage into `~/multibasa-svn` via the automated staging script:**
   ```bash
   # Preview first (optional dry-run)
   bash .agents/skills/wp-plugin-release-and-monetize/scripts/stage-wp-org-svn.sh dist/multibasa-X.Y.Z.zip --dry-run

   # Stage trunk/, tags/X.Y.Z/, and allowlisted assets/ (with svn up, diff verification, svn add/rm, MIME types)
   bash .agents/skills/wp-plugin-release-and-monetize/scripts/stage-wp-org-svn.sh dist/multibasa-X.Y.Z.zip
   ```
   *(Pass `--skip-assets` if `dist/wp-org-assets/` did not change.)*
4. **Hand off the single final commit command to the user** *(NEVER ask for or store the user's SVN password)*:
   ```bash
   cd ~/multibasa-svn && svn ci -m "Release X.Y.Z" --username multibasa
   ```
5. **Also push Git repos** (`git push origin main`, and `git subtree push --prefix=Laravel laravel-deploy main` if `Laravel/` changed).

### B. Updating Directory Assets Only (Banners, Icons, or Screenshots — No Version Bump)
1. Update the PNG/SVG files inside `dist/wp-org-assets/`.
2. Stage assets only into `~/multibasa-svn/assets/`:
   ```bash
   bash .agents/skills/wp-plugin-release-and-monetize/scripts/stage-wp-org-svn.sh --assets-only
   ```
3. Instruct the user to run:
   ```bash
   cd ~/multibasa-svn && svn ci -m "Update WordPress.org directory assets" --username multibasa
   ```

### C. Mandatory SVN Safety Guardrails
- **Never nest `trunk/multibasa/`:** `trunk/multibasa.php` and `tags/X.Y.Z/multibasa.php` must live directly at the root of `trunk/` and `tags/X.Y.Z/`.
- **Never overwrite an already-published tag** (`tags/1.0.0`, etc.) — always bump `Version` & `Stable tag` for code changes (`stage-wp-org-svn.sh` blocks re-tagging by default).
- **Never commit `banner.svg`, `.DS_Store`, `src/Pro/`, or `node_modules/`** into WordPress.org SVN.
- **If `~/multibasa-svn` is missing on a fresh machine:** restore with `svn co https://plugins.svn.wordpress.org/multibasa ~/multibasa-svn`.
