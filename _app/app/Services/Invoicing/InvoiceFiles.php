<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Models\Invoice;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps the integrator's PDF (or the one uploaded for a manually cut document) on the private disk, once, under a name
 * without any internal id (DOK-28, DOK-32, DOK-33). Later downloads and the customer's e-mail read this copy.
 */
final readonly class InvoiceFiles
{
    private const string PDF_SIGNATURE = '%PDF';

    public function __construct(private InvoiceProviders $providers) {}

    public function has(Invoice $invoice): bool
    {
        return $invoice->pdf_path !== null && $this->disk()->exists($invoice->pdf_path);
    }

    public function contents(Invoice $invoice): ?string
    {
        return $this->has($invoice) ? $this->disk()->get((string) $invoice->pdf_path) : null;
    }

    /**
     * The stored PDF, fetched from the integrator first when it is not stored yet. Null when the document has none.
     *
     * @throws InvoiceException while the integrator is still preparing the file
     * @throws IntegratorBusyException while the integrator cannot be asked
     */
    public function ensure(Invoice $invoice): ?string
    {
        $stored = $this->contents($invoice);

        if ($stored !== null) {
            return $stored;
        }

        $provider = $this->providers->current();

        if (! $provider instanceof EInvoiceProvider || $provider->key() !== $invoice->provider || $invoice->provider_document_id === null) {
            return null;
        }

        $pdf = $provider->pdf($invoice->provider_document_id);

        if ($pdf === null || $pdf === '') {
            return null;
        }

        $this->store($invoice, $pdf);

        return $pdf;
    }

    public function store(Invoice $invoice, string $pdf): void
    {
        if (! str_starts_with($pdf, self::PDF_SIGNATURE)) {
            throw InvoiceException::integrator('The file is not a PDF.');
        }

        $path = $this->path($invoice);
        $this->disk()->put($path, $pdf);
        DB::table('invoices')->where('id', $invoice->id)->update(['pdf_path' => $path, 'updated_at' => now()]);
        $invoice->pdf_path = $path;
    }

    /**
     * Moves a file uploaded in the panel to the document's permanent name and removes the temporary upload.
     */
    public function adopt(Invoice $invoice, string $uploadedPath): void
    {
        $directory = trim(config()->string('invoicing.files.upload_directory'), '/').'/';

        if (! str_starts_with($uploadedPath, $directory) || str_contains($uploadedPath, '..') || ! $this->disk()->exists($uploadedPath)) {
            throw InvoiceException::integrator('The uploaded file was not found.');
        }

        try {
            $this->store($invoice, (string) $this->disk()->get($uploadedPath));
        } finally {
            $this->disk()->delete($uploadedPath);
        }
    }

    /**
     * Removes the permanent copy of a document whose database change was rolled back, so no orphan file stays behind.
     */
    public function discard(Invoice $invoice): void
    {
        $this->disk()->delete($this->path($invoice));
    }

    private function path(Invoice $invoice): string
    {
        return trim(config()->string('invoicing.files.directory'), '/').'/'.$invoice->public_id.'.pdf';
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config()->string('invoicing.files.disk'));
    }
}
