<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Mail\ManualTransferInstructionMail;
use App\Mail\ManualTransferRejectedMail;
use App\Models\License;
use App\Models\Order;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ManualBankTransferService
{
    public function __construct(
        private readonly OrderFulfillmentService $fulfillment,
        private readonly NotificationService $notifications = new NotificationService,
    ) {}

    /**
     * Allocate a collision-free 3-digit unique transfer code (101-999) among currently open manual orders.
     */
    public function generateUniqueCode(int $baseAmountIdr): int
    {
        $usedPayables = Order::query()
            ->where('gateway', Order::GATEWAY_MANUAL_BANK)
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_AWAITING_VERIFICATION])
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->pluck('payable_amount_idr')
            ->all();

        $usedSet = array_flip(array_map('intval', $usedPayables));

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $code = random_int(101, 999);
            if (! isset($usedSet[$baseAmountIdr + $code])) {
                return $code;
            }
        }

        // Deterministic fallback scan across 101..999.
        for ($code = 101; $code <= 999; $code++) {
            if (! isset($usedSet[$baseAmountIdr + $code])) {
                return $code;
            }
        }

        return random_int(101, 999);
    }

    public function sendInstructionEmail(Order $order): void
    {
        $order->loadMissing(['plan', 'bankAccount']);
        Mail::to($order->customer_email)->locale(current_locale())->queue(new ManualTransferInstructionMail($order));
    }

    /**
     * Store customer's payment proof strictly in private `payment_proofs` disk (NEVER in public/).
     */
    public function attachProof(Order $order, UploadedFile $file, bool $allowOverwriteAwaiting = false): Order
    {
        if (! $order->canUploadProof($allowOverwriteAwaiting)) {
            throw new \RuntimeException(__('payment_err.cannot_upload_proof'));
        }

        $ext = strtolower(($file->extension() ?: $file->getClientOriginalExtension()) ?: 'jpg');
        $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true) ? $ext : 'bin';
        $relativeDir = now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$safeExt;

        $storedPath = Storage::disk('payment_proofs')->putFileAs($relativeDir, $file, $filename);
        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException(__('payment_err.save_proof_failed'));
        }

        // Remove previous proof if customer re-uploaded after rejection.
        if ($order->payment_proof_path !== null && $order->payment_proof_path !== '' && $order->payment_proof_path !== $storedPath) {
            Storage::disk('payment_proofs')->delete($order->payment_proof_path);
        }

        $order->update([
            'payment_proof_path' => $storedPath,
            'payment_submitted_at' => now(),
            'status' => Order::STATUS_AWAITING_VERIFICATION,
            'rejection_reason' => null,
        ]);

        $order = $order->refresh();

        $amountFormatted = number_format((int) $order->payable_amount_idr, 0, ',', '.');
        $this->notifications->notifyAdmins(
            'order',
            'warning',
            __('notifications.admin_proof_title'),
            __('notifications.admin_proof_desc', [
                'customer' => $order->customer_name,
                'order' => $order->order_number,
                'amount' => $amountFormatted,
            ]),
            lroute('admin.orders'),
            __('notifications.admin_proof_action'),
            [
                'order_number' => $order->order_number,
                'i18n' => [
                    'title_key' => 'notifications.admin_proof_title',
                    'desc_key' => 'notifications.admin_proof_desc',
                    'desc_params' => [
                        'customer' => $order->customer_name,
                        'order' => $order->order_number,
                        'amount' => $amountFormatted,
                    ],
                    'action_key' => 'notifications.admin_proof_action',
                    'route_name' => 'admin.orders',
                ],
            ]
        );

        return $order;
    }

    /**
     * Admin 1-click approve: delegates to idempotent OrderFulfillmentService inside DB::transaction + lockForUpdate.
     */
    public function approve(Order $order, User $admin): License
    {
        if ($order->status === Order::STATUS_REFUNDED) {
            throw new \RuntimeException(__('payment_err.cannot_approve_refunded'));
        }

        return $this->fulfillment->fulfill($order, 'MANUAL-'.$order->order_number, $admin);
    }

    /**
     * Admin 1-click reject: records reason and emails customer a direct re-upload link.
     */
    public function reject(Order $order, User $admin, string $reason): Order
    {
        if ($order->status === Order::STATUS_PAID) {
            throw new \RuntimeException(__('payment_err.cannot_reject_paid'));
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            $cleanReason = __('payment_err.default_rejection_reason');
        }

        $order->update([
            'status' => Order::STATUS_REJECTED,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'rejection_reason' => $cleanReason,
        ]);

        $order->refresh()->loadMissing(['plan', 'bankAccount', 'user']);
        Mail::to($order->customer_email)->queue(new ManualTransferRejectedMail($order));

        $customer = $order->user ?? User::query()->where('email', strtolower($order->customer_email))->first();
        $this->notifications->notifyUser(
            $customer,
            'order',
            'warning',
            __('notifications.user_proof_rejected_title', ['order' => $order->order_number]),
            $cleanReason,
            lroute('orders.show', ['orderNumber' => $order->order_number]),
            __('notifications.user_reupload_proof_action'),
            [
                'order_number' => $order->order_number,
                'i18n' => [
                    'title_key' => 'notifications.user_proof_rejected_title',
                    'title_params' => ['order' => $order->order_number],
                    'action_key' => 'notifications.user_reupload_proof_action',
                    'route_name' => 'orders.show',
                    'route_params' => ['orderNumber' => $order->order_number],
                ],
            ]
        );

        return $order;
    }
}
