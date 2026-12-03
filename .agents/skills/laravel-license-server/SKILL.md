---
name: laravel-license-server
description: >-
  Use this skill when building, extending, testing, or securing the Laravel
  (11/12) self-hosted License Server, Sales Storefront, Indonesian Payment
  Gateway checkout (Tripay, Duitku, Midtrans, Xendit, Mayar), Customer Portal,
  and signed Pro WordPress Plugin Auto-Updater inside this monorepo.
---

# Laravel Self-Hosted License Server & Storefront Builder

Use this skill to build the **commercial licensing, sales storefront, customer portal, and Pro plugin update server** inside `license-server/` using **Laravel 11/12** (PHP 8.2–8.4+ compatible, runs locally on XAMPP PHP 8.2.4).

This server pairs 1:1 with the WordPress Pro client pattern in:
`../wp-plugin-release-and-monetize/examples/self-hosted-license-client.php`

---

## Reference Documentation (Read On-Demand)

1. **Shared API Contract, DB Schema & Signed Updates:**
   [api-contract-and-schema.md](./references/api-contract-and-schema.md)
2. **Indonesian Payment Gateways & Idempotent Webhooks:**
   [payment-webhooks-indonesia.md](./references/payment-webhooks-indonesia.md)
3. **Craftsman UI/UX Design System (Anti-AI-Slop — Mandatory for Storefront, Checkout & Portal):**
   [design-system-and-ux.md](../wp-admin-ui-react/references/design-system-and-ux.md)

---

## Monorepo Layout Convention

```text
<workspace-root>/
├── plugin/                  # WordPress AI Translator Plugin (Free core + src/Pro/)
├── license-server/          # Laravel 11/12 License Server & Storefront (this skill)
└── dist/                    # Built Free .zip, Pro .zip & release-manifest.json
```

---

## End-to-End Build Workflow

### Phase 1: Laravel Project Bootstrap & Hardening
1. Create or verify Laravel app in `license-server/` (`composer create-project laravel/laravel:^11.0 license-server` or `^12.0` on PHP 8.2+).
2. Configure strict PHP 8.2–8.4+ coding discipline (`declare(strict_types=1);`, explicit nullable types `?string $x = null`, typed properties, zero dynamic properties).
3. Configure private storage disk (`releases`) pointing to `storage/app/private/releases/` — **never** place Pro `.zip` archives inside `public/`.
4. Configure API rate limiting (`RateLimiter::for('license-api', ...)`) to prevent license key brute-forcing (`30 req/min` per IP + key prefix).

### Phase 2: Database Migrations & Domain Models
Read [api-contract-and-schema.md](./references/api-contract-and-schema.md), then implement:
1. `plans` — `free`, `personal` (1 site), `business` (5 sites), `agency` (unlimited sites + `white_label`), price IDR/USD, billing interval (`yearly`, `lifetime`).
2. `orders` — checkout orders, gateway reference, status (`pending`, `paid`, `expired`, `refunded`), amount, customer email/name/WA, coupon support.
3. `licenses` — cryptographically random `license_key` (e.g., `WPAIT-XXXX-XXXX-XXXX-XXXX`), `plan_id`, `user_id`, `max_activations`, `status` (`active`, `expired`, `revoked`), `expires_at`, `meta` JSON.
4. `license_activations` — `license_id`, normalized `domain`, `is_local` (boolean — localhost/staging never consumes quota!), `plugin_version`, `wp_version`, `php_version`, `last_seen_at`, `deactivated_at`.
5. `plugin_releases` — `version`, `zip_path` (private storage), `sha256_checksum`, `changelog_md`, `requires_wp`, `tested_up_to`, `requires_php`, `is_published`.
6. `webhook_logs` — immutable audit log for payment gateway callbacks (idempotency guard).

