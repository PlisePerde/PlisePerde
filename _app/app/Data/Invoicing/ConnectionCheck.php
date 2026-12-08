<?php

declare(strict_types=1);

namespace App\Data\Invoicing;

use App\Services\Invoicing\ProviderMessageRedactor;

/**
 * Outcome of a connection test against the integrator; the message never carries a secret or personal data.
 */
final readonly class ConnectionCheck
{
    private function __construct(public bool $ok, public string $message) {}

    public static function ok(string $message): self
    {
        return new self(true, $message);
    }

    public static function failed(string $message): self
    {
        return new self(false, ProviderMessageRedactor::redact($message));
    }
}
