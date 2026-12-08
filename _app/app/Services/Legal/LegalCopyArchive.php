<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Services\Documents\PdfFactory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;

/**
 * The PDF side of the immutable copy of an accepted legal text (YSL-20, MSF-05). The PDF is made once from the stored HTML and
 * never replaced: a second call returns the same bytes, and the stored hash proves they were not touched.
 */
final class LegalCopyArchive
{
    private const string DISK = 'local';

    private const int RENDER_LOCK_SECONDS = 30;

    private const int RENDER_WAIT_SECONDS = 15;

    /**
     * @return array{name: string, bytes: string}|null null when the acceptance has no stored HTML copy (rows from before the copy existed)
     */
    public function pdf(int $acceptanceId): ?array
    {
        $row = DB::table('order_legal_acceptances as a')
            ->join('legal_document_versions as v', 'v.id', '=', 'a.legal_document_version_id')
            ->join('legal_documents as d', 'd.id', '=', 'v.legal_document_id')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->where('a.id', $acceptanceId)
            ->first(['a.rendered_html', 'a.rendered_pdf_path', 'a.rendered_pdf_hash', 'd.code_key', 'v.version_no', 'o.order_number']);

        if ($row === null || $row->rendered_html === null) {
            return null;
        }

        $name = $row->code_key.'-'.$row->order_number.'.pdf';
        $disk = Storage::disk(self::DISK);

        if ($row->rendered_pdf_path !== null && $disk->exists($row->rendered_pdf_path)) {
            return ['name' => $name, 'bytes' => (string) $disk->get($row->rendered_pdf_path)];
        }

        // The PDF carries a timestamp, so two renderers would write different bytes under one path; only one may write and record the hash.
        $bytes = Cache::lock('legal-copy-pdf:'.$acceptanceId, self::RENDER_LOCK_SECONDS)->block(self::RENDER_WAIT_SECONDS, function () use ($acceptanceId, $row, $disk): string {
            $stored = DB::table('order_legal_acceptances')->where('id', $acceptanceId)->first(['rendered_pdf_path', 'rendered_pdf_hash']);

            if ($stored !== null && $stored->rendered_pdf_path !== null && $stored->rendered_pdf_hash !== null && $disk->exists($stored->rendered_pdf_path)) {
                return (string) $disk->get($stored->rendered_pdf_path);
            }

            $bytes = app(PdfFactory::class)->render((string) $row->rendered_html);
            $path = 'legal-copies/'.$row->order_number.'/'.$row->code_key.'-v'.$row->version_no.'.pdf';
            $disk->put($path, $bytes);
            DB::table('order_legal_acceptances')->where('id', $acceptanceId)->update(['rendered_pdf_path' => $path, 'rendered_pdf_hash' => hash('sha256', $bytes)]);

            return $bytes;
        });

        return ['name' => $name, 'bytes' => $bytes];
    }

    /**
     * @return list<array{name: string, bytes: string}> every stored copy of an order, in acceptance order
     */
    public function forOrder(int $orderId): array
    {
        $copies = [];

        foreach (DB::table('order_legal_acceptances')->where('order_id', $orderId)->whereNotNull('rendered_html')->orderBy('id')->pluck('id') as $id) {
            $copy = $this->pdf((int) $id);

            if ($copy !== null) {
                $copies[] = $copy;
            }
        }

        return $copies;
    }

    public function belongsToOrder(int $acceptanceId, int $orderId): bool
    {
        return DB::table('order_legal_acceptances')->where('id', $acceptanceId)->where('order_id', $orderId)->exists();
    }

    /**
     * The copies an order page can offer, in the order they were accepted.
     *
     * @return Collection<int, stdClass> id, code_key
     */
    public function listedForOrder(int $orderId): Collection
    {
        return DB::table('order_legal_acceptances as a')
            ->join('legal_document_versions as v', 'v.id', '=', 'a.legal_document_version_id')
            ->join('legal_documents as d', 'd.id', '=', 'v.legal_document_id')
            ->where('a.order_id', $orderId)->whereNotNull('a.rendered_html')->orderBy('a.id')
            ->get(['a.id', 'd.code_key']);
    }
}
