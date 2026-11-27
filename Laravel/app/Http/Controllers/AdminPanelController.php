<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\LicenseIssuedMail;
use App\Mail\PluginUpdateNotificationMail;
use App\Mail\TestSmtpMail;
use App\Mail\VerifyEmailAddressMail;
use App\Models\BankAccount;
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
use App\Services\Licensing\LicenseKeyGenerator;
use App\Services\MailConfigService;
use App\Services\NotificationService;
use App\Services\Payments\ManualBankTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
            abort(404, 'Bukti transfer belum diunggah.');
        }

        if (! Storage::disk('payment_proofs')->exists($order->payment_proof_path)) {
            abort(404, 'Berkas bukti transfer tidak ditemukan.');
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
            'Order '.$order->order_number.' disetujui. License Key '.$license->license_key.' diterbitkan & email dikirim.'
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

        return back()->with('status', 'Order '.$order->order_number.' ditolak dan notifikasi unggah ulang telah dikirim.');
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

        return back()->with('status', 'Rekening bank berhasil ditambahkan.');
    }

    public function toggleBankAccount(BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->update(['is_active' => ! $bankAccount->is_active]);

        return back()->with('status', 'Status rekening bank diperbarui.');
    }

    public function deleteBankAccount(BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->delete();

        return back()->with('status', 'Rekening bank dihapus.');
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
            ->route('admin.licenses', ['tab' => 'free'])
            ->with('status', 'Record instalasi gratis '.$domain.' dihapus permanen.');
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
            'notes' => isset($data['notes']) ? (string) $data['notes'] : 'Diterbitkan manual oleh admin.',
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

        return back()->with('status', 'Lisensi manual diterbitkan & dikirim ke email pemilik: '.$license->license_key);
    }

    public function updateLicenseStatus(Request $request, License $license): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,expired,revoked'],
        ]);

        $license->update(['status' => (string) $data['status']]);

        return back()->with('status', 'Status lisensi '.$license->license_key.' diubah ke '.$license->status.'.');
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

        return back()->with('status', 'Kuota & masa berlaku lisensi '.$license->license_key.' berhasil diperbarui.');
    }

    public function revokeActivation(LicenseActivation $activation): RedirectResponse
    {
        $activation->update(['deactivated_at' => now()]);

        return back()->with('status', 'Aktivasi domain '.$activation->domain.' berhasil dilepas oleh admin.');
    }

    public function releases(): View
    {
        return view('admin.releases', [
            'releases' => PluginRelease::query()->latest()->get(),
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
                'tested_up_to' => (string) (($data['tested_up_to'] ?? null) ?: ($manifest['tested_up_to'] ?? '6.8')),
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
            $notifiedMsg = ' Notifikasi email pembaruan berhasil dikirim ke ' . $sent . ' pengguna.';
        }

        return back()->with('status', 'Rilis '.$safeSlug.' v'.$safeVer.' disimpan di penyimpanan privat (SHA-256: '.substr($sha256, 0, 12).'...).' . $notifiedMsg);
    }

    public function notifyRelease(Request $request, PluginRelease $release): RedirectResponse
    {
        if (! $release->is_published) {
            return back()->withErrors(['notify' => 'Hanya rilis yang berstatus Published yang dapat disiarkan ke klien.']);
        }

        $target = (string) $request->input('target', 'all');
        $query = User::query()->whereNotNull('email');
        if ($target === 'licensed') {
            $query->whereHas('licenses', fn($q) => $q->whereIn('status', [License::STATUS_ACTIVE, License::STATUS_EXPIRED]));
        }
        $users = $query->get();

        if ($users->isEmpty()) {
            return back()->withErrors(['notify' => 'Tidak ditemukan pengguna pada target penerima yang dipilih.']);
        }

        MailConfigService::apply();
        $portalUrl = route('portal.licenses');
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
                'Pembaruan MultiBasa Pro v'.$release->version,
                'Rilis terbaru tersedia untuk diunduh atau diperbarui 1-klik dari WP Admin.',
                $portalUrl,
                'Unduh rilis',
                ['release_id' => $release->id, 'version' => $release->version]
            );
        }

        $release->update([
            'notified_at' => now(),
            'notified_count' => (int) $release->notified_count + $sentCount,
        ]);

        $msg = "Email notifikasi pembaruan MultiBasa Pro v{$release->version} berhasil disiarkan ke {$sentCount} pengguna/klien.";
        if ($failedCount > 0) {
            $msg .= " ({$failedCount} email gagal terkirim, periksa log).";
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

        return back()->with('status', 'Status rilis v'.$release->version.' diubah ke '.($next ? 'Published' : 'Draft').'.');
    }

    public function deleteRelease(PluginRelease $release): RedirectResponse
    {
        if ($release->zip_path !== '' && Storage::disk('releases')->exists($release->zip_path)) {
            Storage::disk('releases')->delete($release->zip_path);
        }
        $ver = $release->version;
        $release->delete();

        return back()->with('status', 'Arsip rilis v'.$ver.' berhasil dihapus.');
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

        return back()->with('status', 'Kupon promo berhasil dibuat.');
    }

    public function toggleCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('status', 'Status kupon '.$coupon->code.' diperbarui.');
    }

    public function deleteCoupon(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        return back()->with('status', 'Kupon promo '.$code.' berhasil dihapus.');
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

        return redirect()->route('admin.seo')->with('status', 'Konfigurasi SEO dan skrip web berhasil disimpan.');
    }

    public function smtpSettings(): View
    {
        SiteSetting::autoMigrateIfMissing();
        $settings = SiteSetting::allCached();

        return view('admin.settings.smtp', [
            'settings' => $settings,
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
        ]);

        $keys = [
            'mail_mailer',
            'mail_host',
            'mail_port',
            'mail_username',
            'mail_encryption',
            'mail_from_address',
            'mail_from_name',
        ];

        foreach ($keys as $key) {
            $val = isset($data[$key]) ? trim((string) $data[$key]) : null;
            SiteSetting::set($key, $val !== '' ? $val : null);
        }

        // Only update password if a new value was entered (prevent wiping existing password)
        if (!empty($data['mail_password'])) {
            SiteSetting::set('mail_password', (string) $data['mail_password']);
        }

        MailConfigService::apply();

        return redirect()->route('admin.smtp')->with('status', 'Konfigurasi SMTP berhasil disimpan.');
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

            return redirect()->route('admin.smtp')->with('status', 'Email uji coba berhasil dikirim ke ' . $testEmail . '. Server mail Anda bekerja dengan normal!');
        } catch (\Throwable $e) {
            return redirect()->route('admin.smtp')->withErrors([
                'test_email' => 'Gagal mengirim email uji coba: ' . $e->getMessage()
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
                $messages[] = 'Seluruh cache sistem (konfigurasi, rute, template view, compiled classes, dan pengaturan database) berhasil dibersihkan via optimize:clear.';
            } elseif ($type === 'app') {
                Artisan::call('cache:clear');
                SiteSetting::flushCache();
                $messages[] = 'Cache aplikasi dan pengaturan database berhasil dibersihkan.';
            } elseif ($type === 'views') {
                Artisan::call('view:clear');
                $messages[] = 'Kompilasi template Blade berhasil dibersihkan.';
            } elseif ($type === 'routes') {
                Artisan::call('route:clear');
                $messages[] = 'Cache daftar rute berhasil dibersihkan.';
            } elseif ($type === 'config') {
                Artisan::call('config:clear');
                MailConfigService::apply();
                $messages[] = 'Cache konfigurasi environment berhasil dibersihkan.';
            }

            // Remove hot file if leftover in development
            $hotFile = public_path('hot');
            if (file_exists($hotFile)) {
                @unlink($hotFile);
            }

            return redirect()->route('admin.cache')->with('status', implode(' ', $messages));
        } catch (\Throwable $e) {
            return redirect()->route('admin.cache')->withErrors([
                'cache' => 'Gagal membersihkan cache: ' . $e->getMessage(),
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

        return view('admin.users.index', [
            'users' => $users,
            'stats' => $stats,
            'search' => $search,
            'role' => $role,
        ]);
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

        return redirect()->route('admin.users')->with('status', 'Pengguna ' . $user->name . ' berhasil ditambahkan.');
    }

    public function editUser(User $user): View
    {
        $user->load(['licenses.plan', 'orders.plan']);

        return view('admin.users.edit', [
            'user' => $user,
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

        return redirect()->route('admin.users.edit', $user)->with('status', 'Data pengguna ' . $user->name . ' berhasil diperbarui.');
    }

    public function deleteUser(Request $request, User $user): RedirectResponse
    {
        // Anti-Self-Deletion: Admin cannot delete their own account
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun admin yang sedang Anda gunakan saat ini.']);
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
                'user' => 'Pengguna ' . $user->name . ' tidak dapat dihapus karena masih memiliki ' . $activeLicensesCount . ' lisensi aktif. Nonaktifkan atau cabut lisensi terlebih dahulu.'
            ]);
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.users')->with('status', 'Pengguna ' . $userName . ' berhasil dihapus.');
    }

    public function verifyUserEmail(Request $request, User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Alamat email ' . $user->email . ' sudah terverifikasi sebelumnya.');
        }

        $user->markEmailAsVerified();

        return back()->with('status', 'Alamat email ' . $user->email . ' berhasil ditandai sebagai terverifikasi secara manual.');
    }

    public function sendUserVerification(Request $request, User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Alamat email ' . $user->email . ' sudah terverifikasi.');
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

            return back()->with('status', 'Tautan verifikasi email berhasil dikirim ke ' . $user->email . '.');
        } catch (\Throwable $e) {
            Log::error('Admin gagal mengirim email verifikasi ke ' . $user->email . ': ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e,
            ]);

            return back()->withErrors([
                'user' => 'Gagal mengirim email verifikasi ke ' . $user->email . ': ' . $e->getMessage(),
            ]);
        }
    }
}
