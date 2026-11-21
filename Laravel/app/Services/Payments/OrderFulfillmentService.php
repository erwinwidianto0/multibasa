<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Mail\LicenseIssuedMail;
use App\Models\Coupon;
use App\Models\License;
use App\Models\Order;
use App\Models\User;
use App\Services\Licensing\LicenseKeyGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class OrderFulfillmentService
{
    public function __construct(
        private readonly LicenseKeyGenerator $keyGenerator,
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
                ->with(['plan', 'license'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status === Order::STATUS_PAID && $lockedOrder->license !== null) {
                return ['license' => $lockedOrder->license, 'issued' => false, 'temp_password' => null];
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

            $existingLicense = License::query()->where('order_id', $lockedOrder->id)->first();
            if ($existingLicense !== null) {
                return ['license' => $existingLicense, 'issued' => false, 'temp_password' => null];
            }

            $plan = $lockedOrder->plan;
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
            $order->refresh()->load('plan');
            Mail::to($order->customer_email)->queue(
                new LicenseIssuedMail($order, $license, $result['temp_password'])
            );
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
    }
}
