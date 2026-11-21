<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Services\Payments\ManualBankTransferService;
use App\Services\Payments\MidtransService;
use App\Services\Payments\OrderFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly OrderFulfillmentService $fulfillment,
        private readonly MidtransService $midtrans,
        private readonly ManualBankTransferService $manualBank,
    ) {}

    public function home(): View
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $latestRelease = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        return view('storefront.home', [
            'plans' => $plans,
            'latestRelease' => $latestRelease,
        ]);
    }

    public function checkout(Plan $plan): View
    {
        if (! $plan->is_active) {
            abort(404);
        }

        $banks = BankAccount::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $midtransReady = (string) config('services.midtrans.server_key', '') !== '';

        return view('storefront.checkout', [
            'plan' => $plan,
            'banks' => $banks,
            'midtransReady' => $midtransReady,
        ]);
    }

    public function placeOrder(Request $request, Plan $plan): RedirectResponse
    {
        if (! $plan->is_active) {
            abort(404);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160'],
            'customer_whatsapp' => ['nullable', 'string', 'max:32'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'gateway' => ['required', 'in:midtrans,manual_bank'],
            'bank_account_id' => ['required_if:gateway,manual_bank', 'nullable', 'integer', 'exists:bank_accounts,id'],
        ]);

        $amountIdr = (int) $plan->price_idr;
        $discountIdr = 0;
        $appliedCoupon = null;

        $couponCode = strtoupper(trim((string) ($validated['coupon_code'] ?? '')));
        if ($couponCode !== '') {
            $coupon = Coupon::query()->where('code', $couponCode)->first();
            if ($coupon === null || ! $coupon->isUsable()) {
                return back()
                    ->withErrors(['coupon_code' => 'Kode kupon tidak valid atau sudah habis.'])
                    ->withInput();
            }
            $discountIdr = $coupon->calculateDiscount($amountIdr);
            $appliedCoupon = $coupon->code;
        }

        $afterDiscount = max(1000, $amountIdr - $discountIdr);
        $gateway = (string) $validated['gateway'];
        $uniqueCode = 0;
        $bankAccountId = null;

        if ($gateway === Order::GATEWAY_MANUAL_BANK) {
            $bank = BankAccount::query()
                ->where('id', (int) $validated['bank_account_id'])
                ->where('is_active', true)
                ->first();

            if ($bank === null) {
                return back()
                    ->withErrors(['bank_account_id' => 'Pilih rekening bank tujuan yang aktif.'])
                    ->withInput();
            }

            $bankAccountId = $bank->id;
            $uniqueCode = $this->manualBank->generateUniqueCode($afterDiscount);
        }

        $payableIdr = $afterDiscount + $uniqueCode;

        $order = Order::query()->create([
            'order_number' => $this->fulfillment->generateOrderNumber(),
            'user_id' => $request->user()?->id,
            'plan_id' => $plan->id,
            'bank_account_id' => $bankAccountId,
            'customer_name' => (string) $validated['customer_name'],
            'customer_email' => strtolower((string) $validated['customer_email']),
            'customer_whatsapp' => isset($validated['customer_whatsapp']) ? (string) $validated['customer_whatsapp'] : null,
            'gateway' => $gateway,
            'amount_idr' => $amountIdr,
            'discount_idr' => $discountIdr,
            'unique_code' => $uniqueCode,
            'payable_amount_idr' => $payableIdr,
            'coupon_code' => $appliedCoupon,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->addHours(24),
        ]);

        if ($gateway === Order::GATEWAY_MIDTRANS) {
            $snap = $this->midtrans->createSnapTransaction($order);
            $flash = $snap['ok']
                ? 'Order dibuat. Silakan selesaikan pembayaran melalui Midtrans.'
                : ($snap['message'] ?? 'Order tercatat. Selesaikan pembayaran atau hubungi admin.');

            return redirect()
                ->route('orders.show', ['orderNumber' => $order->order_number])
                ->with('status', $flash);
        }

        $this->manualBank->sendInstructionEmail($order);

        return redirect()
            ->route('orders.show', ['orderNumber' => $order->order_number])
            ->with('status', 'Order berhasil dibuat. Silakan transfer sesuai nominal persis lalu unggah bukti transfer.');
    }

    public function showOrder(string $orderNumber): View
    {
        $order = Order::query()
            ->with(['plan', 'bankAccount', 'license'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('storefront.order', [
            'order' => $order,
            'midtransClientKey' => (string) config('services.midtrans.client_key', ''),
            'midtransSnapJsUrl' => $this->midtrans->snapJsUrl(),
        ]);
    }

    public function uploadProof(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();

        if (! $order->canUploadProof()) {
            return back()->withErrors(['proof' => 'Order ini tidak lagi menerima upload bukti transfer.']);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ], [
            'proof.mimes' => 'Format bukti transfer harus JPG, PNG, WebP, atau PDF.',
            'proof.max' => 'Ukuran maksimal bukti transfer adalah 3 MB.',
        ]);

        $file = $request->file('proof');
        if ($file === null) {
            return back()->withErrors(['proof' => 'Berkas bukti transfer wajib diunggah.']);
        }

        $this->manualBank->attachProof($order, $file);

        return redirect()
            ->route('orders.show', ['orderNumber' => $order->order_number])
            ->with('status', 'Bukti transfer berhasil diterima dan sedang menunggu verifikasi admin.');
    }
}
