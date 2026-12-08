<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\DocumentCache;
use App\Services\Seo\DocumentResponse;
use App\Services\Seo\Llms\LlmsTxtDocument;
use App\Settings\SeoSettings;
use Illuminate\Http\Response;

/**
 * /llms.txt: a guide for AI crawlers, built by `LlmsTxtDocument` and served from the server cache with `Last-Modified` (AI-17).
 * Off unless seo.llms_txt_enabled is on; it never lists private flows or the admin path.
 */
final readonly class LlmsTxtController
{
    public function __invoke(SeoSettings $seo, LlmsTxtDocument $document, DocumentCache $cache): Response
    {
        abort_unless($seo->llms_txt_enabled, 404);

        return DocumentResponse::make($cache->remember('llms', static fn (): array => ['body' => $document->render(), 'modified' => null]), 'text/plain; charset=UTF-8');
    }
}
