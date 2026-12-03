<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleOAuthLoginTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_google_button_hidden_when_disabled_and_visible_when_configured(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('/auth/google');

        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-config', [
                'enabled' => '1',
                'client_id' => '999999-login.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-login-secret-xyz',
            ])
            ->assertRedirect('/admin/users');

        $storedSecret = (string) SiteSetting::get('auth_google_client_secret', '');
        $this->assertNotSame('', $storedSecret);
        $this->assertNotSame('GOCSPX-login-secret-xyz', $storedSecret);

        $this->actingAs($this->admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('999999-login.apps.googleusercontent.com')
            ->assertDontSee('GOCSPX-login-secret-xyz');

        auth()->logout();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Lanjutkan dengan Google')
            ->assertSee('/auth/google');

        $this->get('/en/register')
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee('/en/auth/google');
    }

    public function test_google_oauth_rejects_invalid_state_and_unverified_email(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-config', [
                'enabled' => '1',
                'client_id' => '999999-login.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-login-secret-xyz',
            ]);
        auth()->logout();

        // 1. Redirect sets CSRF state & targets Google OpenID OAuth
        $redirect = $this->get('/en/auth/google');
        $redirect->assertRedirect();
        $location = (string) $redirect->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('openid+email+profile', $location);

        // 2. Reject invalid state
        $this->withSession(['auth_google_oauth_state' => 'expected-state', 'auth_google_locale' => 'en'])
            ->get('/auth/google/callback?state=wrong&code=abc')
            ->assertRedirect('/en/login')
            ->assertSessionHasErrors('email');

        // 3. Reject unverified Google email
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.login-token',
                'expires_in' => 3600,
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-unverified',
                'email' => 'unverified@gmail.com',
                'email_verified' => false,
                'name' => 'Unverified User',
            ], 200),
        ]);

        $this->withSession(['auth_google_oauth_state' => 'valid-state', 'auth_google_locale' => 'id'])
            ->get('/auth/google/callback?state=valid-state&code=code-1')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'unverified@gmail.com']);
    }

    public function test_google_oauth_registers_new_verified_user_and_logs_in_existing_user(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-config', [
                'enabled' => '1',
                'client_id' => '999999-login.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-login-secret-xyz',
            ]);
        auth()->logout();

        // Verified Gmail creates new account with email_verified_at set and logs into dashboard
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.login-token-ok',
                'expires_in' => 3600,
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-12345',
                'email' => 'BudiSantoso@gmail.com',
                'email_verified' => true,
                'name' => 'Budi Santoso',
            ], 200),
        ]);

        $this->withSession(['auth_google_oauth_state' => 'valid-state-2', 'auth_google_locale' => 'en'])
            ->get('/auth/google/callback?state=valid-state-2&code=code-2')
            ->assertRedirect('/en/dashboard')
            ->assertSessionHas('status');

        $newUser = User::query()->where('email', 'budisantoso@gmail.com')->firstOrFail();
        $this->assertNotNull($newUser->email_verified_at);
        $this->assertSame('google-sub-12345', $newUser->google_id);
        $this->assertAuthenticatedAs($newUser);

        // 5. Subsequent Gmail login logs straight into existing user without duplicate account
        auth()->logout();
        $this->withSession(['auth_google_oauth_state' => 'valid-state-3', 'auth_google_locale' => 'id'])
            ->get('/auth/google/callback?state=valid-state-3&code=code-3')
            ->assertRedirect('/dashboard');

        $this->assertSame(1, User::query()->where('email', 'budisantoso@gmail.com')->count());
        $this->assertAuthenticatedAs($newUser);
    }
}
