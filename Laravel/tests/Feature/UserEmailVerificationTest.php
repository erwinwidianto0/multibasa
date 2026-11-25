<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\VerifyEmailAddressMail;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class UserEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_registration_dispatches_verification_email(): void
    {
        Mail::fake();

        $response = $this->post(route('register.submit'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@multibasa.id',
            'whatsapp' => '081234567890',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'budi@multibasa.id')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);

        Mail::assertSent(VerifyEmailAddressMail::class, function (VerifyEmailAddressMail $mail) use ($user) {
            return $mail->hasTo('budi@multibasa.id') && str_contains($mail->verificationUrl, (string) $user->id);
        });
    }

    public function test_user_can_verify_email_via_valid_signed_url(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this->actingAs($user)->get($verificationUrl);
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status', 'Alamat email Anda berhasil diverifikasi. Terima kasih!');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_guest_can_verify_email_and_be_redirected_to_login(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this->get($verificationUrl);
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Alamat email Anda berhasil diverifikasi. Silakan masuk ke akun Anda.');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_invalid_signature_is_rejected_with_403(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $tamperedUrl = route('verification.verify', [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
            'signature' => 'invalid_signature_string',
        ]);

        $this->actingAs($user)->get($tamperedUrl)->assertForbidden();
    }

    public function test_user_can_resend_verification_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->post(route('verification.send'));
        $response->assertRedirect();
        $response->assertSessionHas('status');

        Mail::assertSent(VerifyEmailAddressMail::class, function (VerifyEmailAddressMail $mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }

    public function test_portal_shows_verification_banner_when_unverified(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Email belum diverifikasi (' . $user->email . ').', false);
        $response->assertSee('Belum Verifikasi', false);
        $response->assertSee('Kirim Ulang Email', false);

        $securityResponse = $this->actingAs($user)->get(route('portal.security'));
        $securityResponse->assertOk();
        $securityResponse->assertSee('Belum Verifikasi', false);

        // When verified, status pill switches to Terverifikasi and banner disappears
        $user->markEmailAsVerified();
        $verifiedResponse = $this->actingAs($user)->get(route('dashboard'));
        $verifiedResponse->assertSee('Terverifikasi', false);
        $verifiedResponse->assertDontSee('Belum Verifikasi', false);
        $verifiedResponse->assertDontSee('Email belum diverifikasi', false);

        $verifiedSecurityResponse = $this->actingAs($user)->get(route('portal.security'));
        $verifiedSecurityResponse->assertSee('Terverifikasi', false);
    }
}
