<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BankAccount;
use Illuminate\Database\Seeder;

class BankAccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'bank_name' => 'BCA',
                'account_number' => '8210459901',
                'account_holder' => 'PT MultiBasa Digital Nusantara',
                'branch' => 'KCU Jakarta Sudirman',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'bank_name' => 'Bank Mandiri',
                'account_number' => '1310019284750',
                'account_holder' => 'PT MultiBasa Digital Nusantara',
                'branch' => 'KC Bandung Asia Afrika',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'bank_name' => 'BRI',
                'account_number' => '041201000849501',
                'account_holder' => 'PT MultiBasa Digital Nusantara',
                'branch' => 'KC Surabaya Tunjungan',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($accounts as $acc) {
            BankAccount::query()->updateOrCreate(
                ['bank_name' => $acc['bank_name'], 'account_number' => $acc['account_number']],
                $acc
            );
        }
    }
}
