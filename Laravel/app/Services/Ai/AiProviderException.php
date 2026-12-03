<?php

declare(strict_types=1);

namespace App\Services\Ai;

/**
 * Provider error that has ALREADY been retried / failed over internally.
 * Outer retry loops must not re-send it (avoids burning free-tier quotas with request storms).
 */
final class AiProviderException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 0,
        public readonly bool $retryable = false,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }
}
