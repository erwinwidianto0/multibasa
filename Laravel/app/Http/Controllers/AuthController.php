<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\PasswordResetLinkMail;
use App\Mail\VerifyEmailAddressMail;
use App\Models\User;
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
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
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
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();

        if ($user !== null && $user->is_admin) {
            return redirect()->intended(route('admin.index'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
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
            'Pengguna baru mendaftar',
            sprintf('%s (%s) bergabung ke MultiBasa.', $user->name, $user->email),
            route('admin.users'),
            'Kelola user',
            ['user_id' => $user->id]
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
                ]
            );
            Mail::to($user->email)->send(new VerifyEmailAddressMail($user->name, $verificationUrl));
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
            return redirect()->route('dashboard')->withErrors([
                'verification' => 'Akun berhasil dibuat, namun email verifikasi gagal terkirim (' . $mailError . '). Silakan hubungi admin atau klik tombol Kirim Ulang Email.',
            ]);
        }

        return redirect()->route('dashboard')->with('status', 'Akun MultiBasa berhasil dibuat. Tautan verifikasi telah dikirim ke email Anda. Silakan periksa kotak masuk atau folder spam.');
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

            $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $email]);
            try {
                MailConfigService::apply();
                Mail::to($email)->send(new PasswordResetLinkMail($user->name, $resetUrl));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email reset password: ' . $e->getMessage(), [
                    'email' => $email,
                    'exception' => $e,
                ]);
            }
        }

        return back()->with('status', 'Jika alamat email tersebut terdaftar, tautan pengaturan ulang kata sandi telah dikirim.');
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
            return back()->withErrors(['email' => 'Tautan reset kata sandi tidak valid atau sudah digunakan.'])->onlyInput('email');
        }

        $createdAt = isset($row->created_at) ? Carbon::parse((string) $row->created_at) : null;
        if ($createdAt === null || $createdAt->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return back()->withErrors(['email' => 'Tautan reset kata sandi telah kedaluwarsa (lebih dari 60 menit).'])->onlyInput('email');
        }

        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            return back()->withErrors(['email' => 'Akun tidak ditemukan.'])->onlyInput('email');
        }

        $user->forceFill([
            'password' => Hash::make((string) $data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Tautan verifikasi telah kedaluwarsa atau tidak valid.');
        }

        $user = User::query()->findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Hash verifikasi email tidak valid.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new \Illuminate\Auth\Events\Verified($user));
        }

        if (Auth::check()) {
            return redirect()->route('dashboard')->with('status', 'Alamat email Anda berhasil diverifikasi. Terima kasih!');
        }

        return redirect()->route('login')->with('status', 'Alamat email Anda berhasil diverifikasi. Silakan masuk ke akun Anda.');
    }

    public function resendVerificationNotification(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard')->with('status', 'Alamat email Anda sudah terverifikasi.');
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

            return back()->with('status', 'Tautan verifikasi baru telah dikirim ke ' . $user->email . '. Silakan periksa kotak masuk atau spam.');
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email verifikasi: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'email' => $user->email,
                'exception' => $e,
            ]);

            return back()->withErrors(['verification' => 'Gagal mengirim email verifikasi: ' . $e->getMessage()]);
        }
    }
}
