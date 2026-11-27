<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            BankAccountSeeder::class,
            AdminUserSeeder::class,
            GuideSeeder::class,
            MultilingualContentSeeder::class,
        ]);
    }
}
