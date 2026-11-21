<?php

declare(strict_types=1);

namespace App\Services\Licensing;

final class DomainNormalizer
{
    /**
     * Normalize a raw site URL or domain strictly matching WordPress LicenseClient::normalize_domain().
     */
    public function normalize(string $input): string
    {
        $trimmed = strtolower(trim($input));
        if ($trimmed === '') {
            return '';
        }

        if (! str_contains($trimmed, '://')) {
            $trimmed = 'https://'.$trimmed;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return '';
        }

        $host = trim($host, '.');
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return $host;
    }

    /**
     * Whitelist local and staging environments so they never consume production license quota.
     */
    public function isLocalOrStaging(string $normalizedDomain): bool
    {
        if (in_array($normalizedDomain, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        foreach (['.local', '.test', '.localhost', '.dev', '.invalid', '.example'] as $suffix) {
            if (str_ends_with($normalizedDomain, $suffix)) {
                return true;
            }
        }

        foreach (['staging.', 'dev.', 'test.', 'sandbox.', 'beta.'] as $prefix) {
            if (str_starts_with($normalizedDomain, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
