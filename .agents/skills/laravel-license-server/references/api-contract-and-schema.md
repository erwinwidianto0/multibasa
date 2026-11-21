# Shared Monorepo API Contract & Laravel Database Schema

Both `plugin/src/Pro/` (WordPress) and `license-server/` (Laravel) **must** follow this exact contract so activation, domain quotas, and Pro `.zip` auto-updates stay 100% synchronized.

---

## 1. Domain Normalization & Local/Staging Whitelist

Both server and client normalize site URLs before matching:
1. Lowercase scheme & host; strip `http://`, `https://`, leading `www.`, path, and trailing slash (e.g., `https://www.TokoSaya.id/shop/` → `tokosaya.id`).
2. Mark `is_local = true` (does **NOT** count against `max_activations`) when host matches:
   - `localhost`, `127.0.0.1`, `::1`
   - Suffixes: `.local`, `.test`, `.localhost`, `.dev`, `.invalid`, `.example`
   - Prefixes: `staging.`, `dev.`, `test.`, `sandbox.`, `beta.`

---

## 2. REST API Endpoints (`/api/v1/*`)

All requests send `Accept: application/json` and `Content-Type: application/json`.

### A. `POST /api/v1/licenses/activate`
**Request:**
```json
{
  "license_key": "WPAIT-A9K2-M4P7-X8Q1-Z3W5",
  "domain": "tokosaya.id",
  "plugin_slug": "ai-lingua-wp",
  "plugin_version": "1.0.0",
  "wp_version": "6.8",
  "php_version": "8.2.4"
}
```

**Response `200 OK`:**
```json
{
  "ok": true,
  "status": "active",
  "plan": "business",
  "features": {
    "unlimited_languages": true,
    "bulk_ai": true,
    "woocommerce": true,
    "elementor": true,
    "seo_meta": true,
    "po_mo_ai": true,
    "white_label": false
  },
  "activations_used": 1,
  "max_activations": 5,
  "is_local": false,
  "expires_at": "2027-11-21T23:59:59Z",
  "checked_at": 1795276800,
  "signature": "<hmac-sha256-or-ed25519-hex>"
}
```

**Error Codes:**
- `404` `{ "ok": false, "code": "invalid_key", "message": "License key not found." }`
- `403` `{ "ok": false, "code": "license_expired", "message": "License has expired." }`
- `403` `{ "ok": false, "code": "license_revoked", "message": "License has been revoked." }`
- `409` `{ "ok": false, "code": "activation_limit_reached", "message": "Domain activation limit reached (1/1). Deactivate an old domain first." }`
- `429` Too Many Requests (rate limited).

### B. `POST /api/v1/licenses/deactivate`
**Request:** `{ "license_key": "...", "domain": "tokosaya.id", "plugin_slug": "ai-lingua-wp" }`
**Response `200 OK`:** `{ "ok": true, "status": "deactivated", "activations_used": 0, "max_activations": 5 }`

### C. `POST /api/v1/licenses/validate`
**Request:** `{ "license_key": "...", "domain": "tokosaya.id", "plugin_slug": "ai-lingua-wp", "plugin_version": "1.0.0" }`
**Response `200 OK`:** Same payload shape as `/activate` (updates `last_seen_at` and versions).

### D. `POST /api/v1/releases/check` (WordPress Pro Auto-Updater)
*(Uses `POST` so `license_key` is never leaked in HTTP access logs or query strings!)*

**Request:**
```json
{
  "license_key": "WPAIT-A9K2-M4P7-X8Q1-Z3W5",
  "domain": "tokosaya.id",
  "plugin_slug": "ai-lingua-wp",
  "current_version": "1.0.0"
}
```

**Response `200 OK`:**
```json
{
  "ok": true,
  "slug": "ai-lingua-wp",
  "new_version": "1.1.0",
  "requires": "6.4",
  "tested": "6.8",
  "requires_php": "8.0",
  "last_updated": "2026-12-01 10:00:00",
  "download_url": "https://license.example.com/api/v1/releases/download/2?expires=...&signature=...",
  "sha256": "<64-char-hex>",
  "sections": {
    "description": "AI WordPress Translator Pro",
    "changelog": "<h4>1.1.0</h4><ul><li>Added new feature</li></ul>"
  }
}
```
> If the license is expired/invalid, omit `download_url` (`""`) so WordPress shows that a new version exists while instructing the user to renew before downloading.

---

## 3. Laravel Database Schema Summary

1. **`plans`**: `id`, `slug` (unique: `personal`, `business`, `agency`), `name`, `price_idr` (unsignedBigInteger), `price_usd` (unsignedInteger cents), `billing_cycle` (`yearly` | `lifetime`), `max_activations` (unsignedInteger, `0` = unlimited), `features` (json), `is_active` (boolean), timestamps.
2. **`bank_accounts`**: `id`, `bank_name` (e.g., `BCA`, `Mandiri`, `BRI`), `account_number` (string 64), `account_holder` (string 120), `branch` (nullable), `is_active` (boolean default true), `sort_order` (unsignedSmallInteger default 0), timestamps.
3. **`orders`**: `id`, `order_number` (unique), `user_id` (nullable FK), `plan_id` (FK), `bank_account_id` (nullable FK for manual transfer), `customer_name`, `customer_email`, `customer_whatsapp` (nullable), `gateway` (`midtrans` | `manual_bank`), `gateway_reference` (nullable unique — Midtrans transaction_id), `snap_token` (nullable — Midtrans Snap token), `amount_idr` (unsignedBigInteger), `discount_idr` (unsignedBigInteger default 0), `unique_code` (unsignedSmallInteger default 0 — 3-digit unique transfer code for manual bank), `payable_amount_idr` (unsignedBigInteger — final exact amount customer pays), `coupon_code` (nullable), `status` (`pending` | `awaiting_verification` | `paid` | `rejected` | `expired` | `refunded`), `payment_proof_path` (nullable — relative path on private `payment_proofs` disk), `payment_submitted_at` (timestamp nullable), `verified_by` (nullable FK to `users`), `verified_at` (timestamp nullable), `rejection_reason` (text nullable), `paid_at` (timestamp nullable), `expires_at` (timestamp nullable), `payment_url` (nullable), timestamps.
4. **`licenses`**: `id`, `order_id` (nullable FK), `user_id` (FK), `plan_id` (FK), `license_key` (string 64 unique), `status` (`active` | `expired` | `revoked`), `max_activations` (unsignedInteger), `expires_at` (timestamp nullable — `null` for lifetime), `notes` (text nullable), timestamps.
5. **`license_activations`**: `id`, `license_id` (FK cascade), `domain` (string 191), `is_local` (boolean default false), `plugin_slug` (string 64), `plugin_version` (string 32), `wp_version` (string 32 nullable), `php_version` (string 32 nullable), `activated_at` (timestamp), `last_seen_at` (timestamp nullable), `deactivated_at` (timestamp nullable), unique(`license_id`, `domain`, `plugin_slug`).
6. **`plugin_releases`**: `id`, `plugin_slug` (string 64), `version` (string 32), `zip_path` (string 255 — relative to private disk), `sha256` (char 64), `requires_wp` (string 16), `tested_up_to` (string 16), `requires_php` (string 16), `changelog_html` (longText), `is_published` (boolean default false), `published_at` (timestamp nullable), unique(`plugin_slug`, `version`), timestamps.
7. **`webhook_logs`**: `id`, `gateway` (string 32), `event_id` (string 191 nullable), `signature_valid` (boolean), `payload` (longText), `processed_at` (timestamp nullable), `error` (text nullable), timestamps.
