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
            throw new \RuntimeException('Order ini tidak lagi menerima upload bukti transfer.');
        }

        $ext = strtolower(($file->extension() ?: $file->getClientOriginalExtension()) ?: 'jpg');
        $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true) ? $ext : 'bin';
        $relativeDir = now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$safeExt;

        $storedPath = Storage::disk('payment_proofs')->putFileAs($relativeDir, $file, $filename);
        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException('Gagal menyimpan berkas bukti transfer.');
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

        $this->notifications->notifyAdmins(
            'order',
            'warning',
            'Bukti transfer perlu diverifikasi',
            sprintf('%s mengunggah bukti pembayaran untuk %s (Rp %s).', $order->customer_name, $order->order_number, number_format((int) $order->payable_amount_idr, 0, ',', '.')),
            route('admin.orders'),
            'Verifikasi sekarang',
            ['order_number' => $order->order_number]
        );

        return $order;
    }

    /**
     * Admin 1-click approve: delegates to idempotent OrderFulfillmentService inside DB::transaction + lockForUpdate.
     */
    public function approve(Order $order, User $admin): License
    {
        if ($order->status === Order::STATUS_REFUNDED) {
            throw new \RuntimeException('Order yang sudah di-refund tidak dapat disetujui kembali.');
        }

        return $this->fulfillment->fulfill($order, 'MANUAL-'.$order->order_number, $admin);
    }

    /**
     * Admin 1-click reject: records reason and emails customer a direct re-upload link.
     */
    public function reject(Order $order, User $admin, string $reason): Order
    {
        if ($order->status === Order::STATUS_PAID) {
            throw new \RuntimeException('Order yang sudah lunas tidak dapat ditolak.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            $cleanReason = 'Bukti transfer belum sesuai nominal atau belum terbaca jelas. Silakan unggah ulang.';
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
            'Bukti transfer ditolak ('.$order->order_number.')',
            $cleanReason,
            route('orders.show', ['orderNumber' => $order->order_number]),
            'Unggah ulang bukti',
            ['order_number' => $order->order_number]
        );

        return $order;
    }
}
