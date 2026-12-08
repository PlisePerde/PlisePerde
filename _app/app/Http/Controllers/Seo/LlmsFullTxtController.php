<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Data\Seo\CachedDocument;
use App\Jobs\WarmSeoDocuments;
use App\Services\Seo\DocumentCache;
use App\Services\Seo\DocumentResponse;
use App\Services\Seo\Llms\LlmsFullDocument;
use App\Settings\SeoSettings;
use Illuminate\Http\Response;

/**
 * /llms-full.txt (AI-16, AI-17): built in the queue and served from the cache. After a content change the previous copy is
 * served while the new one is queued; only the very first request ever builds it on the spot. Off when llms.txt is off.
 */
final readonly class LlmsFullTxtController
{
    public const string DOCUMENT = 'llms-full';

    public function __invoke(SeoSettings $seo, LlmsFullDocument $document, DocumentCache $cache): Response
    {
        abort_unless($seo->llms_txt_enabled, 404);

        $copy = $cache->current(self::DOCUMENT);

        if (! $copy instanceof CachedDocument) {
            $previous = $cache->lastGood(self::DOCUMENT);

            if ($previous instanceof CachedDocument) {
                WarmSeoDocuments::dispatch();
                // A synchronous queue has built the new copy by now.
                $copy = $cache->current(self::DOCUMENT) ?? $previous;
            } else {
                $copy = $cache->rebuild(self::DOCUMENT, static fn (): array => ['body' => $document->render(), 'modified' => null]);
            }
        }

        return DocumentResponse::make($copy, 'text/plain; charset=UTF-8');
    }
}