### Phase 3: Shared License & Signed Update REST API (`/api/v1/*`)
Implement exact JSON endpoints matching `self-hosted-license-client.php`:
1. `POST /api/v1/licenses/activate` — Validate key, check expiry/status, normalize domain, whitelist local/staging domains, enforce `max_activations`, upsert activation row, return signed token + tier + quota.
2. `POST /api/v1/licenses/deactivate` — Soft-deactivate domain activation so customer can migrate their site.
3. `POST /api/v1/licenses/validate` — Daily check returning live status, expiry, tier, and feature flags (`white_label`, `bulk_ai`, etc.).
4. `POST /api/v1/releases/check` — Validate license key + domain via JSON body (never URL query), compare installed version against latest published `plugin_releases` row, and generate a **10-minute `URL::temporarySignedRoute()`** download link for the Pro `.zip`.
5. `GET /api/v1/releases/download/{release}` (`signed` middleware) — Streams the private `.zip` file via `Storage::disk('releases')->download(...)` after verifying signature & license validity.

### Phase 4: Storefront, Midtrans + Manual Bank Transfer & Fulfillment
Read [payment-webhooks-indonesia.md](./references/payment-webhooks-indonesia.md), then implement:
1. Public Landing Page & Pricing Table (`Personal`, `Business`, `Agency`) with clean 1-page checkout form (Name, Email, WhatsApp, Coupon) offering two payment options: **Midtrans (Automatic QRIS/VA/E-Wallet via Snap)** and **Manual Bank Transfer** (selectable bank account + collision-free 3-digit unique code + proof upload).
2. **`MidtransService` & Webhook Controller** (`DB::transaction` + `lockForUpdate()`) verifying Midtrans SHA-512 signature with raw `gross_amount` string via `hash_equals()`, checking exact payable amount, auto-issuing license on `settlement`/`capture`+`accept`, and auto-revoking on `refund`/`chargeback`.
3. **`ManualBankTransferService`:** Validates and stores payment proofs (`jpg`/`png`/`webp`/`pdf`, max 3 MB) strictly in private `storage/app/private/payment-proofs/` and provides idempotent 1-click Admin **Approve** (issues license + queues email) and **Reject** (records reason + emails re-upload link).

### Phase 5: Customer Portal & Admin Panel
1. **Customer Portal (`/dashboard`):**
   - View active licenses, expiry dates, and domain slots (`2 / 5 used`).
   - 1-click **Revoke Domain** (remote deactivation if old site crashed).
   - 1-click **Download Latest Pro `.zip`** (via temporary signed route), check Manual Transfer verification status (with proof re-upload if rejected), & printable Invoice.
   - Renew / Upgrade tier (`Personal -> Business -> Agency` with prorated or upgrade discount).
2. **Admin Panel (`/admin`):**
   - Orders & revenue summary, **Manual Transfer Verification Queue** (authorized private proof preview + 1-click Approve/Reject), Bank Accounts CRUD, License CRUD, Release uploader (imports `dist/<slug>-pro-<ver>.zip` + `release-manifest.json`), and Midtrans Webhook log inspector.

### Phase 6: Automated Verification (Audit Script + Feature Tests)
Run the automated Laravel security & PHP 8.2–8.4+ auditor and full Laravel Feature Tests before sign-off:
```bash
bash .agents/skills/laravel-license-server/scripts/verify-laravel.sh license-server
cd license-server && /Applications/XAMPP/xamppfiles/bin/php artisan test
```
Mandatory test coverage:
- Activation respects `max_activations` (rejects 2nd production domain on `Personal` 1-site plan).
- `localhost`, `127.0.0.1`, `*.local`, `*.test`, `staging.*` activate cleanly **without** consuming production quota.
- Deactivation frees the domain slot immediately.
- Expired license returns `expired` status and blocks `/releases/check` download URL generation.
- Tampered or expired signed download URL returns `403 Forbidden`.
- Duplicate payment webhook delivery is 100% idempotent (never creates duplicate licenses).
- Invalid payment webhook signature returns `403 Forbidden`.
- **Mandatory Plugin-to-Storefront Parity (`AGENTS.md` Rule 0.6):** Whenever features change inside `wordpress/wp-content/plugins/multibasa/`, keep `resources/views/storefront/{home,features,pricing,about}.blade.php`, `lang/id.json`, `lang/en.json`, `PlanSeeder`/`MultilingualContentSeeder`, and `StorefrontNavigationTest` 100% in sync (zero stale counts/limits, zero em-dashes in public keys, exact ID/EN key parity) and verify `MultilingualZeroMissTest`.
