<?php

declare(strict_types=1);

namespace App\Services\Licensing;

use App\Models\License;

final class LicenseKeyGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Generate a cryptographically random, collision-free license key (MLBS-XXXX-XXXX-XXXX-XXXX).
     */
    public function generate(string $prefix = 'MLBS'): string
    {
        $alphabetLen = strlen(self::ALPHABET);

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $groups = [strtoupper($prefix)];
            for ($g = 0; $g < 4; $g++) {
                $bytes = random_bytes(4);
                $segment = '';
                for ($i = 0; $i < 4; $i++) {
                    $segment .= self::ALPHABET[ord($bytes[$i]) % $alphabetLen];
                }
                $groups[] = $segment;
            }

            $candidate = implode('-', $groups);
            if (! License::query()->where('license_key', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException(__('payment_err.key_generation_failed'));
    }
}
