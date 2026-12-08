<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Models\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use RuntimeException;
use ZipArchive;

/**
 * The stored PDFs of several documents in one ZIP (docs/06-panels/blueprints/admin-invoice.md, J-07). Documents without a stored
 * file are left out; every document that goes in is written to the audit log, like a single download.
 */
final readonly class InvoiceArchive
{
    public function __construct(private InvoiceFiles $files, private AuditLogger $audit) {}

    /**
     * @param  iterable<Invoice>  $invoices
     * @return array{path: string, count: int}|null the temporary ZIP the caller deletes after sending; null when no document has a file
     */
    public function zip(iterable $invoices, User $actor): ?array
    {
        $directory = config()->string('documents.bulk_temp_directory');

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('The archive folder could not be created.');
        }

        $path = (string) tempnam($directory, 'invoice');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The archive could not be created.');
        }

        $added = [];

        foreach ($invoices as $invoice) {
            $pdf = $this->files->contents($invoice);

            if ($pdf !== null) {
                $zip->addFromString(preg_replace('/[^A-Za-z0-9._-]/', '-', $invoice->document_number ?? $invoice->public_id).'.pdf', $pdf);
                $added[] = $invoice;
            }
        }

        $zip->close();

        if ($added === []) {
            @unlink($path);

            return null;
        }

        foreach ($added as $invoice) {
            $this->audit->record('invoice', 'downloaded', 'Invoice PDF downloaded', ['archive' => true], $invoice, $actor);
        }

        return ['path' => $path, 'count' => count($added)];
    }
}
