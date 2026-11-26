<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\FreeInstallation;
use App\Models\License;
use App\Models\Order;
use Illuminate\Console\Command;

final class HousekeepingCommand extends Command
{
    protected $signature = 'multibasa:housekeeping';

    protected $description = 'Expire stale pending orders (>24h, recycling 3-digit unique transfer codes), sync expired license statuses, and mark inactive free installs (>30d).';

    public function handle(): int
    {
        $now = now();

        $expiredOrders = Order::query()
            ->where('status', Order::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->update(['status' => Order::STATUS_EXPIRED]);

        $expiredLicenses = License::query()
            ->where('status', License::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->update(['status' => License::STATUS_EXPIRED]);

        $inactiveFree = 0;
        if (FreeInstallation::ensureTableExists()) {
            $inactiveFree = FreeInstallation::query()
                ->where('status', FreeInstallation::STATUS_ACTIVE)
                ->whereNotNull('last_seen_at')
                ->where('last_seen_at', '<', $now->copy()->subDays(30))
                ->update(['status' => FreeInstallation::STATUS_INACTIVE]);
        }

        if ($this->output !== null) {
            $this->info(sprintf(
                'Housekeeping selesai: %d order kedaluwarsa, %d lisensi kedaluwarsa, %d instalasi free tidak aktif.',
                $expiredOrders,
                $expiredLicenses,
                $inactiveFree
            ));
        }

        return self::SUCCESS;
    }
}
