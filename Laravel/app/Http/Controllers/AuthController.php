<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\PasswordResetLinkMail;
use App\Mail\VerifyEmailAddressMail;
use App\Models\User;
use App\Services\Auth\GoogleOAuthLoginService;
use App\Services\MailConfigService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function showLogin(GoogleOAuthLoginService $googleAuth): View
    {
        return view('auth.login', [
            'googleLoginReady' => $googleAuth->isReady(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => strtolower((string) $credentials['email']),
            'password' => (string) $credentials['password'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => __('auth.failed')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();

        if ($user !== null && $user->is_admin) {
            return redirect()->intended(lroute('admin.index'));
        }

        return redirect()->intended(lroute('dashboard'));
    }

    public function showRegister(GoogleOAuthLoginService $googleAuth): View
    {
        return view('auth.register', [
            'googleLoginReady' => $googleAuth->isReady(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->create([
            'name' => (string) $data['name'],
            'email' => strtolower((string) $data['email']),
            'whatsapp' => isset($data['whatsapp']) ? (string) $data['whatsapp'] : null,
            'password' => Hash::make((string) $data['password']),
        ]);

        $this->notifications->notifyAdmins(
            'user',
            'info',
            __('notifications.admin_new_user_title'),
            __('notifications.admin_new_user_desc', ['name' => $user->name, 'email' => $user->email]),
            lroute('admin.users'),
            __('notifications.admin_new_user_action'),
            [
                'user_id' => $user->id,
                'i18n' => [
                    'title_key' => 'notifications.admin_new_user_title',
                    'desc_key' => 'notifications.admin_new_user_desc',
                    'desc_params' => ['name' => $user->name, 'email' => $user->email],
                    'action_key' => 'notifications.admin_new_user_action',
                    'route_name' => 'admin.users',
                ],
            ]
        );

        $mailError = null;

        // Apply dynamic SMTP configuration & send email verification notification
        try {
            MailConfigService::apply();

            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                [
                    'id' => $user->getKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                    'lang' => current_locale(),
                ]
            );
            Mail::to($user->email)->locale(current_locale())->send(new VerifyEmailAddressMail($user->name, $verificationUrl));
        } catch (\Throwable $e) {
            $mailError = $e->getMessage();
            Log::error('Gagal mengirim email verifikasi saat registrasi: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'email' => $user->email,
                'exception' => $e,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($mailError !== null) {
            return redirect()->to(lroute('dashboard'))->withErrors([
                'verification' => __('auth.register_mail_failed', ['error' => $mailError]),
            ]);
        }

        return redirect()->to(lroute('dashboard'))->with('status', __('auth.register_success'));
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim((string) $data['email']));
        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $plainToken = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $resetUrl = lroute('password.reset', ['token' => $plainToken, 'email' => $email]);
            try {
                MailConfigService::apply();
                Mail::to($email)->locale(current_locale())->send(new PasswordResetLinkMail($user->name, $resetUrl));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email reset password: ' . $e->getMessage(), [
                    'email' => $email,
                    'exception' => $e,
                ]);
            }
        }

        return back()->with('status', __('auth.reset_link_sent'));
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = strtolower(trim((string) $data['email']));
        $row = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($row === null || ! Hash::check((string) $data['token'], (string) $row->token)) {
            return back()->withErrors(['email' => __('auth.reset_invalid')])->onlyInput('email');
        }

        $createdAt = isset($row->created_at) ? Carbon::parse((string) $row->created_at) : null;
        if ($createdAt === null || $createdAt->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return back()->withErrors(['email' => __('auth.reset_expired')])->onlyInput('email');
        }

        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            return back()->withErrors(['email' => __('auth.user_not_found')])->onlyInput('email');
        }

        $user->forceFill([
            'password' => Hash::make((string) $data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect()->to(lroute('login'))->with('status', __('auth.reset_success'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $targetHome = lroute('home');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to($targetHome);
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, __('auth.verify_expired'));
        }

        $user = User::query()->findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, __('auth.verify_invalid_hash'));
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new \Illuminate\Auth\Events\Verified($user));
        }

        $lang = (string) $request->query('lang', '');
        $targetLocale = in_array($lang, config('locales.supported', ['en', 'id']), true) ? $lang : null;

        if (Auth::check()) {
            return redirect()->to(lroute('dashboard', [], $targetLocale))->with('status', __('auth.verify_success_logged_in', [], $targetLocale));
        }

        return redirect()->to(lroute('login', [], $targetLocale))->with('status', __('auth.verify_success_guest', [], $targetLocale));
    }

    public function resendVerificationNotification(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->to(lroute('login'));
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->to(lroute('dashboard'))->with('status', __('auth.verify_already'));
        }

        try {
            MailConfigService::apply();

            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                [
                    'id' => $user->getKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                    'lang' => current_locale(),
                ]
            );
            Mail::to($user->email)->locale(current_locale())->send(new VerifyEmailAddressMail($user->name, $verificationUrl));

            return back()->with('status', __('auth.verify_resent', ['email' => $user->email]));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email verifikasi: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'email' => $user->email,
                'exception' => $e,
            ]);

            return back()->withErrors(['verification' => __('auth.verify_send_failed', ['error' => $e->getMessage()])]);
        }
    }

    public function redirectGoogle(Request $request, GoogleOAuthLoginService $googleAuth): RedirectResponse
    {
        if (! $googleAuth->isReady()) {
            return redirect()->to(lroute('login'))->withErrors(['email' => __('auth.google_not_configured')]);
        }

        try {
            $state = bin2hex(random_bytes(24));
            $request->session()->put('auth_google_oauth_state', $state);
            $request->session()->put('auth_google_locale', current_locale());
            $request->session()->put('auth_google_mode', 'login');
            $request->session()->forget('auth_google_link_user_id');

            $url = $googleAuth->buildAuthorizationUrl(route('auth.google.callback'), $state);

            return redirect()->away($url);
        } catch (\Throwable $e) {
            return redirect()->to(lroute('login'))->withErrors(['email' => $e->getMessage()]);
        }
    }

    public function handleGoogleCallback(Request $request, GoogleOAuthLoginService $googleAuth): RedirectResponse
    {
        $defaultLocale = locale_manager()->defaultLocale();
        $targetLocale = (string) $request->session()->pull('auth_google_locale', $defaultLocale);
        if (! in_array($targetLocale, config('locales.supported', ['en', 'id']), true)) {
            $targetLocale = $defaultLocale;
        }

        $mode = (string) $request->session()->pull('auth_google_mode', 'login');
        $linkUserId = (int) $request->session()->pull('auth_google_link_user_id', 0);
        $isAdminLinkMode = $mode === 'admin_link';
        $isLinkMode = $mode === 'link' || $isAdminLinkMode;
        $failureRoute = match ($mode) {
            'admin_link' => lroute('admin.users', [], $targetLocale),
            'link' => lroute('portal.profile', [], $targetLocale),
            default => lroute('login', [], $targetLocale),
        };
        $errorKey = $isLinkMode ? 'google' : 'email';

        $expectedState = (string) $request->session()->pull('auth_google_oauth_state', '');
        $givenState = (string) $request->query('state', '');
        if ($expectedState === '' || ! hash_equals($expectedState, $givenState)) {
            return redirect()->to($failureRoute)->withErrors([
                $errorKey => __('auth.google_invalid_state', [], $targetLocale),
            ]);
        }

        if ($isLinkMode) {
            $currentUser = $request->user();
            if ($currentUser === null || (int) $currentUser->id !== $linkUserId || ($isAdminLinkMode && ! $currentUser->is_admin)) {
                return redirect()->to(lroute('login', [], $targetLocale))->withErrors([
                    'email' => __('auth.google_link_session_expired', [], $targetLocale),
                ]);
            }
        }

        if ($request->filled('error')) {
            return redirect()->to($failureRoute)->withErrors([
                $errorKey => __('auth.google_cancelled', [], $targetLocale),
            ]);
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return redirect()->to($failureRoute)->withErrors([
                $errorKey => __('auth.google_failed', [], $targetLocale),
            ]);
        }

        $profile = $googleAuth->authenticateFromCode($code, route('auth.google.callback'));
        if (! $profile['ok']) {
            return redirect()->to($failureRoute)->withErrors([
                $errorKey => (string) ($profile['message'] ?? __('auth.google_failed', [], $targetLocale)),
            ]);
        }

        $googleAuth->ensureUsersColumnsReady();

        $email = strtolower(trim((string) $profile['email']));
        $googleId = trim((string) $profile['sub']);
        $name = (string) $profile['name'];
        $hasGoogleColumn = Schema::hasColumn('users', 'google_id');
        $hasGoogleEmailColumn = Schema::hasColumn('users', 'google_email');

        if ($isLinkMode) {
            if (! $hasGoogleColumn) {
                return redirect()->to($failureRoute)->withErrors([
                    'google' => __('portal.google_schema_missing', [], $targetLocale),
                ]);
            }

            /** @var User $currentUser */
            $currentUser = $request->user();

            $conflict = User::query()
                ->where('id', '!=', $currentUser->id)
                ->where(function ($q) use ($googleId, $email, $hasGoogleColumn, $hasGoogleEmailColumn): void {
                    $q->where('email', $email);
                    if ($hasGoogleColumn) {
                        $q->orWhere('google_id', $googleId);
                    }
                    if ($hasGoogleEmailColumn) {
                        $q->orWhere('google_email', $email);
                    }
                })
                ->exists();

            if ($conflict) {
                return redirect()->to($failureRoute)->withErrors([
                    'google' => __('portal.google_already_used_other', [], $targetLocale),
                ]);
            }

            if ($hasGoogleColumn) {
                $currentUser->google_id = $googleId;
            }
            if ($hasGoogleEmailColumn) {
                $currentUser->google_email = $email;
            }
            if ($hasGoogleColumn || $hasGoogleEmailColumn) {
                $currentUser->save();
            }

            if ($isAdminLinkMode) {
                return redirect()->to(lroute('admin.users', [], $targetLocale))
                    ->with('status', __('admin_users.my_google_connected_success', ['email' => $email], $targetLocale));
            }

            return redirect()->to(lroute('portal.profile', [], $targetLocale))
                ->with('status', __('portal.google_connected_success', ['email' => $email], $targetLocale));
        }

        $user = null;
        $matchedByGoogleId = false;
        if ($hasGoogleColumn) {
            $user = User::query()->where('google_id', $googleId)->first();
            $matchedByGoogleId = $user !== null;
        }
        if ($user === null && $hasGoogleEmailColumn) {
            $user = User::query()->where('google_email', $email)->first();
        }
        if ($user === null) {
            $user = User::query()->where('email', $email)->first();
        }

        $isNewUser = false;
        if ($user === null) {
            $isNewUser = true;
            $attrs = [
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
            ];
            if ($hasGoogleColumn) {
                $attrs['google_id'] = $googleId;
            }
            if ($hasGoogleEmailColumn) {
                $attrs['google_email'] = $email;
            }
            $user = User::query()->create($attrs);
            $user->forceFill(['email_verified_at' => now()])->save();

            $this->notifications->notifyAdmins(
                'user',
                'info',
                __('notifications.admin_new_user_title'),
                __('notifications.admin_new_user_desc', ['name' => $user->name, 'email' => $user->email]),
                lroute('admin.users'),
                __('notifications.admin_new_user_action'),
                [
                    'user_id' => $user->id,
                    'i18n' => [
                        'title_key' => 'notifications.admin_new_user_title',
                        'desc_key' => 'notifications.admin_new_user_desc',
                        'desc_params' => ['name' => $user->name, 'email' => $user->email],
                        'action_key' => 'notifications.admin_new_user_action',
                        'route_name' => 'admin.users',
                    ],
                ]
            );
        } else {
            $dirty = false;
            if ($hasGoogleColumn && (string) ($user->google_id ?? '') === '') {
                $user->google_id = $googleId;
                $dirty = true;
            }
            if ($hasGoogleEmailColumn && ((string) ($user->google_email ?? '') === '' || ($matchedByGoogleId && strtolower((string) $user->google_email) !== $email))) {
                $user->google_email = $email;
                $dirty = true;
            }
            if ($user->email_verified_at === null && strtolower((string) $user->email) === $email) {
                $user->email_verified_at = now();
                $dirty = true;
            }
            if ($dirty) {
                $user->save();
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->is_admin) {
            return redirect()->intended(lroute('admin.index', [], $targetLocale));
        }

        if ($isNewUser) {
            return redirect()->to(lroute('dashboard', [], $targetLocale))
                ->with('status', __('auth.google_register_success', [], $targetLocale));
        }

        return redirect()->intended(lroute('dashboard', [], $targetLocale));
    }
}
