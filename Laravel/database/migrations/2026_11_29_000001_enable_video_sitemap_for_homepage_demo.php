<?php

declare(strict_types=1);

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('site_settings')) {
            return;
        }

        $now = now();
        $existing = DB::table('site_settings')->where('key', 'seo_mod_video_sitemap')->first();
        if ($existing) {
            DB::table('site_settings')
                ->where('key', 'seo_mod_video_sitemap')
                ->update(['value' => '1', 'updated_at' => $now]);
        } else {
            DB::table('site_settings')->insert([
                'key' => 'seo_mod_video_sitemap',
                'value' => '1',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        SiteSetting::flushCache();
    }

    public function down(): void
    {
        // Non-destructive: retain video sitemap toggle state on rollback.
    }
};
