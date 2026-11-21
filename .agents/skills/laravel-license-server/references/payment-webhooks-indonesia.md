# Payment Engineering Guide: Midtrans (Snap & SHA-512 Webhook) + Manual Bank Transfer

The Laravel storefront (`Laravel/`) supports **two official payment channels** unified behind one idempotent `OrderFulfillmentService`:
1. **Midtrans (Automatic):** Snap checkout supporting QRIS, Virtual Account (BCA, BRI, BNI, Mandiri, Permata), GoPay, ShopeePay, and Cards.
2. **Manual Bank Transfer (Admin Verified):** Direct Indonesian bank transfer with collision-free 3-digit unique code + private payment proof upload + 1-click Admin Approve/Reject.

---

## 1. Midtrans Integration (`App\Services\Payments\MidtransService`)

### Configuration (`config/services.php` — never call `env()` in controllers/services)
```php
'midtrans' => [
    'merchant_id'   => env('MIDTRANS_MERCHANT_ID'),
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'server_key'    => env('MIDTRANS_SERVER_KEY'),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
],
```
- Sandbox Snap URL: `https://app.sandbox.midtrans.com/snap/v1/transactions`
- Production Snap URL: `https://app.midtrans.com/snap/v1/transactions`
- Basic Auth header: `Authorization: Basic base64_encode($serverKey . ':')`

### CRITICAL Midtrans Webhook Signature Gotcha
Midtrans sends `gross_amount` as a decimal string (e.g., `"199000.00"`). **ALWAYS hash the exact raw `gross_amount` string from the JSON payload** — casting it to `int` breaks SHA-512 verification!

```php
$orderId     = (string) $request->input('order_id', '');
$statusCode  = (string) $request->input('status_code', '');
$grossAmount = (string) $request->input('gross_amount', ''); // Keep exact string e.g. "199000.00"
$receivedSig = (string) $request->input('signature_key', '');
$serverKey   = (string) config('services.midtrans.server_key', '');

$expectedSig = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
if (! hash_equals($expectedSig, $receivedSig)) {
    abort(403, 'Invalid Midtrans signature.');
}
```

### Midtrans Transaction Status Mapping
| `transaction_status` | `fraud_status` | Action |
| :--- | :--- | :--- |
| `settlement` | any | Fulfill order (`paid` → issue license + queue email) |
| `capture` | `accept` | Fulfill order (`paid` → issue license + queue email) |
| `capture` | `challenge` | Mark `pending_review` (do not issue license yet) |
| `pending` | any | Keep `pending` |
| `deny` / `cancel` / `expire` | any | Mark `expired` / `cancelled` |
| `refund` / `partial_refund` / `chargeback` | any | Mark `refunded` + **auto-revoke linked license** |

### Exact Amount Validation
Verify `(int) round((float) $grossAmount) === (int) $order->payable_amount_idr` before marking `paid`.

---

## 2. Manual Bank Transfer (`App\Services\Payments\ManualBankTransferService`)

### Flow
1. **Checkout Creation:**
   - Buyer selects **Manual Bank Transfer** and chooses a destination bank from active `bank_accounts` (e.g., BCA, Mandiri, BRI).
   - System assigns a **collision-free 3-digit unique code** (`101`–`999`, unique across all currently `pending` / `awaiting_verification` manual orders) so `payable_amount_idr = amount_idr - discount_idr + unique_code` (or `+ unique_code`).
   - Order starts in status `pending` with 24-hour transfer deadline (`expires_at`).
   - Confirmation page shows: Bank Name, Account Number (with 1-click Copy), Account Holder, Exact Transfer Amount (with highlighted last 3 digits + 1-click Copy), and an **Upload Payment Proof** dropzone.
2. **Payment Proof Upload (Security Hardened):**
   - Accept only validated image/PDF uploads: `mimes:jpg,jpeg,png,webp,pdf|max:3072` (3 MB max).
   - Store files strictly in **private storage** (`Storage::disk('payment_proofs')` → `storage/app/private/payment-proofs/YYYY/MM/<uuid>.<ext>`), **NEVER inside `public/`**!
   - Transition order status from `pending` (or `rejected`) → `awaiting_verification`, set `payment_submitted_at = now()`, and notify Admin.
3. **Admin Verification (`/admin/orders`):**
   - Admin views the proof through an authenticated admin-only controller route (`Storage::disk('payment_proofs')->response(...)` — returns `403` for non-admins).
   - **1-Click Approve:** Runs inside `DB::transaction()` + `Order::whereKey($id)->lockForUpdate()->firstOrFail()`:
     - If already `paid`, exit idempotently without creating a second license.
     - Set `status = 'paid'`, `paid_at = now()`, `verified_by = auth()->id()`, `verified_at = now()`.
     - Call the exact same `OrderFulfillmentService::fulfill($order)` used by Midtrans → generates cryptographic License Key + queues delivery email!
   - **1-Click Reject:** Set `status = 'rejected'`, save `rejection_reason` (e.g., *"Nominal belum sesuai / bukti buram"*), and email customer a direct link to re-upload proof cleanly.

---

## 3. Shared Fulfillment Security Invariants (Both Midtrans & Manual)

1. **Never Trust Client Redirects:** Never activate a license from Midtrans `finish_url` or frontend callback JS. Activate **only** from verified Midtrans webhook OR explicit authenticated Admin approval.
2. **Strict Idempotency (`DB::transaction` + `lockForUpdate()`):** Guarantees duplicate Midtrans webhook retries or double-clicked Admin Approve buttons **never** issue two licenses or send duplicate emails.
3. **Cryptographic License Key Generation:** Use `random_bytes()` with unambiguous alphabet (`ABCDEFGHJKLMNPQRSTUVWXYZ23456789`) → `XXXXX-XXXX-XXXX-XXXX-XXXX`.
4. **Queued Notifications:** Dispatch all emails (and optional WhatsApp notifications) via `ShouldQueue` so Midtrans webhooks respond `200 OK` in `< 300ms`.
