<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Mail\ContactReplyMail;
use App\Models\AppNotification;
use App\Models\ContactMessage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\MailConfigService;
use App\Services\NotificationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormAndInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::flushCache();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_contact_pages_render_contact_form_in_id_and_en(): void
    {
        $this->get('/kontak')
            ->assertOk()
            ->assertSee('Kirim pesan langsung ke tim kami')
            ->assertSee('action="' . url('/kontak') . '"', false);

        $this->get('/en/contact')
            ->assertOk()
            ->assertSee('Send a message directly to our team')
            ->assertSee('action="' . url('/en/contact') . '"', false);
    }

    public function test_submitting_contact_form_sends_to_smtp_admin_email_saves_db_and_notifies_admin(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'is_admin' => true,
            'email' => 'owner@multibasa.com',
        ]);

        SiteSetting::set('mail_mailer', 'smtp');
        SiteSetting::set('mail_host', 'smtp.multibasa.test');
        SiteSetting::set('mail_port', '587');
        SiteSetting::set('mail_from_address', 'noreply@multibasa.com');
        SiteSetting::set('contact_recipient_email', 'inbox-admin@multibasa.com');

        $response = $this->post('/kontak', [
            'name' => 'Budi Santoso',
            'email' => 'budi@client.co.id',
            'whatsapp' => '+6281234567890',
            'category' => 'support',
            'subject' => 'Bantuan Konfigurasi Elementor',
            'message' => 'Halo tim MultiBasa, saya butuh panduan cepat untuk halaman Elementor v4.',
            'website' => '',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('status');

        $record = ContactMessage::query()->first();
        $this->assertNotNull($record);
        $this->assertSame('Budi Santoso', $record->name);
        $this->assertSame('budi@client.co.id', $record->email);
        $this->assertSame('support', $record->category);
        $this->assertSame('id', $record->locale);
        $this->assertSame(ContactMessage::STATUS_UNREAD, $record->status);
        $this->assertSame('inbox-admin@multibasa.com', $record->recipient_email);
        $this->assertTrue($record->mail_sent);
        $this->assertNull($record->mail_error);

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) use ($record): bool {
            return $mail->hasTo('inbox-admin@multibasa.com')
                && $mail->hasReplyTo('budi@client.co.id', 'Budi Santoso')
                && $mail->contactMessage->id === $record->id;
        });

        $notif = AppNotification::query()
            ->where('audience', AppNotification::AUDIENCE_ADMIN)
            ->where('user_id', $admin->id)
            ->where('category', 'contact')
            ->first();
        $this->assertNotNull($notif);
        $this->assertSame('notifications.admin_contact_title', $notif->meta['i18n']['title_key'] ?? null);
    }

    public function test_recipient_resolver_falls_back_intelligently_across_smtp_and_admin_settings(): void
    {
        $admin = User::query()->where('is_admin', true)->orderBy('id')->firstOrFail();

        // 1. Human mail_from_address takes precedence over noreply or username when explicit recipient is blank
        SiteSetting::set('contact_recipient_email', null);
        SiteSetting::set('mail_from_address', 'helpdesk@multibasa.com');
        SiteSetting::set('mail_username', 'mailer@multibasa.com');
        $this->assertSame('helpdesk@multibasa.com', MailConfigService::resolveAdminRecipient());

        // 2. When mail_from_address is noreply@ and mail_username is an email inbox, prefer mail_username
        SiteSetting::set('mail_from_address', 'noreply@multibasa.com');
        SiteSetting::set('mail_username', 'smtp-inbox@gmail.com');
        $this->assertSame('smtp-inbox@gmail.com', MailConfigService::resolveAdminRecipient());

        // 3. When mail_username is an API token ("resend") and from is noreply@, fallback to first Admin user
        SiteSetting::set('mail_username', 'resend');
        $this->assertSame($admin->email, MailConfigService::resolveAdminRecipient());

        // 4. Explicit contact_recipient_email updated via /admin/settings/smtp always wins
        $this->actingAs($admin)->post(route('admin.smtp.update'), [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.resend.com',
            'mail_port' => 587,
            'mail_username' => 'resend',
            'mail_encryption' => 'tls',
            'mail_from_address' => 'noreply@multibasa.com',
            'mail_from_name' => 'MultiBasa',
            'contact_recipient_email' => 'ceo-inbox@multibasa.com',
        ])->assertRedirect(route('admin.smtp'));

        $this->assertSame('ceo-inbox@multibasa.com', MailConfigService::resolveAdminRecipient());
    }

    public function test_english_contact_submission_honeypot_and_rate_limit(): void
    {
        Mail::fake();

        // Honeypot spam must not create DB records or dispatch emails
        $spamRes = $this->post('/en/contact', [
            'name' => 'Spam Bot',
            'email' => 'bot@spam.invalid',
            'category' => 'general',
            'subject' => 'Buy cheap SEO links',
            'message' => 'This automated message should be silently discarded by the honeypot.',
            'website' => 'https://spam.invalid',
        ]);

        $spamRes->assertRedirect('/en/contact');
        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingSent();

        // Legitimate English submission
        $okRes = $this->post('/en/contact', [
            'name' => 'Oliver Grant',
            'email' => 'oliver@londonagency.co.uk',
            'category' => 'sales',
            'subject' => 'Agency Multi-Site Licensing Question',
            'message' => 'Hello, does the Agency lifetime tier cover client staging domains in the UK?',
        ]);

        $okRes->assertRedirect('/en/contact');
        $msg = ContactMessage::query()->firstOrFail();
        $this->assertSame('en', $msg->locale);
        $this->assertTrue($msg->mail_sent);
        Mail::assertSent(ContactMessageMail::class);

        // Rate limit: 4 more allowed (total 5 real hits from IP 127.0.0.1), 6th hits 429
        for ($i = 0; $i < 3; $i++) {
            $this->post('/en/contact', [
                'name' => 'Oliver Grant',
                'email' => 'oliver@londonagency.co.uk',
                'category' => 'sales',
                'subject' => 'Follow up #' . $i,
                'message' => 'Quick follow-up question regarding agency licensing terms #' . $i,
            ])->assertRedirect('/en/contact');
        }

        $this->post('/en/contact', [
            'name' => 'Oliver Grant',
            'email' => 'oliver@londonagency.co.uk',
            'category' => 'sales',
            'subject' => 'Rate limited attempt',
            'message' => 'This 6th request in one minute must hit the rate limiter cleanly.',
        ])->assertStatus(429);
    }

    public function test_smtp_exception_still_persists_message_cleanly_for_admin_reading(): void
    {
        $admin = User::query()->where('is_admin', true)->orderBy('id')->firstOrFail();

        // Point to unreachable SMTP port on localhost so Symfony Mailer throws TransportException
        SiteSetting::set('mail_mailer', 'smtp');
        SiteSetting::set('mail_host', '127.0.0.1');
        SiteSetting::set('mail_port', '19999');
        SiteSetting::set('mail_encryption', 'none');
        SiteSetting::set('contact_recipient_email', 'admin@multibasa.com');

        $response = $this->post('/kontak', [
            'name' => 'Sari Wijaya',
            'email' => 'sari@toko.id',
            'category' => 'billing',
            'subject' => 'Konfirmasi Invoice',
            'message' => 'Saya sudah melakukan transfer bank dan ingin memastikan status aktivasi lisensi.',
        ]);

        $response->assertRedirect(route('contact'));

        $record = ContactMessage::query()->firstOrFail();
        $this->assertFalse($record->mail_sent);
        $this->assertNotEmpty($record->mail_error);
        $this->assertSame('admin@multibasa.com', $record->recipient_email);

        // Admin can still read full message & see SMTP error in Inbox UI
        $this->actingAs($admin)
            ->get('/admin/messages/' . $record->id)
            ->assertOk()
            ->assertSee('Sari Wijaya')
            ->assertSee('Konfirmasi Invoice')
            ->assertSee('Gagal / Tertunda');
    }

    public function test_admin_inbox_authorization_mark_read_reply_status_badge_and_delete(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Support Lead']);
        $customer = User::factory()->create(['is_admin' => false, 'name' => 'Regular Customer']);

        $msg = ContactMessage::query()->create([
            'user_id' => $customer->id,
            'name' => 'Claire Bennett',
            'email' => 'claire@studio.co.uk',
            'whatsapp' => '+447700900123',
            'category' => 'bug',
            'subject' => 'RTL switcher alignment query',
            'message' => 'We noticed a small spacing nuance on RTL mobile menus.',
            'locale' => 'en',
            'status' => ContactMessage::STATUS_UNREAD,
            'recipient_email' => 'support@multibasa.com',
            'mail_sent' => true,
        ]);

        // Guests & non-admins blocked from inbox routes
        $this->get('/admin/messages')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin/messages')->assertForbidden();
        $this->actingAs($customer)->get('/admin/messages/' . $msg->id)->assertForbidden();
        $this->actingAs($customer)->post('/admin/messages/' . $msg->id . '/reply', ['reply_body' => 'Hi'])->assertForbidden();
        $this->actingAs($customer)->delete('/admin/messages/' . $msg->id)->assertForbidden();

        // Unread badge before opening message
        $badgesBefore = app(NotificationService::class)->getAdminSidebarBadges($admin);
        $this->assertSame(1, $badgesBefore['admin.messages']['count']);

        // Admin inbox list in ID and EN
        $this->actingAs($admin)
            ->get('/en/admin/messages')
            ->assertOk()
            ->assertSee('Claire Bennett')
            ->assertSee('RTL switcher alignment query');

        // Opening message auto-marks it read
        $this->actingAs($admin)
            ->get('/en/admin/messages/' . $msg->id)
            ->assertOk()
            ->assertSee('We noticed a small spacing nuance on RTL mobile menus.');

        $msg->refresh();
        $this->assertSame(ContactMessage::STATUS_READ, $msg->status);
        $this->assertNotNull($msg->read_at);

        $badgesAfterRead = app(NotificationService::class)->getAdminSidebarBadges($admin);
        $this->assertSame(0, $badgesAfterRead['admin.messages']['count']);

        // Admin saves internal status + note
        $this->actingAs($admin)
            ->post('/en/admin/messages/' . $msg->id . '/status', [
                'status' => ContactMessage::STATUS_READ,
                'admin_notes' => 'Reproduced on iPhone SE viewport.',
            ])
            ->assertRedirect('/en/admin/messages/' . $msg->id);

        $this->assertSame('Reproduced on iPhone SE viewport.', $msg->fresh()->admin_notes);

        // Admin sends reply via SMTP -> uses message's locale ('en')
        $this->actingAs($admin)
            ->post('/en/admin/messages/' . $msg->id . '/reply', [
                'reply_body' => 'Thank you Claire! We have patched the RTL spacing in the latest release.',
            ])
            ->assertRedirect('/en/admin/messages/' . $msg->id);

        $msg->refresh();
        $this->assertSame(ContactMessage::STATUS_REPLIED, $msg->status);
        $this->assertSame($admin->id, $msg->replied_by);
        $this->assertNotNull($msg->replied_at);

        Mail::assertSent(ContactReplyMail::class, function (ContactReplyMail $mail): bool {
            return $mail->hasTo('claire@studio.co.uk')
                && str_contains($mail->render(), 'Here is our official response')
                && str_contains($mail->render(), 'Thank you Claire!');
        });

        // Admin deletes message cleanly
        $this->actingAs($admin)
            ->delete('/en/admin/messages/' . $msg->id)
            ->assertRedirect('/en/admin/messages');

        $this->assertNull(ContactMessage::query()->find($msg->id));
    }
}
