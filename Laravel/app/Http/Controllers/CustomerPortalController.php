<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Coupon;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Services\Auth\GoogleOAuthLoginService;
use App\Services\NotificationService;
use App\Services\Payments\ManualBankTransferService;
use App\Services\Payments\MidtransService;
use App\Services\Payments\OrderFulfillmentService;
use App\Services\Releases\ReleaseSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function __construct(
        private readonly OrderFulfillmentService $fulfillment,
        private readonly MidtransService $midtrans,
        private readonly ManualBankTransferService $manualBank,
        private readonly ReleaseSyncService $releaseSync,
        private readonly NotificationService $notifications,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $this->releaseSync->syncFromMonorepoDist();
        Plan::ensureTranslationsReady();

        $licenses = License::query()
            ->with(array_merge(['activeActivations'], Plan::translationRelations('plan')))
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $orders = Order::query()
            ->with(array_merge(['bankAccount'], Plan::translationRelations('plan')))
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->orWhere('customer_email', strtolower($user->email));
            })
            ->latest()
            ->get();

        $userLicenseIds = $licenses->pluck('id');
        $activations = LicenseActivation::query()
            ->whereIn('license_id', $userLicenseIds)
            ->whereNull('deactivated_at')
            ->with(Plan::translationRelations('license.plan'))
            ->latest('activated_at')
            ->get();

        $latestRelease = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        $plans = Plan::query()->where('is_active', true)->with(Plan::translationRelations())->orderBy('sort_order')->get();
        $waSupport = preg_replace('/\D+/', '', (string) config('services.multibasa.whatsapp_support', '')) ?? '';

        return view('portal.dashboard', [
            'user' => $user,
            'licenses' => $licenses,
            'orders' => $orders,
            'activations' => $activations,
            'latestRelease' => $latestRelease,
            'plans' => $plans,
            'whatsappSupport' => $waSupport,
        ]);
    }

    public function licenses(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $this->releaseSync->syncFromMonorepoDist();
        Plan::ensureTranslationsReady();

        $licenses = License::query()
            ->with(array_merge(['activeActivations'], Plan::translationRelations('plan')))
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $latestRelease = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        $plans = Plan::query()->where('is_active', true)->with(Plan::translationRelations())->orderBy('sort_order')->get();
        $waSupport = preg_replace('/\D+/', '', (string) config('services.multibasa.whatsapp_support', '')) ?? '';

        return view('portal.licenses', [
            'user' => $user,
            'licenses' => $licenses,
            'latestRelease' => $latestRelease,
            'plans' => $plans,
            'whatsappSupport' => $waSupport,
        ]);
    }

    public function domains(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $licenses = License::query()
            ->with(['plan', 'activeActivations'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $userLicenseIds = $licenses->pluck('id');
        $activations = LicenseActivation::query()
            ->whereIn('license_id', $userLicenseIds)
            ->whereNull('deactivated_at')
            ->with(['license.plan'])
            ->latest('activated_at')
            ->get();

        $waSupport = preg_replace('/\D+/', '', (string) config('services.multibasa.whatsapp_support', '')) ?? '';

        return view('portal.domains', [
            'user' => $user,
            'licenses' => $licenses,
            'activations' => $activations,
            'whatsappSupport' => $waSupport,
        ]);
    }

    public function orders(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $orders = Order::query()
            ->with(['plan', 'bankAccount', 'license', 'targetLicense'])
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->orWhere('customer_email', strtolower($user->email));
            })
            ->latest()
            ->paginate(15);

        $waSupport = preg_replace('/\D+/', '', (string) config('services.multibasa.whatsapp_support', '')) ?? '';

        return view('portal.orders', [
            'user' => $user,
            'orders' => $orders,
            'whatsappSupport' => $waSupport,
        ]);
    }

    public function security(Request $request, GoogleOAuthLoginService $googleAuth): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $googleAuth->ensureUsersColumnsReady();
        $waSupport = preg_replace('/\D+/', '', (string) config('services.multibasa.whatsapp_support', '')) ?? '';

        return view('portal.security', [
            'user' => $user->fresh() ?? $user,
            'whatsappSupport' => $waSupport,
            'googleLoginReady' => $googleAuth->isReady(),
        ]);
    }

    public function connectGoogle(Request $request, GoogleOAuthLoginService $googleAuth): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $googleAuth->ensureUsersColumnsReady();

        if (! $googleAuth->isReady()) {
            return redirect()->to(lroute('portal.profile'))->withErrors([
                'google' => __('auth.google_not_configured'),
            ]);
        }

        try {
            $state = bin2hex(random_bytes(24));
            $request->session()->put('auth_google_oauth_state', $state);
            $request->session()->put('auth_google_locale', current_locale());
            $request->session()->put('auth_google_mode', 'link');
            $request->session()->put('auth_google_link_user_id', (int) $user->id);

            $url = $googleAuth->buildAuthorizationUrl(route('auth.google.callback'), $state);

            return redirect()->away($url);
        } catch (\Throwable $e) {
            return redirect()->to(lroute('portal.profile'))->withErrors([
                'google' => $e->getMessage(),
            ]);
        }
    }

    public function disconnectGoogle(Request $request, GoogleOAuthLoginService $googleAuth): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $googleAuth->ensureUsersColumnsReady();

        $hasGoogleId = Schema::hasColumn('users', 'google_id');
        $hasGoogleEmail = Schema::hasColumn('users', 'google_email');

        if ($hasGoogleId) {
            $user->google_id = null;
        }
        if ($hasGoogleEmail) {
            $user->google_email = null;
        }
        if ($hasGoogleId || $hasGoogleEmail) {
            $user->save();
        }

        return redirect()->to(lroute('portal.profile'))->with('status', __('portal.google_disconnected_success'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'whatsapp' => ['nullable', 'string', 'max:32'],
        ]);

        $user->name = trim((string) $data['name']);
        $user->email = strtolower(trim((string) $data['email']));
        $user->whatsapp = !empty($data['whatsapp']) ? trim((string) $data['whatsapp']) : null;
        $user->save();

        return back()->with('status', __('portal.profile_updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check((string) $data['current_password'], (string) $user->password)) {
            return back()->withErrors(['current_password' => __('portal.current_password_mismatch')]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return back()->with('status', __('portal.password_updated'));
    }

    public function showRenewLicense(Request $request, License $license): View
    {
        $user = $request->user();
        if ($user === null || ((int) $license->user_id !== (int) $user->id && ! $user->is_admin)) {
            abort(403);
        }
        abort_if($license->isRevoked(), 403, __('portal.revoked_cannot_renew'));

        if (Plan::ensureTranslationsReady()) {
            $license->loadMissing('plan.translations');
        }
        $plan = $license->plan ?? Plan::query()->where('is_active', true)->orderBy('sort_order')->firstOrFail();
        abort_if($license->expires_at === null || $plan->isLifetime(), 422, __('portal.lifetime_no_renewal'));

        return $this->renderLicenseCheckout($license, $plan, Order::TYPE_RENEWAL, (int) $plan->price_idr, 0);
    }

    public function showUpgradeLicense(Request $request, License $license, Plan $plan): View
    {
        $user = $request->user();
        if ($user === null || ((int) $license->user_id !== (int) $user->id && ! $user->is_admin)) {
            abort(403);
        }
        abort_if(! $plan->is_active || $license->isRevoked(), 403);

        if (Plan::ensureTranslationsReady()) {
            $license->loadMissing('plan.translations');
        }
        $currentPlan = $license->plan;
        if ($currentPlan !== null && (int) $plan->price_idr <= (int) $currentPlan->price_idr) {
            abort(422, __('portal.upgrade_higher_plan'));
        }

        [$upgradeBaseIdr, $creditIdr] = $this->calculateUpgradePricing($license, $plan);

        return $this->renderLicenseCheckout($license, $plan, Order::TYPE_UPGRADE, $upgradeBaseIdr, $creditIdr);
    }

    public function placeLicenseActionOrder(Request $request, License $license): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ((int) $license->user_id !== (int) $user->id && ! $user->is_admin)) {
            abort(403);
        }
        abort_if($license->isRevoked(), 403);

        $validated = $request->validate([
            'action_type' => ['required', 'in:renewal,upgrade'],
            'plan_slug' => ['required', 'string', 'exists:plans,slug'],
            'customer_whatsapp' => ['nullable', 'string', 'max:32'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'gateway' => ['required', 'in:midtrans,manual_bank'],
            'bank_account_id' => ['required_if:gateway,manual_bank', 'nullable', 'integer', 'exists:bank_accounts,id'],
        ]);

        $actionType = (string) $validated['action_type'];
        $plan = Plan::query()->where('slug', (string) $validated['plan_slug'])->where('is_active', true)->firstOrFail();
        $license->loadMissing('plan');

        if ($actionType === Order::TYPE_UPGRADE) {
            if ($license->plan !== null && (int) $plan->price_idr <= (int) $license->plan->price_idr) {
                return back()->withErrors(['plan_slug' => __('portal.upgrade_higher_plan')]);
            }
            [$amountIdr] = $this->calculateUpgradePricing($license, $plan);
        } else {
            $plan = $license->plan ?? $plan;
            if ($license->expires_at === null || $plan->isLifetime()) {
                return back()->withErrors(['license' => __('portal.lifetime_no_renewal')]);
            }
            $amountIdr = (int) $plan->price_idr;
        }

        $discountIdr = 0;
        $appliedCoupon = null;
        $couponCode = strtoupper(trim((string) ($validated['coupon_code'] ?? '')));
        if ($couponCode !== '') {
            $coupon = Coupon::query()->where('code', $couponCode)->first();
            if ($coupon === null || ! $coupon->isUsable()) {
                return back()->withErrors(['coupon_code' => __('checkout.coupon_invalid')])->withInput();
            }
            $discountIdr = $coupon->calculateDiscount($amountIdr);
            $appliedCoupon = $coupon->code;
        }

        $gateway = (string) $validated['gateway'];
        $minPayable = $gateway === Order::GATEWAY_MIDTRANS ? 10000 : 1000;
        $afterDiscount = max($minPayable, $amountIdr - $discountIdr);
        $discountIdr = max(0, $amountIdr - $afterDiscount);
        $uniqueCode = 0;
        $bankAccountId = null;

        if ($gateway === Order::GATEWAY_MANUAL_BANK) {
            $bank = BankAccount::query()
                ->where('id', (int) $validated['bank_account_id'])
                ->where('is_active', true)
                ->first();
            if ($bank === null) {
                return back()->withErrors(['bank_account_id' => __('checkout.bank_invalid')])->withInput();
            }
            $bankAccountId = $bank->id;
            $uniqueCode = $this->manualBank->generateUniqueCode($afterDiscount);
        }

        $order = Order::query()->create([
            'order_number' => $this->fulfillment->generateOrderNumber(),
            'order_type' => $actionType,
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'target_license_id' => $license->id,
            'bank_account_id' => $bankAccountId,
            'customer_name' => $user->name,
            'customer_email' => strtolower($user->email),
            'customer_whatsapp' => isset($validated['customer_whatsapp']) ? (string) $validated['customer_whatsapp'] : $user->whatsapp,
            'gateway' => $gateway,
            'amount_idr' => $amountIdr,
            'discount_idr' => $discountIdr,
            'unique_code' => $uniqueCode,
            'payable_amount_idr' => $afterDiscount + $uniqueCode,
            'coupon_code' => $appliedCoupon,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->addHours(24),
        ]);

        $request->session()->push('checkout_order_numbers', $order->order_number);

        $actionKey = $actionType === Order::TYPE_UPGRADE
            ? 'notifications.order_type_upgrade'
            : 'notifications.order_type_renewal';
        $amountFormatted = number_format((int) $order->payable_amount_idr, 0, ',', '.');
        $this->notifications->notifyAdmins(
            'order',
            'info',
            __('notifications.admin_action_order_title', ['action' => __($actionKey), 'order' => $order->order_number]),
            __('notifications.admin_action_order_desc', [
                'customer' => $user->name,
                'plan' => $plan->name,
                'amount' => $amountFormatted,
            ]),
            lroute('admin.orders'),
            __('notifications.admin_view_order'),
            [
                'order_number' => $order->order_number,
                'order_type' => $actionType,
                'i18n' => [
                    'title_key' => 'notifications.admin_action_order_title',
                    'title_params' => ['action' => ['key' => $actionKey], 'order' => $order->order_number],
                    'desc_key' => 'notifications.admin_action_order_desc',
                    'desc_params' => ['customer' => $user->name, 'plan' => $plan->name, 'amount' => $amountFormatted],
                    'action_key' => 'notifications.admin_view_order',
                    'route_name' => 'admin.orders',
                ],
            ]
        );

        if ($gateway === Order::GATEWAY_MIDTRANS) {
            $this->midtrans->createSnapTransaction($order);

            return redirect()
                ->to(lroute('orders.show', ['orderNumber' => $order->order_number]))
                ->with('status', __('portal.order_created_midtrans', ['key' => $license->license_key]));
        }

        $this->manualBank->sendInstructionEmail($order);

        return redirect()
            ->to(lroute('orders.show', ['orderNumber' => $order->order_number]))
            ->with('status', __('portal.order_created_manual'));
    }

    public function revokeActivation(Request $request, LicenseActivation $activation): RedirectResponse
    {
        $user = $request->user();
        $activation->loadMissing('license');

        if ($user === null || $activation->license === null || ((int) $activation->license->user_id !== (int) $user->id && ! $user->is_admin)) {
            abort(403);
        }

        $activation->update(['deactivated_at' => now()]);

        return back()->with('status', __('portal.domain_revoked', ['domain' => $activation->domain]));
    }

    public function downloadRelease(Request $request, License $license): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ((int) $license->user_id !== (int) $user->id && ! $user->is_admin)) {
            abort(403);
        }

        if (! $license->isUsable()) {
            return back()->withErrors(['license' => __('portal.license_inactive_expired')]);
        }

        $this->releaseSync->syncFromMonorepoDist();

        $release = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        if ($release === null) {
            return back()->withErrors(['license' => __('portal.release_unavailable')]);
        }

        $signedUrl = URL::temporarySignedRoute(
            'api.releases.download',
            now()->addMinutes(10),
            ['release' => $release->id, 'lid' => $license->id]
        );

        return redirect()->away($signedUrl);
    }

    public function invoice(Request $request, Order $order): View
    {
        $user = $request->user();
        $ownsOrder = $user !== null && (
            $user->is_admin
            || ($order->user_id !== null && (int) $order->user_id === (int) $user->id)
            || strtolower($order->customer_email) === strtolower($user->email)
        );

        if (! $ownsOrder) {
            abort(403);
        }

        $order->load(['plan', 'bankAccount', 'license', 'targetLicense']);

        return view('portal.invoice', ['order' => $order]);
    }

    /**
     * Calculate prorated remaining-days credit when upgrading to a higher tier.
     *
     * @return array{0: int, 1: int} [upgradeBaseIdr, proratedCreditIdr]
     */
    private function calculateUpgradePricing(License $license, Plan $targetPlan): array
    {
        $currentPrice = (int) ($license->plan?->price_idr ?? 0);
        $targetPrice = (int) $targetPlan->price_idr;
        $creditIdr = 0;

        if ($currentPrice > 0 && $license->expires_at !== null && $license->expires_at->isFuture()) {
            $daysLeft = max(0, (int) now()->diffInDays($license->expires_at, false));
            $ratio = min(1.0, $daysLeft / 365.0);
            $creditIdr = (int) round($currentPrice * $ratio);
        }

        $payableBase = max(25000, $targetPrice - $creditIdr);
        $actualCredit = max(0, $targetPrice - $payableBase);

        return [$payableBase, $actualCredit];
    }

    private function renderLicenseCheckout(License $license, Plan $plan, string $actionType, int $baseIdr, int $creditIdr): View
    {
        $banks = BankAccount::query()->where('is_active', true)->orderBy('sort_order')->get();
        $midtransReady = (string) config('services.midtrans.server_key', '') !== '';

        return view('storefront.checkout', [
            'plan' => $plan,
            'banks' => $banks,
            'midtransReady' => $midtransReady,
            'targetLicense' => $license,
            'actionType' => $actionType,
            'overridePriceIdr' => $baseIdr,
            'proratedCreditIdr' => $creditIdr,
        ]);
    }
}
