<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FreeInstallation;
use App\Models\License;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TelemetryAndFreeMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_telemetry_ping_creates_updates_and_validates_payload(): void
    {
        $hash = hash('sha256', 'https://toko-umkm.id');

        $invalidHash = $this->postJson('/api/v1/telemetry/ping', [
            'site_hash' => 'not-a-sha256',
            'domain' => 'https://toko-umkm.id',
        ]);
        $invalidHash->assertStatus(422);

        $invalidDomain = $this->postJson('/api/v1/telemetry/ping', [
            'site_hash' => $hash,
            'domain' => '///',
        ]);
        $invalidDomain->assertStatus(422)
            ->assertJsonPath('code', 'invalid_domain');

        $first = $this->postJson('/api/v1/telemetry/ping', [
            'site_hash' => $hash,
            'domain' => 'https://www.Toko-UMKM.id/',
            'edition' => 'free',
            'plugin_version' => '1.0.0',
            'wp_version' => '6.8',
            'php_version' => '8.2',
            'default_locale' => 'id_ID',
            'target_locales_count' => 1,
            'ai_provider' => 'gemini',
            'status' => 'active',
        ]);

        $first->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'active');

        $this->assertDatabaseHas('free_installations', [
            'site_hash' => $hash,
            'domain' => 'toko-umkm.id',
            'is_local' => 0,
            'edition' => 'free',
            'plugin_version' => '1.0.0',
            'ai_provider' => 'gemini',
            'status' => 'active',
        ]);

        // Local staging ping updates stack metadata cleanly.
        $localHash = hash('sha256', 'http://localhost/wp');
        $this->postJson('/api/v1/telemetry/ping', [
            'site_hash' => $localHash,
            'domain' => 'http://localhost/wp',
            'edition' => 'free',
            'plugin_version' => '1.0.1',
            'wp_version' => '6.8',
            'php_version' => '8.3',
            'default_locale' => 'en_US',
            'target_locales_count' => 1,
            'ai_provider' => 'deepl',
        ])->assertOk()->assertJsonPath('status', 'active');

        $this->assertDatabaseHas('free_installations', [
            'site_hash' => $localHash,
            'domain' => 'localhost',
            'is_local' => 1,
            'plugin_version' => '1.0.1',
        ]);
    }

    public function test_telemetry_opt_out_permanently_deletes_site_record(): void
    {
        $hash = hash('sha256', 'https://hapus-saya.id');

        $this->postJson('/api/v1/telemetry/ping', [
            'site_hash' => $hash,
            'domain' => 'https://hapus-saya.id',
            'plugin_version' => '1.0.0',
        ])->assertOk();

        $this->assertDatabaseHas('free_installations', [
            'site_hash' => $hash,
        ]);

        $optOut = $this->postJson('/api/v1/telemetry/opt-out', [
            'site_hash' => $hash,
        ]);
        $optOut->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('free_installations', [
            'site_hash' => $hash,
        ]);
    }

    public function test_activating_pro_license_marks_free_installation_as_upgraded(): void
    {
        $hash = hash('sha256', 'https://upgrade-shop.id');
        $this->postJson('/api/v1/telemetry/ping', [
            'site_hash' => $hash,
            'domain' => 'https://www.upgrade-shop.id',
            'edition' => 'free',
            'plugin_version' => '1.0.0',
        ])->assertOk();

        $user = User::factory()->create();
        $personal = Plan::query()->where('slug', 'personal')->firstOrFail();
        $license = License::query()->create([
            'user_id' => $user->id,
            'plan_id' => $personal->id,
            'license_key' => 'MLBS-UPGR-1111-2222-3333',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 1,
            'expires_at' => now()->addYear(),
        ]);

        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'domain' => 'https://upgrade-shop.id',
            'plugin_slug' => 'multibasa-pro',
            'plugin_version' => '1.0.0',
        ])->assertOk();

        $this->assertDatabaseHas('free_installations', [
            'site_hash' => $hash,
            'status' => FreeInstallation::STATUS_UPGRADED,
        ]);

        // Subsequent pings from that domain stay marked as upgraded.
        $this->postJson('/api/v1/telemetry/ping', [
            'site_hash' => $hash,
            'domain' => 'https://upgrade-shop.id',
            'edition' => 'pro',
            'plugin_version' => '1.0.0',
        ])->assertOk()->assertJsonPath('status', FreeInstallation::STATUS_UPGRADED);
    }

    public function test_housekeeping_marks_stale_free_installations_inactive(): void
    {
        $stale = FreeInstallation::query()->create([
            'site_hash' => hash('sha256', 'https://stale-site.id'),
            'domain' => 'stale-site.id',
            'is_local' => false,
            'edition' => 'free',
            'plugin_version' => '1.0.0',
            'status' => FreeInstallation::STATUS_ACTIVE,
            'first_seen_at' => now()->subDays(45),
            'last_seen_at' => now()->subDays(31),
        ]);

        $fresh = FreeInstallation::query()->create([
            'site_hash' => hash('sha256', 'https://fresh-site.id'),
            'domain' => 'fresh-site.id',
            'is_local' => false,
            'edition' => 'free',
            'plugin_version' => '1.0.0',
            'status' => FreeInstallation::STATUS_ACTIVE,
            'first_seen_at' => now()->subDays(5),
            'last_seen_at' => now()->subDays(2),
        ]);

        (new \App\Console\Commands\HousekeepingCommand())->handle();

        $this->assertSame(FreeInstallation::STATUS_INACTIVE, $stale->fresh()?->status);
        $this->assertSame(FreeInstallation::STATUS_ACTIVE, $fresh->fresh()?->status);
    }

    public function test_public_download_increments_anonymous_counter(): void
    {
        Storage::fake('releases');
        Storage::disk('releases')->put('multibasa-pro-1.0.0.zip', 'dummy-zip-content');

        PluginRelease::query()->create([
            'plugin_slug' => 'multibasa-pro',
            'version' => '1.0.0',
            'zip_path' => 'multibasa-pro-1.0.0.zip',
            'sha256' => hash('sha256', 'dummy-zip-content'),
            'requires_wp' => '6.4',
            'tested_up_to' => '6.8',
            'requires_php' => '8.0',
            'changelog_html' => '<h4>1.0.0</h4><ul><li>Release test</li></ul>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->assertSame('0', (string) SiteSetting::get('free_downloads_total', '0'));

        $this->get('/download')->assertRedirect('https://wordpress.org/plugins/multibasa/');
        $this->get('/download')->assertRedirect('https://wordpress.org/plugins/multibasa/');

        $this->assertSame('2', (string) SiteSetting::get('free_downloads_total', '0'));
        $this->assertNotNull(SiteSetting::get('free_downloads_last_at'));
    }

    public function test_admin_licenses_free_tab_filters_and_delete(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $prod = FreeInstallation::query()->create([
            'site_hash' => hash('sha256', 'https://bisnis-produk.id'),
            'domain' => 'bisnis-produk.id',
            'is_local' => false,
            'edition' => 'free',
            'plugin_version' => '1.0.0',
            'wp_version' => '6.8',
            'php_version' => '8.2',
            'default_locale' => 'id_ID',
            'target_locales_count' => 1,
            'ai_provider' => 'gemini',
            'status' => FreeInstallation::STATUS_ACTIVE,
            'first_seen_at' => now()->subDays(3),
            'last_seen_at' => now(),
        ]);

        $local = FreeInstallation::query()->create([
            'site_hash' => hash('sha256', 'http://staging.local'),
            'domain' => 'staging.local',
            'is_local' => true,
            'edition' => 'free',
            'plugin_version' => '0.9.9',
            'wp_version' => '6.7',
            'php_version' => '8.1',
            'default_locale' => 'en_US',
            'target_locales_count' => 1,
            'ai_provider' => 'deepl',
            'status' => FreeInstallation::STATUS_INACTIVE,
            'first_seen_at' => now()->subDays(40),
            'last_seen_at' => now()->subDays(35),
        ]);

        // Pro tab renders cleanly.
        $this->actingAs($admin)
            ->get('/id/admin/licenses?tab=pro')
            ->assertOk()
            ->assertSee('Lisensi Pro (Berbayar)')
            ->assertSee('Terbitkan lisensi manual');

        // Free tab displays both entries + filters accurately.
        $this->actingAs($admin)
            ->get('/id/admin/licenses?tab=free')
            ->assertOk()
            ->assertSee('Instalasi Gratis (Free Opt-In)')
            ->assertSee('bisnis-produk.id')
            ->assertSee('staging.local');

        $this->actingAs($admin)
            ->get('/id/admin/licenses?tab=free&fenv=production&fstatus=active&fq=bisnis&fversion=1.0.0')
            ->assertOk()
            ->assertSee('bisnis-produk.id')
            ->assertDontSee('staging.local');

        $this->actingAs($admin)
            ->delete(route('admin.licenses.free.delete', ['freeInstallation' => $local->id]))
            ->assertRedirect(route('admin.licenses', ['tab' => 'free']));

        $this->assertDatabaseMissing('free_installations', ['id' => $local->id]);
        $this->assertDatabaseHas('free_installations', ['id' => $prod->id]);
    }
}
