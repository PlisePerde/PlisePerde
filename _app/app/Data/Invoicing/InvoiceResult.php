<?php

declare(strict_types=1);

namespace App\Data\Invoicing;

use App\Services\Invoicing\ProviderMessageRedactor;

/**
 * The integrator's answer: the document identity on success, a failure the caller retries later, or a wait.
 */
final readonly class InvoiceResult
{
    private function __construct(public bool $issued, public ?string $documentId, public ?string $documentNumber, public ?string $error, public bool $waiting = false) {}

    public static function issued(string $documentId, string $documentNumber): self
    {
        return new self(true, $documentId, $documentNumber, null);
    }

    public static function failed(string $error): self
    {
        return new self(false, null, null, ProviderMessageRedactor::redact($error));
    }

    /**
     * Accepted by the integrator but not finished yet (an asynchronous job, a rate limit): tried again later, not a fault.
     */
    public static function waiting(string $note): self
    {
        return new self(false, null, null, ProviderMessageRedactor::redact($note), true);
    }
}
