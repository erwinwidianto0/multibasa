<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\TestSmtpMail;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminSmtpSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_cannot_access_or_update_smtp_settings(): void
    {
        $this->get(route('admin.smtp'))->assertRedirect(route('login'));
        $this->post(route('admin.smtp.update'), [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.malicious.com',
        ])->assertRedirect(route('login'));
        $this->post(route('admin.smtp.test'), [
            'test_email' => 'victim@example.com',
        ])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_or_update_smtp_settings(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get(route('admin.smtp'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.smtp.update'), [
                'mail_mailer' => 'smtp',
                'mail_host' => 'smtp.malicious.com',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.smtp.test'), [
                'test_email' => 'victim@example.com',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_view_smtp_settings_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get(lroute('admin.smtp', [], 'id'));
        $response->assertOk();
        $response->assertSee('Pengaturan SMTP Mailer', false);
        $response->assertSee('Driver &amp; Server Koneksi', false);
        $response->assertSee('Kredensial Autentikasi SMTP', false);
        $response->assertSee('Identitas Pengirim (From)', false);
        $response->assertSee('Uji Coba Pengiriman', false);
    }

    public function test_admin_can_update_smtp_settings_and_flush_cache(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(lroute('admin.smtp.update', [], 'id'), [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.mailtrap.io',
            'mail_port' => 2525,
            'mail_username' => 'testuser123',
            'mail_password' => 'secret_pass_456',
            'mail_encryption' => 'tls',
            'mail_from_address' => 'system@multibasa.com',
            'mail_from_name' => 'MultiBasa Notifications',
        ]);

        $response->assertRedirect(lroute('admin.smtp', [], 'id'));
        $response->assertSessionHas('status', 'Konfigurasi SMTP berhasil disimpan.');

        $this->assertEquals('smtp', SiteSetting::get('mail_mailer'));
        $this->assertEquals('smtp.mailtrap.io', SiteSetting::get('mail_host'));
        $this->assertEquals('2525', SiteSetting::get('mail_port'));
        $this->assertEquals('testuser123', SiteSetting::get('mail_username'));
        $this->assertEquals('secret_pass_456', SiteSetting::get('mail_password'));
        $this->assertEquals('tls', SiteSetting::get('mail_encryption'));
        $this->assertEquals('system@multibasa.com', SiteSetting::get('mail_from_address'));
        $this->assertEquals('MultiBasa Notifications', SiteSetting::get('mail_from_name'));

        // Runtime config should be updated
        $this->assertEquals('smtp.mailtrap.io', config('mail.mailers.smtp.host'));
        $this->assertEquals(2525, config('mail.mailers.smtp.port'));
        $this->assertEquals('system@multibasa.com', config('mail.from.address'));
    }

    public function test_blank_password_does_not_wipe_existing_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        SiteSetting::set('mail_password', 'original_secret');

        $response = $this->actingAs($admin)->post(route('admin.smtp.update'), [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.googlemail.com',
            'mail_port' => 587,
            'mail_username' => 'admin@multibasa.com',
            'mail_password' => '', // Blank input
            'mail_encryption' => 'tls',
            'mail_from_address' => 'admin@multibasa.com',
            'mail_from_name' => 'MultiBasa Admin',
        ]);

        $response->assertRedirect(route('admin.smtp'));
        $this->assertEquals('original_secret', SiteSetting::get('mail_password'));
    }

    public function test_admin_can_send_test_email(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('admin.smtp.test'), [
            'test_email' => 'admin-test@multibasa.com',
        ]);

        $response->assertRedirect(route('admin.smtp'));
        $response->assertSessionHas('status');

        Mail::assertSent(TestSmtpMail::class, function (TestSmtpMail $mail) {
            return $mail->hasTo('admin-test@multibasa.com');
        });
    }

    public function test_invalid_test_email_returns_validation_error(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('admin.smtp.test'), [
            'test_email' => 'not-an-email',
        ]);

        $response->assertSessionHasErrors(['test_email']);
    }
}
