<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Data\Seo\CachedDocument;
use Illuminate\Http\Response;

/**
 * The answer of a generated technical file: its type and `Last-Modified` (the ETag and the 304 come from the `conditional`
 * middleware). When nothing could be built and nothing was cached the answer is 503 with `Retry-After`, never an empty 200.
 */
final class DocumentResponse
{
    public static function make(?CachedDocument $document, string $contentType): Response
    {
        if (! $document instanceof CachedDocument) {
            return new Response('', 503, ['Retry-After' => (string) config()->integer('seo.documents.retry_after_seconds')]);
        }

        return new Response($document->body, 200, ['Content-Type' => $contentType, 'Last-Modified' => $document->modified->toRfc7231String()]);
    }
}
