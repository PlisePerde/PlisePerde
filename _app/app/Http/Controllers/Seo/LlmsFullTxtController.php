<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Data\Seo\CachedDocument;
use App\Jobs\WarmSeoDocuments;
use App\Services\Seo\DocumentCache;
use App\Services\Seo\DocumentResponse;
use App\Services\Seo\Llms\LlmsFiles;
use App\Services\Seo\Llms\LlmsFullDocument;
use App\Settings\SeoSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /llms-full.txt and /{locale}/llms-full.txt (AI-16, AI-17, ADR-0788): one copy per language, built in the queue and served from the cache. After a content change the previous copy is
 * served while the new one is queued; only the very first request ever builds it on the spot. Off when llms.txt is off.
 */
final readonly class LlmsFullTxtController
{
    public const string DOCUMENT = 'llms-full';

    public function __invoke(Request $request, SeoSettings $seo, LlmsFullDocument $document, DocumentCache $cache, LlmsFiles $files): Response
    {
        $locale = (string) $request->route('locale');

        abort_unless($seo->llms_txt_enabled && $files->exists($locale), 404);

        $name = self::DOCUMENT.':'.$locale;
        $copy = $cache->current($name);

        if (! $copy instanceof CachedDocument) {
            $previous = $cache->lastGood($name);

            if ($previous instanceof CachedDocument) {
                WarmSeoDocuments::dispatch();
                // A synchronous queue has built the new copy by now.
                $copy = $cache->current($name) ?? $previous;
            } else {
                $copy = $cache->rebuild($name, static fn (): array => ['body' => $document->render($locale), 'modified' => null]);
            }
        }

        return DocumentResponse::make($copy, 'text/plain; charset=UTF-8');
    }
}
