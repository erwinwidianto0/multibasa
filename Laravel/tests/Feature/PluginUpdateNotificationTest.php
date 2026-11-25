<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\PluginUpdateNotificationMail;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PluginUpdateNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('releases');
    }

    private function createRelease(array $attributes = []): PluginRelease
    {
        return PluginRelease::query()->create(array_merge([
            'plugin_slug' => 'multibasa-pro',
            'version' => '1.0.' . rand(10, 9999),
            'zip_path' => 'multibasa-pro/multibasa-pro-test.zip',
            'sha256' => hash('sha256', (string) rand()),
            'requires_wp' => '6.4',
            'tested_up_to' => '6.8',
            'requires_php' => '8.0',
            'changelog_html' => '<p>Changelog test</p>',
            'is_published' => true,
            'published_at' => now(),
        ], $attributes));
    }

    public function test_guest_and_non_admin_cannot_trigger_release_notification(): void
    {
        $release = $this->createRelease(['is_published' => true]);

        $this->post(route('admin.releases.notify', $release->id), ['target' => 'all'])
            ->assertRedirect(route('login'));

        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)
            ->post(route('admin.releases.notify', $release->id), ['target' => 'all'])
            ->assertForbidden();
    }

    public function test_admin_cannot_notify_draft_release(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $release = $this->createRelease(['is_published' => false]);

        $response = $this->actingAs($admin)
            ->post(route('admin.releases.notify', $release->id), ['target' => 'all']);

        $response->assertRedirect();
        $response->assertSessionHasErrors('notify');
    }

    public function test_admin_can_broadcast_release_notification_to_all_users(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create(['name' => 'User Satu', 'email' => 'user1@multibasa.id']);
        $user2 = User::factory()->create(['name' => 'User Dua', 'email' => 'user2@multibasa.id']);

        $release = $this->createRelease([
            'version' => '1.5.0',
            'is_published' => true,
            'changelog_html' => '<p>Fitur baru penerjemahan Gutenberg.</p>',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.releases.notify', $release->id), ['target' => 'all']);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        Mail::assertSent(PluginUpdateNotificationMail::class, function (PluginUpdateNotificationMail $mail) use ($release) {
            return $mail->hasTo('user1@multibasa.id') && $mail->release->version === $release->version;
        });

        Mail::assertSent(PluginUpdateNotificationMail::class, function (PluginUpdateNotificationMail $mail) use ($release) {
            return $mail->hasTo('user2@multibasa.id') && $mail->release->version === $release->version;
        });

        $this->assertNotNull($release->fresh()->notified_at);
        $this->assertGreaterThan(0, $release->fresh()->notified_count);
    }

    public function test_admin_can_broadcast_release_notification_to_licensed_users_only(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true]);

        // User with license
        $licensedUser = User::factory()->create(['email' => 'licensed@multibasa.id']);
        $plan = Plan::query()->first() ?? Plan::query()->create([
            'slug' => 'personal',
            'name' => 'Personal',
            'price' => 199000,
            'max_activations' => 1,
            'billing_cycle' => 'yearly',
            'features' => ['all'],
            'is_active' => true,
        ]);

        $order = Order::query()->create([
            'order_number' => 'ORD-' . strtoupper(Str::random(8)),
            'user_id' => $licensedUser->id,
            'plan_id' => $plan->id,
            'amount_idr' => 199000,
            'payable_amount_idr' => 199000,
            'gateway' => 'midtrans',
            'status' => Order::STATUS_PAID,
            'customer_name' => $licensedUser->name,
            'customer_email' => $licensedUser->email,
        ]);

        License::query()->create([
            'user_id' => $licensedUser->id,
            'plan_id' => $plan->id,
            'order_id' => $order->id,
            'license_key' => 'MLBS-' . strtoupper(Str::random(16)),
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 1,
            'activations_used' => 0,
            'expires_at' => now()->addYear(),
        ]);

        // User without license
        $unlicensedUser = User::factory()->create(['email' => 'unlicensed@multibasa.id']);

        $release = $this->createRelease([
            'version' => '1.6.0',
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.releases.notify', $release->id), ['target' => 'licensed']);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        Mail::assertSent(PluginUpdateNotificationMail::class, function (PluginUpdateNotificationMail $mail) {
            return $mail->hasTo('licensed@multibasa.id');
        });

        Mail::assertNotSent(PluginUpdateNotificationMail::class, function (PluginUpdateNotificationMail $mail) {
            return $mail->hasTo('unlicensed@multibasa.id');
        });
    }

    public function test_upload_release_can_auto_notify_users_when_checkbox_is_checked(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['email' => 'klien@multibasa.id']);

        $zip = UploadedFile::fake()->create('multibasa-pro-2.0.0.zip', 500, 'application/zip');

        $response = $this->actingAs($admin)->post(route('admin.releases.store'), [
            'plugin_slug' => 'multibasa-pro',
            'version' => '2.0.0',
            'changelog_html' => '<p>Major update v2.0</p>',
            'zip_file' => $zip,
            'is_published' => '1',
            'notify_users' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $release = PluginRelease::where('version', '2.0.0')->first();
        $this->assertNotNull($release);
        $this->assertTrue($release->is_published);
        $this->assertNotNull($release->notified_at);
        $this->assertGreaterThan(0, $release->notified_count);

        Mail::assertSent(PluginUpdateNotificationMail::class, function (PluginUpdateNotificationMail $mail) {
            return $mail->hasTo('klien@multibasa.id');
        });
    }
}
