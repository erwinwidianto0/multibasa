<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ContactReplyMail;
use App\Mail\LicenseIssuedMail;
use App\Mail\PluginUpdateNotificationMail;
use App\Mail\TestSmtpMail;
use App\Mail\VerifyEmailAddressMail;
use App\Models\BankAccount;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\FreeInstallation;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\Auth\GoogleOAuthLoginService;
use App\Services\Licensing\LicenseKeyGenerator;
use App\Services\MailConfigService;
use App\Services\NotificationService;
use App\Services\Payments\ManualBankTransferService;
use App\Services\Releases\ReleaseSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPanelController extends Controller
{
    public function __construct(
        private readonly ManualBankTransferService $manualBank,
        private readonly LicenseKeyGenerator $keyGenerator,
        private readonly NotificationService $notifications,
        private readonly ReleaseSyncService $releaseSync,
    ) {}

    public function index(): View
    {
        $totalRevenueIdr = (int) Order::query()->where('status', Order::STATUS_PAID)->sum('payable_amount_idr');
        $paidOrdersCount = Order::query()->where('status', Order::STATUS_PAID)->count();
        $pendingManualCount = Order::query()
            ->where('gateway', Order::GATEWAY_MANUAL_BANK)
            ->where('status', Order::STATUS_AWAITING_VERIFICATION)
            ->count();
        $activeLicensesCount = License::query()
            ->where('status', License::STATUS_ACTIVE)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();
        $activeDomainsCount = LicenseActivation::query()->whereNull('deactivated_at')->count();

        $pendingQueue = Order::query()
            ->with(['plan', 'bankAccount'])
            ->where('gateway', Order::GATEWAY_MANUAL_BANK)
            ->where('status', Order::STATUS_AWAITING_VERIFICATION)
            ->latest('payment_submitted_at')
            ->limit(10)
            ->get();

        $recentOrders = Order::query()
            ->with(['plan', 'bankAccount'])
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.index', [
            'stats' => [
                'revenue_idr' => $totalRevenueIdr,
                'paid_orders' => $paidOrdersCount,
                'pending_manual' => $pendingManualCount,
                'active_licenses' => $activeLicensesCount,
                'active_domains' => $activeDomainsCount,
            ],
            'pendingQueue' => $pendingQueue,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function orders(Request $request): View
    {
        $statusFilter = (string) $request->query('status', '');
        $gatewayFilter = (string) $request->query('gateway', '');

        $query = Order::query()->with(['plan', 'bankAccount', 'license', 'verifier'])->latest();
        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }
        if ($gatewayFilter !== '') {
            $query->where('gateway', $gatewayFilter);
        }

        return view('admin.orders', [
            'orders' => $query->paginate(20)->withQueryString(),
            'statusFilter' => $statusFilter,
            'gatewayFilter' => $gatewayFilter,
        ]);
    }

    /**
     * Stream customer's uploaded transfer proof strictly from private `payment_proofs` disk (Admin only!).
     */
    public function viewProof(Order $order): StreamedResponse
    {
        if ($order->payment_proof_path === null || $order->payment_proof_path === '') {
            abort(404, __('admin_flash.proof_not_uploaded'));
        }

        if (! Storage::disk('payment_proofs')->exists($order->payment_proof_path)) {
            abort(404, __('admin_flash.proof_file_missing'));
        }

        return Storage::disk('payment_proofs')->response($order->payment_proof_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    public function approveOrder(Request $request, Order $order): RedirectResponse
    {
        $admin = $request->user();
        abort_if($admin === null, 403);

        try {
            $license = $this->manualBank->approve($order, $admin);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return back()->with(
            'status',
            __('admin_flash.order_approved', ['order' => $order->order_number, 'key' => $license->license_key])
        );
    }

    public function rejectOrder(Request $request, Order $order): RedirectResponse
    {
        $admin = $request->user();
        abort_if($admin === null, 403);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $this->manualBank->reject($order, $admin, (string) $data['rejection_reason']);

        return back()->with('status', __('admin_flash.order_rejected', ['order' => $order->order_number]));
    }

    public function bankAccounts(): View
    {
        return view('admin.bank-accounts', [
            'accounts' => BankAccount::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function storeBankAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:64'],
            'account_number' => ['required', 'string', 'max:64'],
            'account_holder' => ['required', 'string', 'max:120'],
            'branch' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        BankAccount::query()->create([
            'bank_name' => (string) $data['bank_name'],
            'account_number' => (string) $data['account_number'],
            'account_holder' => (string) $data['account_holder'],
            'branch' => isset($data['branch']) ? (string) $data['branch'] : null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('status', __('admin_flash.bank_added'));
    }

    public function toggleBankAccount(BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->update(['is_active' => ! $bankAccount->is_active]);

        return back()->with('status', __('admin_flash.bank_toggled'));
    }

    public function deleteBankAccount(BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->delete();

        return back()->with('status', __('admin_flash.bank_deleted'));
    }

    public function licenses(Request $request): View
    {
        FreeInstallation::ensureTableExists();

        $activeTab = $request->query('tab') === 'free' ? 'free' : 'pro';
        $proTotalCount = License::query()->count();
        $freeTotalCount = FreeInstallation::query()->count();

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $planFilter = (int) $request->query('plan_id', 0);

        $query = License::query()->with(['user', 'plan', 'activeActivations'])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('license_key', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('email', 'like', '%'.$search.'%')
                            ->orWhere('name', 'like', '%'.$search.'%');
                    })
                    ->orWhereHas('activations', function ($aq) use ($search): void {
                        $aq->whereNull('deactivated_at')
                            ->where('domain', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($statusFilter === 'expired') {
            $query->where(function ($q): void {
                $q->where('status', License::STATUS_EXPIRED)
                    ->orWhere(function ($sq): void {
                        $sq->whereNotNull('expires_at')->where('expires_at', '<=', now());
                    });
            });
        } elseif (in_array($statusFilter, [License::STATUS_ACTIVE, License::STATUS_REVOKED], true)) {
            $query->where('status', $statusFilter);
        }

        if ($planFilter > 0) {
            $query->where('plan_id', $planFilter);
        }

        // Free Installation Telemetry Filters & KPIs (Opt-In + Anonymous /download Counter)
        $freeSearch = trim((string) $request->query('fq', ''));
        $freeStatusFilter = trim((string) $request->query('fstatus', ''));
        $freeEnvFilter = trim((string) $request->query('fenv', ''));
        $freeVersionFilter = trim((string) $request->query('fversion', ''));

        $freeQuery = FreeInstallation::query()->orderByDesc('last_seen_at')->orderByDesc('id');

        if ($freeSearch !== '') {
            $freeQuery->where(function ($q) use ($freeSearch): void {
                $q->where('domain', 'like', '%'.$freeSearch.'%')
                    ->orWhere('plugin_version', 'like', '%'.$freeSearch.'%')
                    ->orWhere('ai_provider', 'like', '%'.$freeSearch.'%');
            });
        }

        if (in_array($freeStatusFilter, [FreeInstallation::STATUS_ACTIVE, FreeInstallation::STATUS_INACTIVE, FreeInstallation::STATUS_UPGRADED], true)) {
            $freeQuery->where('status', $freeStatusFilter);
        }

        if ($freeEnvFilter === 'production') {
            $freeQuery->where('is_local', false);
        } elseif ($freeEnvFilter === 'local') {
            $freeQuery->where('is_local', true);
        }

        if ($freeVersionFilter !== '') {
            $freeQuery->where('plugin_version', $freeVersionFilter);
        }

        $freeKpis = [
            'active_count' => FreeInstallation::query()->where('status', FreeInstallation::STATUS_ACTIVE)->count(),
            'production_count' => FreeInstallation::query()
                ->where('is_local', false)
                ->where('status', '!=', FreeInstallation::STATUS_UPGRADED)
                ->count(),
            'local_count' => FreeInstallation::query()
                ->where('is_local', true)
                ->where('status', '!=', FreeInstallation::STATUS_UPGRADED)
                ->count(),
            'upgraded_count' => FreeInstallation::query()->where('status', FreeInstallation::STATUS_UPGRADED)->count(),
            'downloads_total' => (int) SiteSetting::get('free_downloads_total', '0'),
            'downloads_last_at' => SiteSetting::get('free_downloads_last_at'),
        ];

        $freeVersions = FreeInstallation::query()
            ->select('plugin_version')
            ->distinct()
            ->orderByDesc('plugin_version')
            ->pluck('plugin_version')
            ->filter(fn ($v): bool => is_string($v) && $v !== '')
            ->values();

        return view('admin.licenses', [
            'activeTab' => $activeTab,
            'proTotalCount' => $proTotalCount,
            'freeTotalCount' => $freeTotalCount,
            'licenses' => $query->paginate(20)->withQueryString(),
            'plans' => Plan::query()->orderBy('sort_order')->get(),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'planFilter' => $planFilter,
            'freeInstallations' => $freeQuery->paginate(20, ['*'], 'free_page')->withQueryString(),
            'freeKpis' => $freeKpis,
            'freeVersions' => $freeVersions,
            'freeSearch' => $freeSearch,
            'freeStatusFilter' => $freeStatusFilter,
            'freeEnvFilter' => $freeEnvFilter,
            'freeVersionFilter' => $freeVersionFilter,
        ]);
    }

    public function deleteFreeInstallation(FreeInstallation $freeInstallation): RedirectResponse
    {
        $domain = $freeInstallation->domain;
        $freeInstallation->delete();

        return redirect()
            ->to(lroute('admin.licenses', ['tab' => 'free']))
            ->with('status', __('admin_flash.free_install_deleted', ['domain' => $domain]));
    }

    public function issueLicense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'expires_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $plan = Plan::query()->findOrFail((int) $data['plan_id']);
        $email = strtolower((string) $data['customer_email']);

        $tempPassword = null;
        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            $tempPassword = Str::password(12, true, true, false, false);
            $user = User::query()->create([
                'name' => (string) $data['customer_name'],
                'email' => $email,
                'password' => Hash::make($tempPassword),
            ]);
        }

        $defaultDays = $plan->isLifetime() ? 0 : 365;
        $days = array_key_exists('expires_days', $data) && $data['expires_days'] !== null && $data['expires_days'] !== ''
            ? (int) $data['expires_days']
            : $defaultDays;
        $license = License::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'license_key' => $this->keyGenerator->generate('MLBS'),
            'status' => License::STATUS_ACTIVE,
            'max_activations' => (int) $plan->max_activations,
            'expires_at' => $days > 0 ? now()->addDays($days) : null,
            'notes' => isset($data['notes']) ? (string) $data['notes'] : __('admin_flash.manual_license_note'),
        ]);

        // Create a zero-amount complimentary order record & queue LicenseIssuedMail so customer receives key + portal credentials.
        $compOrder = Order::query()->create([
            'order_number' => 'MB-MANUAL-'.strtoupper(Str::random(8)),
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'gateway' => Order::GATEWAY_MANUAL_BANK,
            'amount_idr' => 0,
            'discount_idr' => 0,
            'unique_code' => 0,
            'payable_amount_idr' => 0,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
            'verified_by' => $request->user()?->id,
            'verified_at' => now(),
        ]);
        $license->update(['order_id' => $compOrder->id]);
        $compOrder->load('plan');
        Mail::to($user->email)->queue(new LicenseIssuedMail($compOrder, $license, $tempPassword));

        return back()->with('status', __('admin_flash.license_issued', ['key' => $license->license_key]));
    }

    public function updateLicenseStatus(Request $request, License $license): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,expired,revoked'],
        ]);

        $license->update(['status' => (string) $data['status']]);

        return back()->with('status', __('admin_flash.license_status_updated', ['key' => $license->license_key, 'status' => $license->status]));
    }

    public function updateLicense(Request $request, License $license): RedirectResponse
    {
        $data = $request->validate([
            'max_activations' => ['required', 'integer', 'min:0', 'max:9999'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $expiresAt = isset($data['expires_at']) && trim((string) $data['expires_at']) !== ''
            ? \Illuminate\Support\Carbon::parse((string) $data['expires_at'])->endOfDay()
            : null;

        $newStatus = $license->status;
        if ($newStatus === License::STATUS_EXPIRED && ($expiresAt === null || $expiresAt->isFuture())) {
            $newStatus = License::STATUS_ACTIVE;
        }

        $license->update([
            'max_activations' => (int) $data['max_activations'],
            'expires_at' => $expiresAt,
            'status' => $newStatus,
        ]);

        return back()->with('status', __('admin_flash.license_quota_updated', ['key' => $license->license_key]));
    }

    public function revokeActivation(LicenseActivation $activation): RedirectResponse
    {
        $activation->update(['deactivated_at' => now()]);

        return back()->with('status', __('admin_flash.activation_revoked', ['domain' => $activation->domain]));
    }

    public function releases(): View
    {
        $this->releaseSync->syncFromMonorepoDist();

        $releases = PluginRelease::query()
            ->get()
            ->sort(static function (PluginRelease $a, PluginRelease $b): int {
                $cmp = version_compare($b->version, $a->version);
                if ($cmp !== 0) {
                    return $cmp;
                }

                return ($b->created_at?->getTimestamp() ?? 0) <=> ($a->created_at?->getTimestamp() ?? 0);
            })
            ->values();

        return view('admin.releases', [
            'releases' => $releases,
            'defaultSlug' => (string) config('services.multibasa.plugin_slug', 'multibasa-pro'),
        ]);
    }

    public function uploadRelease(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plugin_slug' => ['nullable', 'string', 'max:64'],
            'version' => ['nullable', 'string', 'max:32'],
            'requires_wp' => ['nullable', 'string', 'max:16'],
            'tested_up_to' => ['nullable', 'string', 'max:16'],
            'requires_php' => ['nullable', 'string', 'max:16'],
            'changelog_html' => ['required', 'string'],
            'zip_file' => ['required', 'file', 'mimes:zip', 'max:25600'],
            'manifest_file' => ['nullable', 'file', 'mimes:json,txt', 'max:512'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $manifest = [];
        if ($request->hasFile('manifest_file')) {
            $rawManifest = (string) file_get_contents((string) $request->file('manifest_file')?->getRealPath());
            $decoded = json_decode($rawManifest, true);
            if (is_array($decoded)) {
                $manifest = $decoded;
            }
        }

        $slug = (string) (($data['plugin_slug'] ?? null) ?: ($manifest['plugin_slug'] ?? config('services.multibasa.plugin_slug', 'multibasa-pro')));
        $version = (string) (($data['version'] ?? null) ?: ($manifest['version'] ?? ''));

        if ($version === '') {
            return back()->withErrors(['version' => 'Isi nomor versi atau unggah release-manifest.json yang valid.'])->withInput();
        }

        $zip = $request->file('zip_file');
        if ($zip === null) {
            return back()->withErrors(['zip_file' => 'Berkas Pro .zip wajib diunggah.']);
        }

        $sha256 = (string) hash_file('sha256', (string) $zip->getRealPath());
        $safeSlug = preg_replace('/[^a-z0-9_-]/i', '', $slug) ?: 'multibasa-pro';
        $safeVer = preg_replace('/[^0-9A-Za-z._-]/', '', $version) ?: '1.0.0';
        $targetFile = $safeSlug.'-'.$safeVer.'.zip';

        // Store strictly in private `releases` disk (storage/app/private/releases/) — NEVER in public/!
        try {
            $storedPath = Storage::disk('releases')->putFileAs($safeSlug, $zip, $targetFile);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'zip_file' => 'Gagal menulis ke penyimpanan privat releases/: periksa izin folder storage/app/private/releases/.',
            ])->withInput();
        }
        if (! is_string($storedPath) || $storedPath === '') {
            return back()->withErrors(['zip_file' => 'Gagal menyimpan arsip .zip ke penyimpanan privat.']);
        }

        $publish = $request->boolean('is_published', true);

        $releaseModel = PluginRelease::query()->updateOrCreate(
            ['plugin_slug' => $safeSlug, 'version' => $safeVer],
            [
                'zip_path' => $storedPath,
                'sha256' => $sha256,
                'requires_wp' => (string) (($data['requires_wp'] ?? null) ?: ($manifest['requires_wp'] ?? '6.4')),
                'tested_up_to' => (string) (($data['tested_up_to'] ?? null) ?: ($manifest['tested_up_to'] ?? '7.2')),
                'requires_php' => (string) (($data['requires_php'] ?? null) ?: ($manifest['requires_php'] ?? '8.0')),
                'changelog_html' => (string) $data['changelog_html'],
                'is_published' => $publish,
                'published_at' => $publish ? now() : null,
            ]
        );

        $notifiedMsg = '';
        if ($request->boolean('notify_users') && $publish) {
            MailConfigService::apply();
            $portalUrl = route('portal.licenses');
            $sent = 0;
            $users = User::query()->whereNotNull('email')->get();
            @set_time_limit(0);
            foreach ($users as $u) {
                try {
                    Mail::to($u->email)->send(new PluginUpdateNotificationMail($u->name, $releaseModel, $portalUrl));
                    $sent++;
                } catch (\Throwable $e) {
                    Log::error('Gagal broadcast notifikasi rilis: ' . $e->getMessage(), ['user' => $u->email]);
                }
            }
            $releaseModel->update([
                'notified_at' => now(),
                'notified_count' => $sent,
            ]);
            $notifiedMsg = __('admin_flash.release_notify_suffix', ['count' => $sent]);
        }

        return back()->with('status', __('admin_flash.release_saved', [
            'slug' => $safeSlug,
            'version' => $safeVer,
            'hash' => substr($sha256, 0, 12),
            'notified' => $notifiedMsg,
        ]));
    }

    public function notifyRelease(Request $request, PluginRelease $release): RedirectResponse
    {
        if (! $release->is_published) {
            return back()->withErrors(['notify' => __('admin_flash.release_only_published')]);
        }

        $target = (string) $request->input('target', 'all');
        $query = User::query()->whereNotNull('email');
        if ($target === 'licensed') {
            $query->whereHas('licenses', fn($q) => $q->whereIn('status', [License::STATUS_ACTIVE, License::STATUS_EXPIRED]));
        }
        $users = $query->get();

        if ($users->isEmpty()) {
            return back()->withErrors(['notify' => __('admin_flash.release_no_targets')]);
        }

        MailConfigService::apply();
        $portalUrl = lroute('portal.licenses');
        $sentCount = 0;
        $failedCount = 0;

        @set_time_limit(0);

        foreach ($users as $user) {
            try {
                Mail::to($user->email)->send(
                    new PluginUpdateNotificationMail($user->name, $release, $portalUrl)
                );
                $sentCount++;
            } catch (\Throwable $e) {
                $failedCount++;
                Log::error('Gagal mengirim notifikasi rilis v' . $release->version . ' ke ' . $user->email . ': ' . $e->getMessage(), [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'release_id' => $release->id,
                    'exception' => $e,
                ]);
            }

            $this->notifications->notifyUser(
                $user,
                'release',
                'info',
                __('notifications.user_release_title', ['version' => $release->version]),
                __('notifications.user_release_desc'),
                $portalUrl,
                __('notifications.user_release_action'),
                [
                    'release_id' => $release->id,
                    'version' => $release->version,
                    'i18n' => [
                        'title_key' => 'notifications.user_release_title',
                        'title_params' => ['version' => $release->version],
                        'desc_key' => 'notifications.user_release_desc',
                        'action_key' => 'notifications.user_release_action',
                        'route_name' => 'portal.licenses',
                    ],
                ]
            );
        }

        $release->update([
            'notified_at' => now(),
            'notified_count' => (int) $release->notified_count + $sentCount,
        ]);

        $msg = __('admin_flash.release_broadcast_sent', ['version' => $release->version, 'sent' => $sentCount]);
        if ($failedCount > 0) {
            $msg .= __('admin_flash.release_broadcast_failed_suffix', ['failed' => $failedCount]);
        }

        return back()->with('status', $msg);
    }

    public function toggleRelease(PluginRelease $release): RedirectResponse
    {
        $next = ! $release->is_published;
        $release->update([
            'is_published' => $next,
            'published_at' => $next ? ($release->published_at ?? now()) : null,
        ]);

        return back()->with('status', __('admin_flash.release_toggled', [
            'version' => $release->version,
            'state' => $next ? 'Published' : 'Draft',
        ]));
    }

    public function deleteRelease(PluginRelease $release): RedirectResponse
    {
        if ($release->zip_path !== '' && Storage::disk('releases')->exists($release->zip_path)) {
            Storage::disk('releases')->delete($release->zip_path);
        }
        $ver = $release->version;
        $release->delete();

        return back()->with('status', __('admin_flash.release_deleted', ['version' => $ver]));
    }

    public function coupons(): View
    {
        return view('admin.coupons', [
            'coupons' => Coupon::query()->latest()->get(),
        ]);
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $maxValRule = $request->input('discount_type') === 'percent' ? ['max:100'] : [];

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => array_merge(['required', 'integer', 'min:1'], $maxValRule),
            'max_uses' => ['nullable', 'integer', 'min:0'],
            'expires_at' => ['nullable', 'date'],
        ]);

        Coupon::query()->create([
            'code' => strtoupper(trim((string) $data['code'])),
            'discount_type' => (string) $data['discount_type'],
            'discount_value' => (int) $data['discount_value'],
            'max_uses' => (int) ($data['max_uses'] ?? 0),
            'expires_at' => isset($data['expires_at']) && $data['expires_at'] !== '' ? $data['expires_at'] : null,
            'is_active' => true,
        ]);

        return back()->with('status', __('admin_flash.coupon_created'));
    }

    public function toggleCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('status', __('admin_flash.coupon_toggled', ['code' => $coupon->code]));
    }

    public function deleteCoupon(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        return back()->with('status', __('admin_flash.coupon_deleted', ['code' => $code]));
    }

    public function webhooks(): View
    {
        return view('admin.webhooks', [
            'logs' => WebhookLog::query()->latest()->paginate(25),
        ]);
    }

    public function seoSettings(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = SiteSetting::allCached();

        return view('admin.seo', [
            'settings' => $settings,
        ]);
    }

    public function updateSeoSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'robots_indexing' => ['nullable', 'string', 'max:50'],
            'canonical_base_url' => ['nullable', 'string', 'max:255'],
            'og_image_url' => ['nullable', 'string', 'max:500'],
            'custom_head_code' => ['nullable', 'string'],
            'custom_body_open_code' => ['nullable', 'string'],
            'custom_footer_code' => ['nullable', 'string'],
        ]);

        $keys = [
            'meta_title',
            'meta_description',
            'meta_keywords',
            'robots_indexing',
            'canonical_base_url',
            'og_image_url',
            'custom_head_code',
            'custom_body_open_code',
            'custom_footer_code',
        ];

        foreach ($keys as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            if ($val !== null && $val !== '' && in_array($key, ['canonical_base_url', 'og_image_url'], true)) {
                $val = app(\App\Services\Seo\SeoSettingsService::class)->normalizeCanonicalUrlScheme($val);
            }
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        return redirect()->to(lroute('admin.seo'))->with('status', __('admin_flash.seo_saved'));
    }

    public function smtpSettings(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = SiteSetting::allCached();

        return view('admin.settings.smtp', [
            'settings' => $settings,
            'resolvedContactRecipient' => MailConfigService::resolveAdminRecipient($settings),
        ]);
    }

    public function updateSmtpSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mail_mailer' => ['required', 'string', 'in:smtp,sendmail,log'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_encryption' => ['nullable', 'string', 'in:tls,ssl,none'],
            'mail_from_address' => ['nullable', 'string', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'contact_recipient_email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $keys = [
            'mail_mailer',
            'mail_host',
            'mail_port',
            'mail_username',
            'mail_encryption',
            'mail_from_address',
            'mail_from_name',
            'contact_recipient_email',
        ];

        foreach ($keys as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            if ($key === 'contact_recipient_email' && $val !== null && $val !== '') {
                $val = strtolower($val);
            }
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        // Only update password if a new value was entered (prevent wiping existing password)
        if (!empty($data['mail_password'])) {
            SiteSetting::set('mail_password', (string) $data['mail_password']);
        }

        MailConfigService::apply();

        return redirect()->to(lroute('admin.smtp'))->with('status', __('admin_flash.smtp_saved'));
    }

    public function testSmtpSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        $testEmail = strtolower(trim((string) $data['test_email']));

        try {
            MailConfigService::apply();
            Mail::to($testEmail)->send(new TestSmtpMail($testEmail, now()->format('d M Y H:i:s T')));

            return redirect()->to(lroute('admin.smtp'))->with('status', __('admin_flash.smtp_test_sent', ['email' => $testEmail]));
        } catch (\Throwable $e) {
            return redirect()->to(lroute('admin.smtp'))->withErrors([
                'test_email' => __('admin_flash.smtp_test_failed', ['error' => $e->getMessage()]),
            ])->withInput();
        }
    }

    public function cacheSettings(): View
    {
        $status = [
            'config_cached' => app()->configurationIsCached(),
            'routes_cached' => app()->routesAreCached(),
            'events_cached' => app()->eventsAreCached(),
            'site_settings_count' => count(SiteSetting::allCached()),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ];

        return view('admin.settings.cache', [
            'status' => $status,
        ]);
    }

    public function clearCache(Request $request): RedirectResponse
    {
        $type = (string) $request->input('type', 'all');

        try {
            $messages = [];

            if ($type === 'all' || $type === 'optimize') {
                Artisan::call('optimize:clear');
                SiteSetting::flushCache();
                MailConfigService::apply();
                $messages[] = __('admin_flash.cache_optimize_cleared');
            } elseif ($type === 'app') {
                Artisan::call('cache:clear');
                SiteSetting::flushCache();
                $messages[] = __('admin_flash.cache_app_cleared');
            } elseif ($type === 'views') {
                Artisan::call('view:clear');
                $messages[] = __('admin_flash.cache_views_cleared');
            } elseif ($type === 'routes') {
                Artisan::call('route:clear');
                $messages[] = __('admin_flash.cache_routes_cleared');
            } elseif ($type === 'config') {
                Artisan::call('config:clear');
                MailConfigService::apply();
                $messages[] = __('admin_flash.cache_config_cleared');
            }

            // Remove hot file if leftover in development
            $hotFile = public_path('hot');
            if (file_exists($hotFile)) {
                @unlink($hotFile);
            }

            return redirect()->to(lroute('admin.cache'))->with('status', implode(' ', $messages));
        } catch (\Throwable $e) {
            return redirect()->to(lroute('admin.cache'))->withErrors([
                'cache' => __('admin_flash.cache_clear_failed', ['error' => $e->getMessage()]),
            ]);
        }
    }

    public function users(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $role = trim((string) $request->input('role', ''));

        $query = User::query()
            ->withCount(['licenses', 'orders'])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('whatsapp', 'like', "%{$search}%");
            });
        }

        if ($role === 'admin') {
            $query->where('is_admin', true);
        } elseif ($role === 'customer') {
            $query->where('is_admin', false);
        }

        $users = $query->paginate(15)->withQueryString();

        $stats = [
            'total_users' => User::count(),
            'admin_users' => User::where('is_admin', true)->count(),
            'licensed_users' => User::has('licenses')->count(),
            'new_this_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        $googleAuth = app(GoogleOAuthLoginService::class);
        $googleAuth->ensureUsersColumnsReady();
        $currentAdmin = auth()->user();

        return view('admin.users.index', [
            'users' => $users,
            'stats' => $stats,
            'search' => $search,
            'role' => $role,
            'googleLogin' => $googleAuth->getPublicConfig(),
            'hasSeoGoogleCreds' => $googleAuth->hasSeoCredentials(),
            'googleRedirectUri' => route('auth.google.callback'),
            'currentAdminUser' => $currentAdmin !== null ? ($currentAdmin->fresh() ?? $currentAdmin) : null,
        ]);
    }

    public function saveGoogleLoginConfig(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'clear_client_secret' => ['nullable', 'boolean'],
        ]);

        app(GoogleOAuthLoginService::class)->saveConfig([
            'enabled' => $request->boolean('enabled'),
            'client_id' => $data['client_id'] ?? '',
            'client_secret' => $data['client_secret'] ?? '',
            'clear_client_secret' => $request->boolean('clear_client_secret'),
        ]);

        return redirect()->to(lroute('admin.users'))->with('status', __('admin_users.google_flash_saved'));
    }

    public function importSeoGoogleCredentials(): RedirectResponse
    {
        $ok = app(GoogleOAuthLoginService::class)->importFromSeoSettings();
        if (! $ok) {
            return redirect()
                ->to(lroute('admin.users'))
                ->withErrors(['google' => __('admin_users.google_import_seo_missing')]);
        }

        return redirect()
            ->to(lroute('admin.users'))
            ->with('status', __('admin_users.google_import_seo_done'));
    }

    public function connectMyGoogle(Request $request, GoogleOAuthLoginService $googleAuth): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null || ! $user->is_admin, 403);

        $googleAuth->ensureUsersColumnsReady();

        if (! $googleAuth->isReady()) {
            return redirect()->to(lroute('admin.users'))->withErrors([
                'google' => __('auth.google_not_configured'),
            ]);
        }

        try {
            $state = bin2hex(random_bytes(24));
            $request->session()->put('auth_google_oauth_state', $state);
            $request->session()->put('auth_google_locale', current_locale());
            $request->session()->put('auth_google_mode', 'admin_link');
            $request->session()->put('auth_google_link_user_id', (int) $user->id);

            $url = $googleAuth->buildAuthorizationUrl(route('auth.google.callback'), $state);

            return redirect()->away($url);
        } catch (\Throwable $e) {
            return redirect()->to(lroute('admin.users'))->withErrors([
                'google' => $e->getMessage(),
            ]);
        }
    }

    public function disconnectMyGoogle(Request $request, GoogleOAuthLoginService $googleAuth): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null || ! $user->is_admin, 403);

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

        return redirect()->to(lroute('admin.users'))->with('status', __('admin_users.my_google_disconnected'));
    }

    public function disconnectUserGoogle(Request $request, User $user, GoogleOAuthLoginService $googleAuth): RedirectResponse
    {
        $admin = $request->user();
        abort_if($admin === null || ! $admin->is_admin, 403);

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

        return redirect()->to(lroute('admin.users.edit', $user))
            ->with('status', __('admin_users.user_google_disconnected', ['name' => $user->name]));
    }

    public function createUser(): View
    {
        return view('admin.users.create');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->create([
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'whatsapp' => !empty($data['whatsapp']) ? trim((string) $data['whatsapp']) : null,
            'password' => Hash::make((string) $data['password']),
        ]);

        if ($request->boolean('is_admin', false)) {
            $user->is_admin = true;
            $user->save();
        }

        return redirect()->to(lroute('admin.users'))->with('status', __('admin_flash.user_created', ['name' => $user->name]));
    }

    public function editUser(User $user, GoogleOAuthLoginService $googleAuth): View
    {
        $googleAuth->ensureUsersColumnsReady();
        $user->load(['licenses.plan', 'orders.plan']);

        return view('admin.users.edit', [
            'user' => $user->fresh() ?? $user,
            'googleLoginReady' => $googleAuth->isReady(),
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        $user->name = trim((string) $data['name']);
        $user->email = strtolower(trim((string) $data['email']));
        $user->whatsapp = !empty($data['whatsapp']) ? trim((string) $data['whatsapp']) : null;

        if (!empty($data['password'])) {
            $user->password = Hash::make((string) $data['password']);
        }

        // Anti-Self-Demotion: Admin cannot revoke their own admin rights
        if ($user->id === auth()->id()) {
            $user->is_admin = true;
        } else {
            $user->is_admin = $request->boolean('is_admin', false);
        }

        $user->save();

        return redirect()->to(lroute('admin.users.edit', $user))->with('status', __('admin_flash.user_updated', ['name' => $user->name]));
    }

    public function deleteUser(Request $request, User $user): RedirectResponse
    {
        // Anti-Self-Deletion: Admin cannot delete their own account
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => __('admin_flash.user_delete_self')]);
        }

        // Safeguard: Check if user has active licenses
        $activeLicensesCount = $user->licenses()
            ->where('status', License::STATUS_ACTIVE)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();

        if ($activeLicensesCount > 0) {
            return back()->withErrors([
                'user' => __('admin_flash.user_delete_has_licenses', [
                    'name' => $user->name,
                    'count' => $activeLicensesCount,
                ]),
            ]);
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->to(lroute('admin.users'))->with('status', __('admin_flash.user_deleted', ['name' => $userName]));
    }

    public function verifyUserEmail(Request $request, User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('status', __('admin_flash.user_email_already_verified_prev', ['email' => $user->email]));
        }

        $user->markEmailAsVerified();

        return back()->with('status', __('admin_flash.user_email_verified_manual', ['email' => $user->email]));
    }

    public function sendUserVerification(Request $request, User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('status', __('admin_flash.user_email_already_verified', ['email' => $user->email]));
        }

        try {
            MailConfigService::apply();

            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                [
                    'id' => $user->getKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                ]
            );
            Mail::to($user->email)->send(new VerifyEmailAddressMail($user->name, $verificationUrl));

            return back()->with('status', __('admin_flash.user_verification_sent', ['email' => $user->email]));
        } catch (\Throwable $e) {
            Log::error('Admin gagal mengirim email verifikasi ke ' . $user->email . ': ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e,
            ]);

            return back()->withErrors([
                'user' => __('admin_flash.user_verification_failed', [
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]),
            ]);
        }
    }

    public function messages(Request $request): View
    {
        ContactMessage::ensureTableExists();
        SiteSetting::autoMigrateIfMissing();

        $statusFilter = trim((string) $request->query('status', 'all'));
        if ($statusFilter !== 'all' && ! in_array($statusFilter, ContactMessage::STATUSES, true)) {
            $statusFilter = 'all';
        }

        $categoryFilter = trim((string) $request->query('category', 'all'));
        if ($categoryFilter !== 'all' && ! in_array($categoryFilter, ContactMessage::CATEGORIES, true)) {
            $categoryFilter = 'all';
        }

        $searchQuery = trim((string) $request->query('q', ''));

        $query = ContactMessage::query()->with('user')->latest();

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }
        if ($categoryFilter !== 'all') {
            $query->where('category', $categoryFilter);
        }
        if ($searchQuery !== '') {
            $like = '%' . addcslashes($searchQuery, '%_\\') . '%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('message', 'like', $like);
            });
        }

        $messages = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => ContactMessage::query()->count(),
            'unread' => ContactMessage::query()->where('status', ContactMessage::STATUS_UNREAD)->count(),
            'read' => ContactMessage::query()->where('status', ContactMessage::STATUS_READ)->count(),
            'replied' => ContactMessage::query()->where('status', ContactMessage::STATUS_REPLIED)->count(),
            'archived' => ContactMessage::query()->where('status', ContactMessage::STATUS_ARCHIVED)->count(),
            'failed_smtp' => ContactMessage::query()->where('mail_sent', false)->count(),
        ];

        return view('admin.messages.index', [
            'messages' => $messages,
            'stats' => $stats,
            'statusFilter' => $statusFilter,
            'categoryFilter' => $categoryFilter,
            'searchQuery' => $searchQuery,
            'resolvedContactRecipient' => MailConfigService::resolveAdminRecipient(),
        ]);
    }

    public function showMessage(ContactMessage $contactMessage): View
    {
        ContactMessage::ensureTableExists();

        if ($contactMessage->status === ContactMessage::STATUS_UNREAD) {
            $contactMessage->forceFill([
                'status' => ContactMessage::STATUS_READ,
                'read_at' => $contactMessage->read_at ?? now(),
            ])->save();
        }

        $contactMessage->load(['user', 'repliedByUser']);

        return view('admin.messages.show', [
            'contactMessage' => $contactMessage,
            'resolvedContactRecipient' => MailConfigService::resolveAdminRecipient(),
        ]);
    }

    public function updateMessageStatus(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', ContactMessage::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $newStatus = (string) $data['status'];
        $notes = trim((string) ($data['admin_notes'] ?? ''));

        $readAt = $contactMessage->read_at;
        if ($newStatus === ContactMessage::STATUS_UNREAD) {
            $readAt = null;
        } elseif ($readAt === null) {
            $readAt = now();
        }

        $contactMessage->forceFill([
            'status' => $newStatus,
            'admin_notes' => $notes !== '' ? $notes : null,
            'read_at' => $readAt,
        ])->save();

        return redirect()
            ->to(lroute('admin.messages.show', ['contactMessage' => $contactMessage->id]))
            ->with('status', __('admin_flash.contact_status_updated'));
    }

    public function replyMessage(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $data = $request->validate([
            'reply_body' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        $replyBody = trim((string) $data['reply_body']);

        try {
            MailConfigService::apply();
            $replyTo = MailConfigService::resolveAdminRecipient();
            $senderName = (string) config('mail.from.name', 'MultiBasa');
            $targetLocale = in_array($contactMessage->locale, config('locales.supported', ['en', 'id']), true)
                ? $contactMessage->locale
                : locale_manager()->defaultLocale();

            Mail::to($contactMessage->email)
                ->locale($targetLocale)
                ->send(new ContactReplyMail($contactMessage, $replyBody, $replyTo, $senderName));

            $contactMessage->forceFill([
                'status' => ContactMessage::STATUS_REPLIED,
                'reply_body' => $replyBody,
                'replied_by' => $request->user()?->id,
                'replied_at' => now(),
                'read_at' => $contactMessage->read_at ?? now(),
            ])->save();

            return redirect()
                ->to(lroute('admin.messages.show', ['contactMessage' => $contactMessage->id]))
                ->with('status', __('admin_flash.contact_reply_sent', ['email' => $contactMessage->email]));
        } catch (\Throwable $e) {
            Log::error('Admin gagal mengirim balasan kontak #' . $contactMessage->id . ': ' . $e->getMessage(), [
                'contact_message_id' => $contactMessage->id,
                'email' => $contactMessage->email,
            ]);

            return back()
                ->withErrors(['reply_body' => __('admin_flash.contact_reply_failed', ['error' => $e->getMessage()])])
                ->withInput();
        }
    }

    public function deleteMessage(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();

        return redirect()
            ->to(lroute('admin.messages'))
            ->with('status', __('admin_flash.contact_deleted'));
    }
}
