<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\WebhookLog;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Http;

final class MidtransService
{
    public function __construct(
        private readonly OrderFulfillmentService $fulfillment,
        private readonly NotificationService $notifications = new NotificationService,
    ) {}

    public function snapApiBaseUrl(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    public function snapJsUrl(): string
    {
        return $this->snapApiBaseUrl().'/snap/snap.js';
    }

    /**
     * Request a Midtrans Snap token for an order (falls back gracefully when keys are not configured locally).
     *
     * @return array{ok: bool, snap_token: ?string, redirect_url: ?string, message: ?string}
     */
    public function createSnapTransaction(Order $order): array
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        if ($serverKey === '') {
            return [
                'ok' => false,
                'snap_token' => null,
                'redirect_url' => null,
                'message' => 'Kunci Midtrans belum dikonfigurasi di server (.env).',
            ];
        }

        $order->loadMissing('plan');

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->payable_amount_idr,
            ],
            'item_details' => [
                [
                    'id' => (string) ($order->plan?->slug ?? 'multibasa-pro'),
                    'price' => (int) $order->payable_amount_idr,
                    'quantity' => 1,
                    'name' => substr('MultiBasa Pro — '.(string) ($order->plan?->name ?? 'License'), 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => (string) ($order->customer_whatsapp ?? ''),
            ],
            'callbacks' => [
                'finish' => route('orders.show', ['orderNumber' => $order->order_number]),
            ],
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(20)
                ->post($this->snapApiBaseUrl().'/snap/v1/transactions', $payload);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'snap_token' => null,
                'redirect_url' => null,
                'message' => 'Koneksi ke server Midtrans sedang gangguan sementara. Silakan muat ulang halaman order atau gunakan Transfer Manual.',
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'snap_token' => null,
                'redirect_url' => null,
                'message' => 'Gagal menghubungi Midtrans Snap (HTTP '.$response->status().').',
            ];
        }

        $data = $response->json();
        $token = is_array($data) && isset($data['token']) ? (string) $data['token'] : null;
        $redirectUrl = is_array($data) && isset($data['redirect_url']) ? (string) $data['redirect_url'] : null;

        if ($token !== null && $token !== '') {
            $order->update([
                'snap_token' => $token,
                'payment_url' => $redirectUrl,
            ]);
        }

