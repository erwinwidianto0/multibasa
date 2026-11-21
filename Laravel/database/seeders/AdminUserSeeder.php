<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = (string) config('services.multibasa.admin_email', 'admin@multibasa.id');

        User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Admin MultiBasa',
                'password' => Hash::make('Admin12345!'),
                'is_admin' => true,
                'whatsapp' => '6281200000000',
                'email_verified_at' => now(),
            ]
        );
    }
}
