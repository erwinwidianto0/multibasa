<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Coupon;
use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\SiteSetting;
use App\Services\NotificationService;
use App\Services\Payments\ManualBankTransferService;
use App\Services\Payments\MidtransService;
use App\Services\Payments\OrderFulfillmentService;
use App\Services\Releases\ReleaseSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly OrderFulfillmentService $fulfillment,
        private readonly MidtransService $midtrans,
        private readonly ManualBankTransferService $manualBank,
        private readonly ReleaseSyncService $releaseSync,
        private readonly NotificationService $notifications,
    ) {}

    public function home(): View
    {
        $this->releaseSync->syncFromMonorepoDist();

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

    public function features(): View
    {
        return view('storefront.features');
    }

    public function pricing(): View
    {
        $this->releaseSync->syncFromMonorepoDist();

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $latestRelease = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        return view('storefront.pricing', [
            'plans' => $plans,
            'latestRelease' => $latestRelease,
        ]);
    }

    public function about(): View
    {
        return view('storefront.about');
    }

    public function docs(): View
    {
        Guide::ensureBootstrapped();

        $categories = GuideCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $guides = Guide::published()
            ->with('category')
            ->orderByDesc('is_featured')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        $relatedGuides = $guides->take(3);

        return view('storefront.docs', [
            'categories' => $categories,
            'guidesPayload' => $guides->map(fn (Guide $g): array => $g->toBlogGridPayload())->values()->all(),
            'activeGuide' => null,
            'prevGuide' => null,
            'nextGuide' => null,
            'relatedGuides' => $relatedGuides,
            'isPreview' => false,
        ]);
    }

    public function showDoc(Request $request, string $slug): View
    {
        Guide::ensureBootstrapped();

        $guide = Guide::query()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        $isPreview = false;
        if ($guide->status !== Guide::STATUS_PUBLISHED) {
            if (!$request->boolean('preview') || !((bool) $request->user()?->is_admin)) {
                abort(404);
            }
            $isPreview = true;
        }

        $categories = GuideCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $guides = Guide::published()
            ->with('category')
            ->orderByDesc('is_featured')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        if ($isPreview && !$guides->contains('id', $guide->id)) {
            $guides->prepend($guide);
        }

        $currentIndex = $guides->search(fn (Guide $g): bool => $g->id === $guide->id);
        $prevGuide = ($currentIndex !== false && $currentIndex > 0)
            ? $guides->get($currentIndex - 1)
            : null;
        $nextGuide = ($currentIndex !== false && $currentIndex < $guides->count() - 1)
            ? $guides->get($currentIndex + 1)
            : null;

        $otherGuides = $guides->filter(fn (Guide $g): bool => $g->id !== $guide->id);
        $sameCategoryGuides = $otherGuides->filter(fn (Guide $g): bool => $g->guide_category_id === $guide->guide_category_id);
        $diffCategoryGuides = $otherGuides->reject(fn (Guide $g): bool => $g->guide_category_id === $guide->guide_category_id);
        $relatedGuides = $sameCategoryGuides->concat($diffCategoryGuides)->take(3);

        return view('storefront.docs', [
            'categories' => $categories,
            'guidesPayload' => $guides->map(fn (Guide $g): array => $g->toBlogGridPayload())->values()->all(),
            'activeGuide' => $guide,
            'prevGuide' => $prevGuide,
            'nextGuide' => $nextGuide,
            'relatedGuides' => $relatedGuides,
            'isPreview' => $isPreview,
        ]);
    }

    public function guideMedia(string $filename): StreamedResponse
    {
        if (preg_match('/^[a-zA-Z0-9._-]+$/', $filename) !== 1) {
            abort(404);
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];

        if (!array_key_exists($ext, $mimeMap) || !Storage::disk('guide_media')->exists($filename)) {
            abort(404);
        }

        return Storage::disk('guide_media')->response($filename, null, [
            'Content-Type' => $mimeMap[$ext],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function contact(): View
    {
        return view('storefront.contact');
    }

    public function sitemap(): Response
    {
        Guide::ensureBootstrapped();

        try {
            $siteSettings = SiteSetting::allCached();
        } catch (\Throwable) {
            $siteSettings = [];
        }

        $canonicalBase = rtrim((string) ($siteSettings['canonical_base_url'] ?? config('app.url')), '/');
        if ($canonicalBase === '') {
            $canonicalBase = rtrim(url('/'), '/');
        }

        $staticRoutes = [
            ['loc' => $canonicalBase, 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $canonicalBase.'/fitur', 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $canonicalBase.'/harga', 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $canonicalBase.'/tentang', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $canonicalBase.'/panduan', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $canonicalBase.'/kontak', 'changefreq' => 'yearly', 'priority' => '0.6'],
        ];

        $guides = Guide::published()
            ->orderByDesc('updated_at')
            ->get(['slug', 'updated_at', 'published_at', 'created_at']);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

        foreach ($staticRoutes as $item) {
            $loc = htmlspecialchars($item['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <changefreq>{$item['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$item['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($guides as $guide) {
            $loc = htmlspecialchars($canonicalBase.'/panduan/'.$guide->slug, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $lastmod = ($guide->updated_at ?? $guide->published_at ?? $guide->created_at ?? now())->toAtomString();
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>monthly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= "</urlset>\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Public 1-click download of the all-in-one MultiBasa plugin .zip.
     * Runs strictly in Free Edition (max 1 target language, no White-Label) until a verified Pro License Key is activated.
     */
    public function downloadFree(): StreamedResponse|RedirectResponse
    {
        $this->releaseSync->syncFromMonorepoDist();

        $release = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        if ($release === null || ! Storage::disk('releases')->exists($release->zip_path)) {
            return redirect()
                ->route('home')
                ->withErrors(['download' => 'Berkas instalasi MultiBasa belum tersedia saat ini.']);
        }

        try {
            $downloadsTotal = (int) SiteSetting::get('free_downloads_total', '0');
            SiteSetting::set('free_downloads_total', (string) ($downloadsTotal + 1));
            SiteSetting::set('free_downloads_last_at', now()->toIso8601String());
        } catch (\Throwable) {
            // Anonymous download counter failure must never block downloads.
        }

        $filename = 'multibasa-'.$release->version.'.zip';

        return Storage::disk('releases')->download($release->zip_path, $filename, [
            'Content-Type' => 'application/zip',
            'X-Checksum-SHA256' => $release->sha256,
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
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

        $request->session()->push('checkout_order_numbers', $order->order_number);

        $gatewayLabel = $gateway === Order::GATEWAY_MIDTRANS ? 'Midtrans' : 'Transfer manual';
        $this->notifications->notifyAdmins(
            'order',
            'info',
            'Transaksi baru '.$order->order_number,
            sprintf('%s · Paket %s · Rp %s (%s)', $order->customer_name, $plan->name, number_format($order->payable_amount_idr, 0, ',', '.'), $gatewayLabel),
            route('admin.orders'),
            'Lihat order',
            ['order_number' => $order->order_number, 'gateway' => $gateway]
        );
        if ($request->user() !== null) {
            $this->notifications->notifyUser(
                $request->user(),
                'order',
                'info',
                'Order '.$order->order_number.' dibuat',
                sprintf('Selesaikan pembayaran sebesar Rp %s untuk mengaktifkan lisensi %s.', number_format($order->payable_amount_idr, 0, ',', '.'), $plan->name),
                route('orders.show', ['orderNumber' => $order->order_number]),
                'Lihat detail order',
                ['order_number' => $order->order_number]
            );
        }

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

    public function showOrder(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->with(['plan', 'bankAccount', 'license', 'targetLicense'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $canManageOrder = $this->canAccessOrderSensitive($request, $order);
        $effectiveLicense = $order->license ?? $order->targetLicense;
        $maskedKey = null;
        if ($effectiveLicense !== null) {
            $rawKey = (string) $effectiveLicense->license_key;
            $maskedKey = substr($rawKey, 0, 5).'••••-••••-••••-'.substr($rawKey, -4);
        }

        $waSupport = preg_replace('/\D+/', '', (string) config('services.multibasa.whatsapp_support', '')) ?? '';

        return view('storefront.order', [
            'order' => $order,
            'effectiveLicense' => $effectiveLicense,
            'canViewFullKey' => $canManageOrder,
            'maskedLicenseKey' => $maskedKey,
            'canUploadProof' => $order->canUploadProof($canManageOrder),
            'whatsappSupport' => $waSupport,
            'midtransClientKey' => (string) config('services.midtrans.client_key', ''),
            'midtransSnapJsUrl' => $this->midtrans->snapJsUrl(),
        ]);
    }

    public function uploadProof(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $canManageOrder = $this->canAccessOrderSensitive($request, $order);

        if (! $order->canUploadProof($canManageOrder)) {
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

        $this->manualBank->attachProof($order, $file, $canManageOrder);

        return redirect()
            ->route('orders.show', ['orderNumber' => $order->order_number])
            ->with('status', 'Bukti transfer berhasil diterima dan sedang menunggu verifikasi admin.');
    }

    private function canAccessOrderSensitive(Request $request, Order $order): bool
    {
        $user = $request->user();
        if ($user !== null && ($user->is_admin || ($order->user_id !== null && (int) $order->user_id === (int) $user->id) || strtolower($order->customer_email) === strtolower($user->email))) {
            return true;
        }

        $placedInSession = (array) $request->session()->get('checkout_order_numbers', []);

        return in_array($order->order_number, $placedInSession, true);
    }
}
