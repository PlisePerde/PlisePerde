<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Invoicing\ConnectionCheck;
use App\Data\Invoicing\DocumentStatus;
use App\Data\Invoicing\InvoiceRequest;
use App\Data\Invoicing\InvoiceResult;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;

/**
 * A legal e-invoice / e-archive integrator (DOK-28). Calls are idempotent on the request's operation key: sending the
 * same key again returns the same document and never cuts a second one (TCB-20). Keys and scopes are per integrator.
 */
interface EInvoiceProvider
{
    /** Driver name as stored in `integrations.e_invoice_driver`. */
    public function key(): string;

    /** Account or environment the documents belong to; part of the document uniqueness. */
    public function scope(): string;

    /**
     * Whether the tax number belongs to a registered e-invoice taxpayer (e-Fatura) or not (e-Arşiv). Throws when the
     * registry cannot answer, so a document is never cut as the wrong type.
     */
    public function isEInvoiceTaxpayer(string $taxNumber): bool;

    /** Sale, return and cancellation documents; a return or cancellation is a credit document for the refunded amount (DOK-29). */
    public function issue(InvoiceRequest $request): InvoiceResult;

    /**
     * The integrator's own PDF of an issued document, or null when it offers none (TCB-18). Throws
     * `InvoiceException::pdfNotReady()` while the integrator is still preparing it. Our app never draws an invoice PDF
     * itself (DOK-27).
     *
     * @throws InvoiceException
     * @throws IntegratorBusyException
     */
    public function pdf(string $documentId): ?string;

    /** The signed UBL (XML) of an issued document, or null when the integrator offers none or has not prepared it yet. */
    public function ubl(string $documentId): ?string;

    /** The integrator's current state of an issued document. */
    public function status(string $documentId): DocumentStatus;

    /** A harmless authenticated call that proves the stored credentials work. Never throws. */
    public function checkConnection(): ConnectionCheck;
}
