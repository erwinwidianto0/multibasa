<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\Plan;
use App\Models\PlanTranslation;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AutoHealMissingTranslationsSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::flushCache();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_cpanel_deploy_missing_translation_tables_auto_heal_on_first_storefront_hit(): void
    {
        // Simulate cPanel state right after git pull before php artisan migrate has executed
        Schema::dropIfExists('plan_translations');
        Schema::dropIfExists('guide_translations');
        Schema::dropIfExists('guide_category_translations');
        Schema::dropIfExists('contact_messages');

        DB::table('migrations')->whereIn('migration', [
            '2026_11_28_000001_create_multilingual_content_translations_tables',
            '2026_11_28_000002_create_contact_messages_table',
        ])->delete();

        SiteSetting::set(Guide::SEED_EN_FLAG_KEY, '0');
        Guide::resetSchemaCache();
        GuideCategory::resetSchemaCache();
        Plan::resetSchemaCache();

        $this->assertFalse(Schema::hasTable('plan_translations'));
        $this->assertFalse(Schema::hasTable('guide_translations'));
        $this->assertFalse(Schema::hasTable('contact_messages'));

        // First request to GET / (StorefrontController@home) must auto-migrate & render 200 without 1146 QueryException
        $this->get('/')->assertOk();

        $this->assertTrue(Schema::hasTable('plan_translations'));
        $this->assertTrue(Schema::hasTable('guide_translations'));
        $this->assertTrue(Schema::hasTable('guide_category_translations'));
        $this->assertTrue(Schema::hasTable('contact_messages'));
        $this->assertGreaterThan(0, PlanTranslation::query()->where('locale', 'en')->count());

        // Subsequent EN & ID & portal pages also render 200 cleanly
        $this->get('/')->assertOk();
        $this->get('/pricing')->assertOk();
        $this->get('/docs')->assertOk();
        $this->get('/id')->assertOk();
        $this->get('/id/harga')->assertOk();
        $this->get('/id/panduan')->assertOk();

        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/id/dashboard')->assertOk();
    }

    public function test_controllers_never_crash_even_if_plan_translations_table_remains_absent(): void
    {
        // Keep the migration marked done so ensureBootstrapped() does not auto-create the dropped table,
        // proving the fallback ->with(Plan::translationRelations()) guard works even if DDL permissions fail.
        Schema::dropIfExists('plan_translations');
        Plan::resetSchemaCache();
        Guide::resetSchemaCache();
        GuideCategory::resetSchemaCache();

        $this->assertFalse(Schema::hasTable('plan_translations'));
        $this->assertSame([], Plan::translationRelations());

        // Must render 200 cleanly using base plans without throwing QueryException 1146
        $this->get('/')->assertOk();
        $this->get('/pricing')->assertOk();
        $this->get('/id/harga')->assertOk();

        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
