<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Mail\LicenseIssuedMail;
use App\Models\Coupon;
use App\Models\License;
use App\Models\Order;
use App\Models\User;
use App\Services\Licensing\LicenseKeyGenerator;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class OrderFulfillmentService
{
    public function __construct(
        private readonly LicenseKeyGenerator $keyGenerator,
        private readonly NotificationService $notifications = new NotificationService,
    ) {}

    public function generateOrderNumber(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'MB-'.now()->format('Ymd').'-'.strtoupper(Str::random(10));
            if (! Order::query()->where('order_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'MB-'.now()->format('YmdHis').'-'.strtoupper(Str::random(10));
    }

    /**
     * Idempotently mark an order paid and issue exactly one License Key (inside DB::transaction + lockForUpdate).
     */
    public function fulfill(
        Order $order,
        ?string $gatewayReference = null,
        ?User $verifiedBy = null,
    ): License {
        $result = DB::transaction(function () use ($order, $gatewayReference, $verifiedBy): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['plan', 'license', 'targetLicense'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status === Order::STATUS_PAID && ($lockedOrder->license !== null || $lockedOrder->targetLicense !== null)) {
                return [
                    'license' => $lockedOrder->license ?? $lockedOrder->targetLicense,
                    'issued' => false,
                    'temp_password' => null,
                ];
            }

            $tempPassword = null;
            $user = $lockedOrder->user_id !== null
                ? User::query()->find($lockedOrder->user_id)
                : User::query()->where('email', strtolower($lockedOrder->customer_email))->first();

            if ($user === null) {
                $tempPassword = Str::password(12, true, true, false, false);
                $user = User::query()->create([
                    'name' => $lockedOrder->customer_name,
                    'email' => strtolower($lockedOrder->customer_email),
                    'whatsapp' => $lockedOrder->customer_whatsapp,
                    'password' => Hash::make($tempPassword),
                ]);
            } elseif ($lockedOrder->customer_whatsapp !== null && $user->whatsapp === null) {
                $user->update(['whatsapp' => $lockedOrder->customer_whatsapp]);
            }

            $update = [
                'user_id' => $user->id,
                'status' => Order::STATUS_PAID,
                'paid_at' => $lockedOrder->paid_at ?? now(),
                'rejection_reason' => null,
            ];

            if ($gatewayReference !== null && $gatewayReference !== '') {
                $update['gateway_reference'] = $gatewayReference;
            }
            if ($verifiedBy !== null) {
                $update['verified_by'] = $verifiedBy->id;
                $update['verified_at'] = now();
            }

            $lockedOrder->update($update);

            if ($lockedOrder->coupon_code !== null && $lockedOrder->coupon_code !== '') {
                $lockedCoupon = Coupon::query()
                    ->where('code', $lockedOrder->coupon_code)
                    ->lockForUpdate()
                    ->first();
                if ($lockedCoupon !== null) {
                    $lockedCoupon->increment('used_count');
                }
            }

            $plan = $lockedOrder->plan;

            // In-place Renewal (+1 Year) or Tier Upgrade on an existing License (preserves license_key & active WP domains!)
            if (in_array($lockedOrder->order_type, [Order::TYPE_RENEWAL, Order::TYPE_UPGRADE], true) && $lockedOrder->target_license_id !== null) {
                /** @var ?License $targetLicense */
                $targetLicense = License::query()
                    ->whereKey($lockedOrder->target_license_id)
                    ->lockForUpdate()
                    ->first();

                if ($targetLicense !== null) {
                    if ($lockedOrder->order_type === Order::TYPE_RENEWAL) {
                        $baseDate = ($targetLicense->expires_at !== null && $targetLicense->expires_at->isFuture())
                            ? $targetLicense->expires_at->copy()
                            : now();
                        $newExpires = ($plan !== null && $plan->isLifetime())
                            ? null
                            : $baseDate->addYear();

                        $targetLicense->update([
                            'status' => License::STATUS_ACTIVE,
                            'expires_at' => $newExpires,
                        ]);
                    } else {
                        $upgradedExpires = ($plan !== null && $plan->isLifetime())
                            ? null
                            : (($targetLicense->expires_at !== null && $targetLicense->expires_at->isPast())
                                ? now()->addYear()
                                : $targetLicense->expires_at);

                        $targetLicense->update([
                            'plan_id' => $lockedOrder->plan_id,
                            'max_activations' => (int) ($plan?->max_activations ?? 1),
                            'status' => License::STATUS_ACTIVE,
                            'expires_at' => $upgradedExpires,
                        ]);
                    }

                    return ['license' => $targetLicense->fresh(), 'issued' => true, 'temp_password' => $tempPassword];
                }
            }

            $existingLicense = License::query()->where('order_id', $lockedOrder->id)->first();
            if ($existingLicense !== null) {
                return ['license' => $existingLicense, 'issued' => false, 'temp_password' => null];
            }

            $expiresAt = $plan !== null && $plan->billing_cycle === 'lifetime'
                ? null
                : now()->addYear();

            $license = License::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $user->id,
                'plan_id' => $lockedOrder->plan_id,
                'license_key' => $this->keyGenerator->generate('MLBS'),
                'status' => License::STATUS_ACTIVE,
                'max_activations' => (int) ($plan?->max_activations ?? 1),
                'expires_at' => $expiresAt,
            ]);

            return ['license' => $license, 'issued' => true, 'temp_password' => $tempPassword];
        });

        /** @var License $license */
        $license = $result['license'];
        if ($result['issued']) {
            $order->refresh()->load(['plan', 'user']);
            Mail::to($order->customer_email)->queue(
                new LicenseIssuedMail($order, $license, $result['temp_password'])
            );

            $customer = $order->user ?? User::query()->find($license->user_id);
            $this->notifications->notifyUser(
                $customer,
                'license',
                'success',
                'Lisensi Pro aktif ('.$order->order_number.')',
                sprintf('Pembayaran paket %s terkonfirmasi. Kunci lisensi %s siap digunakan.', $order->plan?->name ?? 'MultiBasa Pro', $license->license_key),
                route('portal.licenses'),
                'Buka lisensi',
                ['order_number' => $order->order_number, 'license_id' => $license->id]
            );

            if ($verifiedBy === null) {
                $this->notifications->notifyAdmins(
                    'order',
                    'success',
                    'Pembayaran Midtrans lunas',
                    sprintf('%s · %s (%s) · Rp %s berhasil diterbitkan otomatis.', $order->customer_name, $order->order_number, $order->plan?->name ?? 'Pro', number_format((int) $order->payable_amount_idr, 0, ',', '.')),
                    route('admin.orders'),
                    'Lihat order',
                    ['order_number' => $order->order_number]
                );
            }

            $waWebhook = trim((string) config('services.multibasa.whatsapp_webhook_url', ''));
            if ($waWebhook !== '' && $order->customer_whatsapp !== null && $order->customer_whatsapp !== '') {
                try {
                    Http::timeout(8)->post($waWebhook, [
                        'phone' => $order->customer_whatsapp,
                        'order_number' => $order->order_number,
                        'order_type' => $order->order_type ?? Order::TYPE_NEW,
                        'plan' => $order->plan?->name,
                        'license_key' => $license->license_key,
                    ]);
                } catch (\Throwable) {
                    // Non-blocking optional WhatsApp webhook notification.
                }
            }
        }

        return $license;
    }

    /**
     * Mark order refunded and automatically revoke any linked license (chargeback/refund protection).
     */
    public function revokeForRefund(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $lockedOrder->update(['status' => Order::STATUS_REFUNDED]);

            License::query()
                ->where('order_id', $lockedOrder->id)
                ->update([
                    'status' => License::STATUS_REVOKED,
                    'notes' => 'Auto-revoked due to payment refund/chargeback.',
                ]);
        });

        $order->refresh()->load('user');
        $this->notifications->notifyAdmins(
            'order',
            'warning',
            'Refund / chargeback '.$order->order_number,
            'Lisensi terkait telah dicabut secara otomatis.',
            route('admin.orders'),
            'Lihat order',
            ['order_number' => $order->order_number]
        );
        $this->notifications->notifyUser(
            $order->user,
            'license',
            'warning',
            'Order '.$order->order_number.' direfund',
            'Lisensi terkait telah dinonaktifkan karena pengembalian dana.',
            route('portal.orders'),
            'Lihat riwayat',
            ['order_number' => $order->order_number]
        );
    }
}
