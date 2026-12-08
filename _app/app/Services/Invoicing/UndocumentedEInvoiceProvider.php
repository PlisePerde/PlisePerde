<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Data\Invoicing\ConnectionCheck;
use App\Data\Invoicing\DocumentStatus;
use App\Data\Invoicing\InvoiceRequest;
use App\Data\Invoicing\InvoiceResult;
use App\Exceptions\Invoicing\InvoiceException;

/**
 * An integrator whose official API documentation could not be read (27.11.2026): no endpoint, field or authentication step
 * is known for certain, so the driver makes no call at all and says why. A document sent to it stays `failed` with this
 * reason; nothing is ever guessed. It cannot be chosen in the panel (`invoicing.unavailable`).
 */
abstract readonly class UndocumentedEInvoiceProvider implements EInvoiceProvider
{
    /** What exactly is missing, in English, for `invoices.last_error`. */
    abstract protected function reason(): string;

    public function scope(): string
    {
        return 'unavailable';
    }

    public function isEInvoiceTaxpayer(string $taxNumber): bool
    {
        throw InvoiceException::integrator($this->reason());
    }

    public function issue(InvoiceRequest $request): InvoiceResult
    {
        return InvoiceResult::failed($this->reason());
    }

    public function pdf(string $documentId): ?string
    {
        return null;
    }

    public function ubl(string $documentId): ?string
    {
        return null;
    }

    public function status(string $documentId): DocumentStatus
    {
        throw InvoiceException::integrator($this->reason());
    }

    public function checkConnection(): ConnectionCheck
    {
        return ConnectionCheck::failed($this->reason());
    }
}
