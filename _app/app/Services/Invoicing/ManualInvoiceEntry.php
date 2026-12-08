<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Models\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The number (and optional PDF) of a document cut outside the shop, entered by hand: one transaction with its audit record. The
 * file system step cannot be rolled back with the transaction, so a failure removes a newly adopted file again.
 */
final readonly class ManualInvoiceEntry
{
    public function __construct(private InvoiceIssuer $issuer, private InvoiceFiles $files, private AuditLogger $audit) {}

    /**
     * @param  string|null  $uploadedPath  the uploaded PDF in the upload folder
     */
    public function record(Invoice $invoice, string $documentNumber, ?string $uploadedPath, User $actor, ?CarbonImmutable $issuedAt = null): void
    {
        $hadFile = $invoice->pdf_path !== null;

        try {
            DB::transaction(function () use ($invoice, $documentNumber, $uploadedPath, $actor, $issuedAt): void {
                $this->issuer->markIssuedManually($invoice->public_id, $documentNumber, $issuedAt);

                if ($uploadedPath !== null && $uploadedPath !== '') {
                    $this->files->adopt($invoice, $uploadedPath);
                }

                $this->audit->record('invoice', 'marked_issued', 'Invoice number entered by hand', ['document_number' => $documentNumber, 'issued_at' => $issuedAt?->utc()->toIso8601String(), 'with_file' => $invoice->pdf_path !== null], $invoice, $actor);
            });
        } catch (Throwable $exception) {
            if (! $hadFile) {
                $this->files->discard($invoice);
            }

            throw $exception;
        }
    }
}