        return [
            'ok' => $token !== null && $token !== '',
            'snap_token' => $token,
            'redirect_url' => $redirectUrl,
            'message' => null,
        ];
    }

    /**
     * Verify Midtrans SHA-512 webhook signature using the EXACT raw `gross_amount` string from Midtrans payload.
     */
    public function verifySignature(string $orderId, string $statusCode, string $rawGrossAmount, string $receivedSignature): bool
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        if ($serverKey === '' || $receivedSignature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$rawGrossAmount.$serverKey);

        return hash_equals($expected, $receivedSignature);
    }

    /**
     * Process an incoming Midtrans server-to-server webhook notification with full audit logging.
     *
     * @param  array<string, mixed>  $payload
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function handleWebhook(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        // CRITICAL: keep exact raw string e.g. "199000.00" — never cast before hashing!
        $rawGrossAmount = (string) ($payload['gross_amount'] ?? '');
        $receivedSig = (string) ($payload['signature_key'] ?? '');
        $transactionId = (string) ($payload['transaction_id'] ?? '');
        $txStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));

        $sigValid = $this->verifySignature($orderId, $statusCode, $rawGrossAmount, $receivedSig);

        $log = WebhookLog::query()->create([
            'gateway' => Order::GATEWAY_MIDTRANS,
            'event_id' => $transactionId !== '' ? $transactionId : $orderId,
            'signature_valid' => $sigValid,
            'payload' => (string) json_encode($payload, JSON_UNESCAPED_SLASHES),
        ]);

        if (! $sigValid) {
            $log->update(['error' => 'Invalid SHA-512 signature.']);
            $sigOrder = $orderId !== '' ? $orderId : '-';
            $this->notifications->notifyAdmins(
                'webhook',
                'warning',
                __('notifications.admin_webhook_sig_title'),
                __('notifications.admin_webhook_sig_desc', ['order' => $sigOrder]),
                lroute('admin.webhooks'),
                __('notifications.admin_webhook_action'),
                [
                    'i18n' => [
                        'title_key' => 'notifications.admin_webhook_sig_title',
                        'desc_key' => 'notifications.admin_webhook_sig_desc',
                        'desc_params' => ['order' => $sigOrder],
                        'action_key' => 'notifications.admin_webhook_action',
                        'route_name' => 'admin.webhooks',
                    ],
                ]
            );

            return [
                'http_status' => 403,
                'body' => ['ok' => false, 'message' => 'Invalid Midtrans signature.'],
            ];
        }

        $order = Order::query()->where('order_number', $orderId)->first();
        if ($order === null) {
            $log->update(['error' => 'Order not found: '.$orderId]);
            $missOrder = $orderId !== '' ? $orderId : '-';
            $this->notifications->notifyAdmins(
                'webhook',
                'warning',
                __('notifications.admin_webhook_missing_title'),
                __('notifications.admin_webhook_missing_desc', ['order' => $missOrder]),
                lroute('admin.webhooks'),
                __('notifications.admin_webhook_action'),
                [
                    'i18n' => [
                        'title_key' => 'notifications.admin_webhook_missing_title',
                        'desc_key' => 'notifications.admin_webhook_missing_desc',
                        'desc_params' => ['order' => $missOrder],
                        'action_key' => 'notifications.admin_webhook_action',
                        'route_name' => 'admin.webhooks',
                    ],
                ]
            );

            return [
                'http_status' => 404,
                'body' => ['ok' => false, 'message' => 'Order not found.'],
            ];
        }

        $receivedAmountInt = (int) round((float) $rawGrossAmount);
        if ($receivedAmountInt !== (int) $order->payable_amount_idr) {
            $log->update([
                'error' => sprintf('Amount mismatch: expected %d, got %d', $order->payable_amount_idr, $receivedAmountInt),
            ]);
            $expectedFmt = number_format((int) $order->payable_amount_idr, 0, ',', '.');
            $receivedFmt = number_format($receivedAmountInt, 0, ',', '.');
            $this->notifications->notifyAdmins(
                'webhook',
                'warning',
                __('notifications.admin_webhook_mismatch_title'),
                __('notifications.admin_webhook_mismatch_desc', [
                    'order' => $orderId,
                    'expected' => $expectedFmt,
                    'received' => $receivedFmt,
                ]),
                lroute('admin.webhooks'),
                __('notifications.admin_webhook_action'),
                [
                    'i18n' => [
                        'title_key' => 'notifications.admin_webhook_mismatch_title',
                        'desc_key' => 'notifications.admin_webhook_mismatch_desc',
                        'desc_params' => ['order' => $orderId, 'expected' => $expectedFmt, 'received' => $receivedFmt],
                        'action_key' => 'notifications.admin_webhook_action',
                        'route_name' => 'admin.webhooks',
                    ],
                ]
            );

            return [
                'http_status' => 422,
                'body' => ['ok' => false, 'message' => 'Payment amount mismatch.'],
            ];
        }

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $license = $this->fulfillment->fulfill($order, $transactionId !== '' ? $transactionId : null);
            $log->update(['processed_at' => now()]);

            return [
                'http_status' => 200,
                'body' => ['ok' => true, 'status' => 'paid', 'license_id' => $license->id],
            ];
        }

        if (in_array($txStatus, ['refund', 'partial_refund', 'chargeback'], true)) {
            $this->fulfillment->revokeForRefund($order);
            $log->update(['processed_at' => now()]);

            return [
                'http_status' => 200,
                'body' => ['ok' => true, 'status' => 'refunded'],
            ];
        }

        if (in_array($txStatus, ['deny', 'cancel', 'expire'], true)) {
            if ($order->status !== Order::STATUS_PAID) {
                $order->update(['status' => Order::STATUS_EXPIRED]);
            }
            $log->update(['processed_at' => now()]);

            return [
                'http_status' => 200,
                'body' => ['ok' => true, 'status' => 'expired'],
            ];
        }

        $log->update(['processed_at' => now()]);

        return [
            'http_status' => 200,
            'body' => ['ok' => true, 'status' => $txStatus !== '' ? $txStatus : 'pending'],
        ];
    }
}
