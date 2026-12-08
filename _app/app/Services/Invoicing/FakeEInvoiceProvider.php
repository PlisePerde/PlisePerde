<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Data\Invoicing\ConnectionCheck;
use App\Data\Invoicing\DocumentStatus;
use App\Data\Invoicing\InvoiceRequest;
use App\Data\Invoicing\InvoiceResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Local stand-in for an integrator: numbers a document per operation key and never cuts one twice, so the idempotent
 * flow can be tested without a real account. Tax numbers ending in 0 count as e-invoice taxpayers.
 */
final class FakeEInvoiceProvider implements EInvoiceProvider
{
    private const string NUMBER_PREFIX = 'FKE';

    private const int NUMBER_DIGITS = 9;

    private const string CUT_PREFIX = 'fake_einvoice:cut:';

    private const string LAST_PREFIX = 'fake_einvoice:last:';

    private const string FAIL_FLAG = 'fake_einvoice:fail_next';

    private const string STATUS_PREFIX = 'fake_einvoice:status:';

    private const string PDF_FLAG = 'fake_einvoice:offer_pdf';

    /** A requested failure is forgotten after this long, so an abandoned test cannot fail a later one. */
    private const int FAIL_FLAG_SECONDS = 300;

    public static function failNext(): void
    {
        Cache::put(self::FAIL_FLAG, true, self::FAIL_FLAG_SECONDS);
    }

    /**
     * From now on the fake hands out a small PDF for its documents, like an integrator that offers the file (the default).
     */
    public static function offerPdf(): void
    {
        Cache::forever(self::PDF_FLAG, true);
    }

    /**
     * From now on the fake gives no PDF, like an integrator that only returns the e-document (B-016).
     */
    public static function withholdPdf(): void
    {
        Cache::forever(self::PDF_FLAG, false);
    }

    /**
     * From now on the fake answers a status query for this document with the given state, like an integrator or portal that cancelled
     * or refused it after it was cut (J-03).
     */
    public static function answerStatus(string $documentId, string $state): void
    {
        Cache::put(self::STATUS_PREFIX.$documentId, $state, self::FAIL_FLAG_SECONDS);
    }

    public function pdf(string $documentId): ?string
    {
        return Cache::get(self::PDF_FLAG, true) === true ? $this->samplePdf($documentId) : null;
    }

    /**
     * A valid one-page PDF that names the document, so a development install can open and download the file (B-016).
     */
    private function samplePdf(string $documentId): string
    {
        $text = addcslashes('Sample e-document '.preg_replace('/[^A-Za-z0-9 _.:-]/', '', $documentId), '()\\');
        $stream = 'BT /F1 14 Tf 40 780 Td ('.$text.') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$body."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF\n";
    }

    public function ubl(string $documentId): ?string
    {
        return null;
    }

    public function status(string $documentId): DocumentStatus
    {
        return new DocumentStatus((string) Cache::get(self::STATUS_PREFIX.$documentId, 'issued'));
    }

    public function checkConnection(): ConnectionCheck
    {
        return ConnectionCheck::ok((string) __('e_invoice.check.local'));
    }

    public function key(): string
    {
        return 'fake';
    }

    public function scope(): string
    {
        return 'local';
    }

    public function isEInvoiceTaxpayer(string $taxNumber): bool
    {
        return str_ends_with($taxNumber, '0');
    }

    public function issue(InvoiceRequest $request): InvoiceResult
    {
        $id = 'FAKE-'.Str::upper(substr(hash('sha256', $request->operationKey), 0, 16));
        $known = $this->numberOf($id) ?? Cache::get(self::CUT_PREFIX.$request->operationKey);

        if (is_string($known)) {
            return InvoiceResult::issued($id, $known);
        }

        if (Cache::pull(self::FAIL_FLAG) === true) {
            return InvoiceResult::failed('Integrator unavailable.');
        }

        $number = $this->nextNumber();
        // The document is remembered until the caller has written it down, so a retry after a crash does not cut a second one.
        Cache::forever(self::CUT_PREFIX.$request->operationKey, $number);

        return InvoiceResult::issued($id, $number);
    }

    /**
     * The number this fake already cut for the document, read from the invoices themselves so a cleared cache can neither
     * forget a document nor hand its number to another.
     */
    private function numberOf(string $documentId): ?string
    {
        $number = DB::table('invoices')->where('provider', $this->key())->where('provider_scope', $this->scope())->where('provider_document_id', $documentId)->value('document_number');

        return is_string($number) && $number !== '' ? $number : null;
    }

    /**
     * One above the highest number of the year the fake has cut, whether the invoice row exists yet or only the cache remembers it.
     * The invoices table is the counter that survives a cache clear, so a number can never repeat (a missing cache counter used to
     * yield 0 and collide on the unique column).
     */
    private function nextNumber(): string
    {
        $prefix = self::NUMBER_PREFIX.now()->format('Y');
        $last = DB::table('invoices')->where('provider', $this->key())->where('document_number', 'like', $prefix.'%')->pluck('document_number')
            ->map(static fn (mixed $number): int => (int) substr((string) $number, strlen($prefix)))
            ->max();

        $next = max((int) $last, (int) Cache::get(self::LAST_PREFIX.$prefix, 0)) + 1;
        Cache::forever(self::LAST_PREFIX.$prefix, $next);

        return $prefix.str_pad((string) $next, self::NUMBER_DIGITS, '0', STR_PAD_LEFT);
    }
}
