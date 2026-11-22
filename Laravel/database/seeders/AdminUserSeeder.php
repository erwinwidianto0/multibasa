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
        $adminEmail = strtolower((string) config('services.multibasa.admin_email', 'admin@multibasa.com'));
        $initialPassword = (string) config('services.multibasa.admin_initial_password', 'Admin12345!');

        $admin = User::query()->firstOrNew(['email' => $adminEmail]);
        if (! $admin->exists) {
            $admin->name = 'Admin MultiBasa';
            $admin->password = Hash::make($initialPassword !== '' ? $initialPassword : 'Admin12345!');
            $admin->whatsapp = '6281200000000';
            $admin->email_verified_at = now();
        }
        $admin->forceFill(['is_admin' => true])->save();
    }
}
