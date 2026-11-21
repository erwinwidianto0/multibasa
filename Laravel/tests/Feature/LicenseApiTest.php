<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\License;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LicenseApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_activation_enforces_domain_quota_and_whitelists_local_staging(): void
    {
        $user = User::factory()->create();
        $personal = Plan::query()->where('slug', 'personal')->firstOrFail();

        $license = License::query()->create([
            'user_id' => $user->id,
            'plan_id' => $personal->id,
            'license_key' => 'MLBS-AAAA-BBBB-CCCC-DDDD',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 1,
            'expires_at' => now()->addYear(),
        ]);

        // 1. Activate 1st production domain -> 200 OK (1/1 used).
        $res1 = $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'domain' => 'https://www.TokoKopi.id/shop/',
            'plugin_slug' => 'multibasa-pro',
            'plugin_version' => '1.0.0',
        ]);
        $res1->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('activations_used', 1)
            ->assertJsonPath('max_activations', 1)
            ->assertJsonPath('is_local', false);

        // 2. Activate localhost, *.local, *.test, and staging.* -> ALL allowed without consuming quota!
        foreach (['http://localhost/ide/wordpress', 'http://127.0.0.1:8080', 'https://client.local', 'https://dev.toko.test', 'https://staging.tokokopi.id'] as $localUrl) {
            $resLocal = $this->postJson('/api/v1/licenses/activate', [
                'license_key' => $license->license_key,
                'domain' => $localUrl,
                'plugin_slug' => 'multibasa-pro',
            ]);
            $resLocal->assertOk()
                ->assertJsonPath('is_local', true)
                ->assertJsonPath('activations_used', 1);
        }

        // 3. 2nd production domain MUST be rejected with 409 activation_limit_reached.
        $res2 = $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'domain' => 'https://situslain.com',
            'plugin_slug' => 'multibasa-pro',
        ]);
        $res2->assertStatus(409)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('code', 'activation_limit_reached');

        // 4. Deactivate 1st production domain -> frees slot immediately.
        $deact = $this->postJson('/api/v1/licenses/deactivate', [
            'license_key' => $license->license_key,
            'domain' => 'tokokopi.id',
            'plugin_slug' => 'multibasa-pro',
        ]);
        $deact->assertOk()->assertJsonPath('activations_used', 0);

        // 5. Now 2nd production domain activates cleanly!
        $res3 = $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $license->license_key,
            'domain' => 'https://situslain.com',
            'plugin_slug' => 'multibasa-pro',
        ]);
        $res3->assertOk()->assertJsonPath('activations_used', 1);
    }

    public function test_expired_license_is_rejected_and_release_download_requires_valid_signature(): void
    {
        Storage::fake('releases');
        Storage::disk('releases')->put('multibasa-pro/multibasa-pro-1.1.0.zip', 'fake-zip-binary-content');

        $release = PluginRelease::query()->create([
            'plugin_slug' => 'multibasa-pro',
            'version' => '1.1.0',
            'zip_path' => 'multibasa-pro/multibasa-pro-1.1.0.zip',
            'sha256' => hash('sha256', 'fake-zip-binary-content'),
            'requires_wp' => '6.4',
            'tested_up_to' => '6.8',
            'requires_php' => '8.0',
            'changelog_html' => '<h4>1.1.0</h4><ul><li>Update test</li></ul>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $user = User::factory()->create();
        $business = Plan::query()->where('slug', 'business')->firstOrFail();

        $activeLicense = License::query()->create([
            'user_id' => $user->id,
            'plan_id' => $business->id,
            'license_key' => 'MLBS-ACTV-1111-2222-3333',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 5,
            'expires_at' => now()->addYear(),
        ]);

        // Activate domain first
        $this->postJson('/api/v1/licenses/activate', [
            'license_key' => $activeLicense->license_key,
            'domain' => 'tokosaya.id',
            'plugin_slug' => 'multibasa-pro',
        ])->assertOk();

        // Check update -> gets temporary signed download URL
        $check = $this->postJson('/api/v1/releases/check', [
            'license_key' => $activeLicense->license_key,
            'domain' => 'tokosaya.id',
            'plugin_slug' => 'multibasa-pro',
            'current_version' => '1.0.0',
        ]);
        $check->assertOk()
            ->assertJsonPath('new_version', '1.1.0');

        $downloadUrl = (string) $check->json('download_url');
        $this->assertNotEmpty($downloadUrl);

        // Signed URL succeeds (200)
        $this->get($downloadUrl)->assertOk();

        // Tampered or unsigned URL returns 403 Forbidden
        $this->get('/api/v1/releases/download/'.$release->id)->assertStatus(403);
        $this->get($downloadUrl.'tampered')->assertStatus(403);

        // Expired license returns 403 on validate & empty download_url on check
        $expiredLicense = License::query()->create([
            'user_id' => $user->id,
            'plan_id' => $business->id,
            'license_key' => 'MLBS-EXPD-9999-8888-7777',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 5,
            'expires_at' => now()->subDay(),
        ]);

        $this->postJson('/api/v1/licenses/validate', [
            'license_key' => $expiredLicense->license_key,
            'domain' => 'tokosaya.id',
            'plugin_slug' => 'multibasa-pro',
        ])->assertStatus(403)->assertJsonPath('status', 'expired');

        $expiredCheck = $this->postJson('/api/v1/releases/check', [
            'license_key' => $expiredLicense->license_key,
            'domain' => 'tokosaya.id',
            'plugin_slug' => 'multibasa-pro',
        ]);
        $expiredCheck->assertOk()->assertJsonPath('download_url', '');
    }
}
