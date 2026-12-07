<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\PasswordResetLinkMail;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminCacheSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_cannot_access_or_clear_cache(): void
    {
        $this->get(route('admin.cache'))->assertRedirect(route('login'));
        $this->post(route('admin.cache.clear'), ['type' => 'all'])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_or_clear_cache(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get(route('admin.cache'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.cache.clear'), ['type' => 'all'])
            ->assertForbidden();
    }

    public function test_admin_can_view_cache_settings_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get(lroute('admin.cache', [], 'id'));

        $response->assertOk();
        $response->assertSee('Manajemen Cache Sistem', false);
        $response->assertSee('Bersihkan Seluruh Cache Sistem', false);
        $response->assertSee('Cache Konfigurasi', false);
        $response->assertSee('Cache Rute URL', false);
        $response->assertSee('Cache Tampilan', false);
        $response->assertSee('Cache Aplikasi &amp; Pengaturan DB', false);
    }

    public function test_admin_can_clear_all_cache(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        SiteSetting::set('test_cache_key', 'cached_value');
        $this->assertSame('cached_value', SiteSetting::get('test_cache_key'));

        $response = $this->actingAs($admin)->post(route('admin.cache.clear'), [
            'type' => 'all',
        ]);

        $response->assertRedirect(route('admin.cache'));
        $response->assertSessionHas('status');
        $this->assertStringContainsString('optimize:clear', session('status'));
    }

    public function test_admin_can_clear_specific_cache_types(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        foreach (['views', 'routes', 'config', 'app'] as $type) {
            $response = $this->actingAs($admin)->post(route('admin.cache.clear'), [
                'type' => $type,
            ]);

            $response->assertRedirect(route('admin.cache'));
            $response->assertSessionHas('status');
        }
    }

    public function test_forgot_password_sends_email_synchronously_with_valid_smtp_config(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'resetuser@multibasa.id',
        ]);

        $response = $this->post(route('password.email'), [
            'email' => 'resetuser@multibasa.id',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        Mail::assertSent(PasswordResetLinkMail::class, function (PasswordResetLinkMail $mail) use ($user): bool {
            return $mail->hasTo('resetuser@multibasa.id') && str_contains($mail->resetUrl, 'reset-password');
        });
    }
}
