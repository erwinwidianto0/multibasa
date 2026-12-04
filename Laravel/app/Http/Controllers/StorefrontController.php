<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ContactMessageMail;
use App\Models\BankAccount;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\GuideTranslation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\SiteSetting;
use App\Services\MailConfigService;
use App\Services\NotificationService;
use App\Services\Payments\ManualBankTransferService;
use App\Services\Payments\MidtransService;
use App\Services\Payments\OrderFulfillmentService;
use App\Services\Releases\ReleaseSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        Guide::ensureBootstrapped();

        $plans = Plan::query()
            ->where('is_active', true)
            ->with(Plan::translationRelations())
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
        Guide::ensureBootstrapped();

        $plans = Plan::query()
            ->where('is_active', true)
            ->with(Plan::translationRelations())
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
        $latestRelease = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        return view('storefront.about', [
            'latestRelease' => $latestRelease,
        ]);
    }

    public function terms(): View
    {
        return view('storefront.legal', [
            'docType' => 'terms',
        ]);
    }

    public function privacy(): View
    {
        return view('storefront.legal', [
            'docType' => 'privacy',
        ]);
    }

    public function docs(Request $request): View
    {
        Guide::ensureBootstrapped();
        $locale = current_locale();

        $categories = GuideCategory::query()
            ->with(GuideCategory::translationRelations())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $guides = Guide::published()
            ->with(Guide::translationRelations())
            ->orderByDesc('is_featured')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        if ($locale !== 'id') {
            $guides = $guides->filter(
                fn (Guide $g): bool => $locale === 'en'
                    ? $g->hasCompleteTranslation('en')
                    : ($g->hasCompleteTranslation($locale) || $g->hasCompleteTranslation('en'))
            )->values();
        }

        $rawCategory = trim((string) $request->query('category', ''));
        $initialCategory = '';
        if ($rawCategory !== '') {
            $matchedCat = $categories->first(static function (GuideCategory $cat) use ($rawCategory, $locale): bool {
                $needle = mb_strtolower($rawCategory);

                return mb_strtolower((string) $cat->slug) === $needle
                    || mb_strtolower($cat->localizedName($locale)) === $needle
                    || mb_strtolower((string) $cat->name) === $needle;
            });
            $initialCategory = $matchedCat ? $matchedCat->localizedName($locale) : $rawCategory;
        }
        $initialSearchQuery = mb_substr(trim((string) $request->query('q', '')), 0, 120);

        // Lightweight index-only card payload (strips heavy article contentHtml & toc to keep /panduan lean and fast).
        $indexPayload = $guides->map(static function (Guide $g) use ($locale): array {
            $full = $g->toBlogGridPayload($locale);
            unset($full['contentHtml'], $full['toc']);

            return $full;
        })->values()->all();

        return view('storefront.docs', [
            'categories' => $categories,
            'guidesPayload' => $indexPayload,
            'activeGuide' => null,
            'prevGuide' => null,
            'nextGuide' => null,
            'relatedGuides' => collect(),
            'initialCategory' => $initialCategory,
            'initialSearchQuery' => $initialSearchQuery,
            'isPreview' => false,
        ]);
    }

    public function showDoc(Request $request, string $slug): View|RedirectResponse
    {
        Guide::ensureBootstrapped();
        $locale = current_locale();
        $slug = trim(rawurldecode($slug));

        $guide = Guide::query()
            ->with(Guide::translationRelations())
            ->where('slug', $slug)
            ->first();

        if (! $guide && Schema::hasTable('guide_translations')) {
            $translatedId = GuideTranslation::query()
                ->where('slug', $slug)
                ->whereHas('guide', static fn ($q) => $q->where('status', Guide::STATUS_PUBLISHED)->whereNull('deleted_at'))
                ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
                ->value('guide_id');

            if (! $translatedId && $request->boolean('preview') && ((bool) $request->user()?->is_admin)) {
                $translatedId = GuideTranslation::query()
                    ->where('slug', $slug)
                    ->whereHas('guide', static fn ($q) => $q->whereNull('deleted_at'))
                    ->value('guide_id');
            }

            if ($translatedId) {
                $guide = Guide::query()
                    ->with(Guide::translationRelations())
                    ->find((int) $translatedId);
            }
        }

        if (! $guide) {
            abort(404);
        }

        $isPreview = false;
        if ($guide->status !== Guide::STATUS_PUBLISHED) {
            if (! $request->boolean('preview') || ! ((bool) $request->user()?->is_admin)) {
                abort(404);
            }
            $isPreview = true;
        }

        if ($locale !== 'id') {
            $hasLocalized = $locale === 'en'
                ? $guide->hasCompleteTranslation('en')
                : ($guide->hasCompleteTranslation($locale) || $guide->hasCompleteTranslation('en'));
            if (! $hasLocalized && ! $isPreview) {
                abort(404);
            }
            $locSlug = $guide->localizedSlug($locale);
            if (! $isPreview && $locSlug !== '' && $slug !== $locSlug) {
                return redirect()->to(lroute('docs.show', ['slug' => $locSlug], $locale), 301);
            }
        } elseif (! $isPreview && $slug !== $guide->slug) {
            if ($guide->hasCompleteTranslation('en')) {
                return redirect()->to(lroute('docs.show', ['slug' => $guide->localizedSlug('en')], 'en'), 301);
            }

            return redirect()->to(route('docs.show', ['slug' => $guide->slug]), 301);
        }

        $request->attributes->set('mlbs_current_guide', $guide);

        $categories = GuideCategory::query()
            ->with(GuideCategory::translationRelations())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $guides = Guide::published()
            ->with(Guide::translationRelations())
            ->orderByDesc('is_featured')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        if ($locale !== 'id') {
            $guides = $guides->filter(
                fn (Guide $g): bool => $locale === 'en'
                    ? $g->hasCompleteTranslation('en')
                    : ($g->hasCompleteTranslation($locale) || $g->hasCompleteTranslation('en'))
            )->values();
        }

        if ($isPreview && ! $guides->contains('id', $guide->id)) {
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
            'guidesPayload' => [],
            'activeGuide' => $guide,
            'prevGuide' => $prevGuide,
            'nextGuide' => $nextGuide,
            'relatedGuides' => $relatedGuides,
            'isPreview' => $isPreview,
        ]);
    }

    public function guideMedia(string $filename): StreamedResponse|RedirectResponse
    {
        if (str_starts_with($filename, 'guide_media:')) {
            $clean = substr($filename, strlen('guide_media:'));
            $cleanExt = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
            if (
                $clean !== ''
                && preg_match('/^[a-zA-Z0-9._-]+$/', $clean) === 1
                && in_array($cleanExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
                && Storage::disk('guide_media')->exists($clean)
            ) {
                return redirect()->route('media.guides', ['filename' => $clean], 301);
            }

            abort(404);
        }

        if (preg_match('/^[a-zA-Z0-9._-]+$/', $filename) !== 1) {
            abort(404);
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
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

    public function submitContact(Request $request): RedirectResponse
    {
        // Honeypot spam trap: silently ignore automated bot submissions
        if (trim((string) $request->input('website', '')) !== '') {
            return redirect()
                ->to(lroute('contact'))
                ->with('status', __('contact.form_sent_success'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'category' => ['required', 'string', 'in:' . implode(',', ContactMessage::CATEGORIES)],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        ContactMessage::ensureTableExists();

        $whatsapp = trim((string) ($data['whatsapp'] ?? ''));

        $contactMessage = ContactMessage::query()->create([
            'user_id' => $request->user()?->id,
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'whatsapp' => $whatsapp !== '' ? $whatsapp : null,
            'category' => (string) $data['category'],
            'subject' => trim((string) $data['subject']),
            'message' => trim((string) $data['message']),
            'locale' => current_locale(),
            'source_url' => mb_substr((string) ($request->headers->get('referer') ?: lroute('contact')), 0, 255),
            'ip_address' => mb_substr((string) ($request->ip() ?? ''), 0, 45) ?: null,
            'status' => ContactMessage::STATUS_UNREAD,
        ]);

        $recipient = MailConfigService::resolveAdminRecipient();
        $mailSent = false;
        $mailError = null;

        try {
            MailConfigService::apply();
            $recipient = MailConfigService::resolveAdminRecipient();

            Mail::to($recipient)->send(new ContactMessageMail($contactMessage, $recipient));
            $mailSent = true;
        } catch (\Throwable $e) {
            $mailError = mb_substr($e->getMessage(), 0, 1000);
            Log::error('Contact form SMTP delivery failed for message #' . $contactMessage->id . ': ' . $e->getMessage(), [
                'contact_message_id' => $contactMessage->id,
                'recipient' => $recipient,
            ]);
        }

        $contactMessage->forceFill([
            'recipient_email' => $recipient,
            'mail_sent' => $mailSent,
            'mail_error' => $mailError,
        ])->save();

        $this->notifications->notifyAdmins(
            'contact',
            'info',
            __('notifications.admin_contact_title'),
            __('notifications.admin_contact_desc', [
                'name' => $contactMessage->name,
                'subject' => Str::limit($contactMessage->subject, 60),
            ]),
            lroute('admin.messages.show', ['contactMessage' => $contactMessage->id]),
            __('notifications.admin_contact_action'),
            [
                'contact_message_id' => $contactMessage->id,
                'i18n' => [
                    'title_key' => 'notifications.admin_contact_title',
                    'desc_key' => 'notifications.admin_contact_desc',
                    'desc_params' => [
                        'name' => $contactMessage->name,
                        'subject' => Str::limit($contactMessage->subject, 60),
                    ],
                    'action_key' => 'notifications.admin_contact_action',
                    'route_name' => 'admin.messages.show',
                    'route_params' => ['contactMessage' => $contactMessage->id],
                ],
            ]
        );

        return redirect()
            ->to(lroute('contact'))
            ->with('status', $mailSent ? __('contact.form_sent_success') : __('contact.form_saved_smtp_pending'))
            ->with('contact_submitted', true);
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
                ->to(lroute('home'))
                ->withErrors(['download' => __('checkout.download_unavailable')]);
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
                    ->withErrors(['bank_account_id' => __('checkout.bank_invalid')])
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

        $gatewayKey = $gateway === Order::GATEWAY_MIDTRANS ? 'notifications.gateway_midtrans' : 'notifications.gateway_manual';
        $amountFormatted = number_format($order->payable_amount_idr, 0, ',', '.');
        $this->notifications->notifyAdmins(
            'order',
            'info',
            __('notifications.admin_new_order_title', ['order' => $order->order_number]),
            __('notifications.admin_new_order_desc', [
                'customer' => $order->customer_name,
                'plan' => $plan->name,
                'amount' => $amountFormatted,
                'gateway' => __($gatewayKey),
            ]),
            lroute('admin.orders'),
            __('notifications.admin_view_order'),
            [
                'order_number' => $order->order_number,
                'gateway' => $gateway,
                'i18n' => [
                    'title_key' => 'notifications.admin_new_order_title',
                    'title_params' => ['order' => $order->order_number],
                    'desc_key' => 'notifications.admin_new_order_desc',
                    'desc_params' => [
                        'customer' => $order->customer_name,
                        'plan' => $plan->name,
                        'amount' => $amountFormatted,
                        'gateway' => ['key' => $gatewayKey],
                    ],
                    'action_key' => 'notifications.admin_view_order',
                    'route_name' => 'admin.orders',
                ],
            ]
        );
        if ($request->user() !== null) {
            $this->notifications->notifyUser(
                $request->user(),
                'order',
                'info',
                __('notifications.user_order_created_title', ['order' => $order->order_number]),
                __('notifications.user_order_created_desc', [
                    'amount' => $amountFormatted,
                    'plan' => $plan->name,
                ]),
                lroute('orders.show', ['orderNumber' => $order->order_number]),
                __('notifications.user_order_detail_action'),
                [
                    'order_number' => $order->order_number,
                    'i18n' => [
                        'title_key' => 'notifications.user_order_created_title',
                        'title_params' => ['order' => $order->order_number],
                        'desc_key' => 'notifications.user_order_created_desc',
                        'desc_params' => ['amount' => $amountFormatted, 'plan' => $plan->name],
                        'action_key' => 'notifications.user_order_detail_action',
                        'route_name' => 'orders.show',
                        'route_params' => ['orderNumber' => $order->order_number],
                    ],
                ]
            );
        }

        if ($gateway === Order::GATEWAY_MIDTRANS) {
            $snap = $this->midtrans->createSnapTransaction($order);
            $flash = $snap['ok']
                ? __('checkout.order_created_midtrans')
                : ($snap['message'] ?? __('checkout.order_recorded_fallback'));

            return redirect()
                ->to(lroute('orders.show', ['orderNumber' => $order->order_number]))
                ->with('status', $flash);
        }

        $this->manualBank->sendInstructionEmail($order);

        return redirect()
            ->to(lroute('orders.show', ['orderNumber' => $order->order_number]))
            ->with('status', __('checkout.order_created_manual'));
    }

    public function showOrder(Request $request, string $orderNumber): View
    {
        Plan::ensureTranslationsReady();

        $order = Order::query()
            ->with(array_merge(['bankAccount', 'license', 'targetLicense'], Plan::translationRelations('plan')))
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
            return back()->withErrors(['proof' => __('checkout.proof_closed')]);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ], [
            'proof.mimes' => __('checkout.proof_mimes'),
            'proof.max' => __('checkout.proof_max'),
        ]);

        $file = $request->file('proof');
        if ($file === null) {
            return back()->withErrors(['proof' => __('checkout.proof_required')]);
        }

        $this->manualBank->attachProof($order, $file, $canManageOrder);

        return redirect()
            ->to(lroute('orders.show', ['orderNumber' => $order->order_number]))
            ->with('status', __('checkout.proof_received'));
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
