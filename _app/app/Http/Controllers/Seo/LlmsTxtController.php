<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\DocumentCache;
use App\Services\Seo\DocumentResponse;
use App\Services\Seo\Llms\LlmsFiles;
use App\Services\Seo\Llms\LlmsTxtDocument;
use App\Settings\SeoSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /llms.txt (default language) and /{locale}/llms.txt (ADR-0788): a guide for AI crawlers, built by `LlmsTxtDocument` and served from
 * the server cache with `Last-Modified` (AI-17), one copy per language. Off unless seo.llms_txt_enabled is on; a language that is not
 * listed has no file; it never lists private flows or the admin path.
 */
final readonly class LlmsTxtController
{
    public const string DOCUMENT = 'llms';

    public function __invoke(Request $request, SeoSettings $seo, LlmsTxtDocument $document, DocumentCache $cache, LlmsFiles $files): Response
    {
        $locale = (string) $request->route('locale');

        abort_unless($seo->llms_txt_enabled && $files->exists($locale), 404);

        return DocumentResponse::make($cache->remember(self::DOCUMENT.':'.$locale, static fn (): array => ['body' => $document->render($locale), 'modified' => null]), 'text/plain; charset=UTF-8');
    }
}
