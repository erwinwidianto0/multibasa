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

        $this->get('/id/login')
            ->assertOk()
            ->assertSee('Lanjutkan dengan Google')
            ->assertSee('/id/auth/google');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee('/auth/google');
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
        $redirect = $this->get('/auth/google');
        $redirect->assertRedirect();
        $location = (string) $redirect->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('openid+email+profile', $location);

        // 2. Reject invalid state
        $this->withSession(['auth_google_oauth_state' => 'expected-state', 'auth_google_locale' => 'en'])
            ->get('/auth/google/callback?state=wrong&code=abc')
            ->assertRedirect('/login')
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
            ->assertRedirect('/id/login')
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
            ->assertRedirect('/dashboard')
            ->assertSessionHas('status');

        $newUser = User::query()->where('email', 'budisantoso@gmail.com')->firstOrFail();
        $this->assertNotNull($newUser->email_verified_at);
        $this->assertSame('google-sub-12345', $newUser->google_id);
        $this->assertAuthenticatedAs($newUser);

        // 5. Subsequent Gmail login logs straight into existing user without duplicate account
        auth()->logout();
        $this->withSession(['auth_google_oauth_state' => 'valid-state-3', 'auth_google_locale' => 'id'])
            ->get('/auth/google/callback?state=valid-state-3&code=code-3')
            ->assertRedirect('/id/dashboard');

        $this->assertSame(1, User::query()->where('email', 'budisantoso@gmail.com')->count());
        $this->assertAuthenticatedAs($newUser);
    }

    public function test_existing_email_user_can_link_and_disconnect_gmail_and_login_both_ways(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-config', [
                'enabled' => '1',
                'client_id' => '999999-login.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-login-secret-xyz',
            ]);
        auth()->logout();

        $customer = User::factory()->create([
            'name' => 'Andi Wijaya',
            'email' => 'andi@perusahaan.com',
            'password' => bcrypt('OldPassword123!'),
        ]);

        // 1. Account Settings shows Connect Google button when not linked
        $this->actingAs($customer)
            ->get('/id/dashboard/profile')
            ->assertOk()
            ->assertSee('Hubungkan Akun Google')
            ->assertSee('/id/dashboard/profile/google/connect');

        // 2. Starting connect sets link-mode session and targets shared Google callback URI
        $connectResp = $this->actingAs($customer)->get('/dashboard/profile/google/connect');
        $connectResp->assertRedirect();
        $connectResp->assertSessionHas('auth_google_mode', 'link');
        $connectResp->assertSessionHas('auth_google_link_user_id', $customer->id);
        $state = (string) session('auth_google_oauth_state');
        $this->assertNotSame('', $state);

        // 3. Google callback links Gmail while keeping primary corporate email intact
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.link-token-ok',
                'expires_in' => 3600,
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-andi-999',
                'email' => 'Andi.Gmail@gmail.com',
                'email_verified' => true,
                'name' => 'Andi Wijaya',
            ], 200),
        ]);

        $this->actingAs($customer)
            ->withSession([
                'auth_google_oauth_state' => $state,
                'auth_google_locale' => 'en',
                'auth_google_mode' => 'link',
                'auth_google_link_user_id' => $customer->id,
            ])
            ->get('/auth/google/callback?state=' . $state . '&code=link-code-1')
            ->assertRedirect('/dashboard/profile')
            ->assertSessionHas('status');

        $customer->refresh();
        $this->assertSame('andi@perusahaan.com', $customer->email);
        $this->assertSame('google-sub-andi-999', $customer->google_id);
        $this->assertSame('andi.gmail@gmail.com', $customer->google_email);

        // 4. Profile page & Admin users table show linked Google email
        $this->actingAs($customer)
            ->get('/id/dashboard/profile')
            ->assertOk()
            ->assertSee('andi.gmail@gmail.com')
            ->assertSee('Putuskan Koneksi');

        $this->actingAs($this->admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Google: andi.gmail@gmail.com');

        // 5. User logs out and can log in via EITHER old email+password OR linked Gmail
        auth()->logout();
        $this->post('/login', [
            'email' => 'andi@perusahaan.com',
            'password' => 'OldPassword123!',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($customer);

        auth()->logout();
        $this->withSession([
            'auth_google_oauth_state' => 'login-after-link',
            'auth_google_locale' => 'id',
            'auth_google_mode' => 'login',
        ])
            ->get('/auth/google/callback?state=login-after-link&code=login-code-2')
            ->assertRedirect('/id/dashboard');
        $this->assertAuthenticatedAs($customer);
        $this->assertDatabaseMissing('users', ['email' => 'andi.gmail@gmail.com']);

        // 6. User can disconnect Google link cleanly
        $this->actingAs($customer)
            ->post('/dashboard/profile/google/disconnect')
            ->assertRedirect('/dashboard/profile')
            ->assertSessionHas('status');

        $customer->refresh();
        $this->assertNull($customer->google_id);
        $this->assertNull($customer->google_email);
    }

    public function test_linking_gmail_already_used_by_another_account_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-config', [
                'enabled' => '1',
                'client_id' => '999999-login.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-login-secret-xyz',
            ]);
        auth()->logout();

        User::factory()->create([
            'email' => 'existing-owner@gmail.com',
            'google_id' => 'google-sub-existing-owner',
            'google_email' => 'existing-owner@gmail.com',
        ]);

        $secondUser = User::factory()->create([
            'email' => 'second@company.com',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.conflict-token',
                'expires_in' => 3600,
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-existing-owner',
                'email' => 'existing-owner@gmail.com',
                'email_verified' => true,
                'name' => 'Existing Owner',
            ], 200),
        ]);

        $this->actingAs($secondUser)
            ->withSession([
                'auth_google_oauth_state' => 'conflict-state',
                'auth_google_locale' => 'id',
                'auth_google_mode' => 'link',
                'auth_google_link_user_id' => $secondUser->id,
            ])
            ->get('/auth/google/callback?state=conflict-state&code=conflict-code')
            ->assertRedirect('/id/dashboard/profile')
            ->assertSessionHasErrors('google');

        $secondUser->refresh();
        $this->assertNull($secondUser->google_id);
        $this->assertNull($secondUser->google_email);
    }

    public function test_admin_can_import_seo_google_credentials_in_one_click_to_enable_login(): void
    {
        SiteSetting::set('seo_gsc_client_id', 'seo-shared-client.apps.googleusercontent.com');
        SiteSetting::set('seo_gsc_client_secret', \Illuminate\Support\Facades\Crypt::encryptString('GOCSPX-seo-shared'));

        $this->actingAs($this->admin)
            ->get('/id/admin/users')
            ->assertOk()
            ->assertSee('Pakai Kredensial SEO')
            ->assertSee('/id/admin/users/google-login-import-seo');

        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-import-seo')
            ->assertRedirect('/admin/users')
            ->assertSessionHas('status');

        auth()->logout();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee('/auth/google');

        $this->get('/id/register')
            ->assertOk()
            ->assertSee('Lanjutkan dengan Google')
            ->assertSee('/id/auth/google');
    }

    public function test_missing_google_columns_are_auto_healed_on_oauth_login_and_profile(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-config', [
                'enabled' => '1',
                'client_id' => '999999-login.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-login-secret-xyz',
            ]);
        auth()->logout();

        $existingUser = User::factory()->create([
            'name' => 'Website Garut',
            'email' => 'websitegarut@gmail.com',
        ]);

        \Illuminate\Support\Facades\Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table): void {
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'google_email')) {
                $table->dropIndex(['google_email']);
                $table->dropColumn('google_email');
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'google_id')) {
                $table->dropIndex(['google_id']);
                $table->dropColumn('google_id');
            }
        });

        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'google_id'));

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.autoheal-token',
                'expires_in' => 3600,
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-websitegarut',
                'email' => 'websitegarut@gmail.com',
                'email_verified' => true,
                'name' => 'Website Garut',
            ], 200),
        ]);

        $this->withSession([
            'auth_google_oauth_state' => 'autoheal-state',
            'auth_google_locale' => 'en',
            'auth_google_mode' => 'login',
        ])
            ->get('/auth/google/callback?state=autoheal-state&code=autoheal-code')
            ->assertRedirect('/dashboard');

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('users', 'google_id'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('users', 'google_email'));

        $existingUser->refresh();
        $this->assertSame('google-sub-websitegarut', $existingUser->google_id);
        $this->assertSame('websitegarut@gmail.com', $existingUser->google_email);

        $this->actingAs($existingUser)
            ->get('/id/dashboard/profile')
            ->assertOk()
            ->assertSee('Terhubung')
            ->assertDontSee('Belum Terhubung')
            ->assertSee('Putuskan Koneksi');
    }

    public function test_super_admin_can_connect_gmail_from_admin_users_and_login_to_admin_via_gmail(): void
    {
        $this->admin->forceFill([
            'email' => 'superadmin@multibasa.com',
            'password' => bcrypt('AdminSecret99!'),
        ])->save();

        $this->actingAs($this->admin)
            ->post('/admin/users/google-login-config', [
                'enabled' => '1',
                'client_id' => '999999-login.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-login-secret-xyz',
            ]);

        // 1. Non-admin customer gets 403 on admin connect/disconnect routes
        $customer = User::factory()->create(['is_admin' => false]);
        $this->actingAs($customer)
            ->get('/admin/users/my-google/connect')
            ->assertForbidden();
        $this->actingAs($customer)
            ->post('/admin/users/my-google/disconnect')
            ->assertForbidden();

        // 2. Super Admin visits /id/admin/users and sees Connect Super Admin Gmail button
        $this->actingAs($this->admin)
            ->get('/id/admin/users')
            ->assertOk()
            ->assertSee('Hubungkan Gmail Super Admin')
            ->assertSee('/id/admin/users/my-google/connect');

        $connectResp = $this->actingAs($this->admin)->get('/admin/users/my-google/connect');
        $connectResp->assertRedirect();
        $connectResp->assertSessionHas('auth_google_mode', 'admin_link');
        $connectResp->assertSessionHas('auth_google_link_user_id', $this->admin->id);
        $state = (string) session('auth_google_oauth_state');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.admin-link-token',
                'expires_in' => 3600,
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-superadmin',
                'email' => 'owner.multibasa@gmail.com',
                'email_verified' => true,
                'name' => 'Erwin Owner',
            ], 200),
        ]);

        // 3. Callback links Gmail to Super Admin and redirects back to /admin/users
        $this->actingAs($this->admin)
            ->withSession([
                'auth_google_oauth_state' => $state,
                'auth_google_locale' => 'en',
                'auth_google_mode' => 'admin_link',
                'auth_google_link_user_id' => $this->admin->id,
            ])
            ->get('/auth/google/callback?state=' . $state . '&code=admin-code-1')
            ->assertRedirect('/admin/users')
            ->assertSessionHas('status');

        $this->admin->refresh();
        $this->assertSame('superadmin@multibasa.com', $this->admin->email);
        $this->assertSame('google-sub-superadmin', $this->admin->google_id);
        $this->assertSame('owner.multibasa@gmail.com', $this->admin->google_email);

        $this->actingAs($this->admin)
            ->get('/id/admin/users')
            ->assertOk()
            ->assertSee('owner.multibasa@gmail.com')
            ->assertSee('Putuskan Koneksi');

        // 4. Super Admin logs out and signs in with linked Gmail -> goes directly to /admin
        auth()->logout();
        $this->withSession([
            'auth_google_oauth_state' => 'admin-login-state',
            'auth_google_locale' => 'en',
            'auth_google_mode' => 'login',
        ])
            ->get('/auth/google/callback?state=admin-login-state&code=admin-login-code')
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);

        // 5. Super Admin can also still sign in with old corporate email & password
        auth()->logout();
        $this->post('/login', [
            'email' => 'superadmin@multibasa.com',
            'password' => 'AdminSecret99!',
        ])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);

        // 6. Super Admin can disconnect from /admin/users or /admin/users/{user}/edit
        $this->actingAs($this->admin)
            ->post('/admin/users/' . $this->admin->id . '/google/disconnect')
            ->assertRedirect('/admin/users/' . $this->admin->id . '/edit')
            ->assertSessionHas('status');

        $this->admin->refresh();
        $this->assertNull($this->admin->google_id);
        $this->assertNull($this->admin->google_email);
    }
}
