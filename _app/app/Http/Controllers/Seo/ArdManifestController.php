<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\Llms\ArdManifest;
use App\Settings\SeoSettings;
use Illuminate\Http\JsonResponse;

/**
 * `/.well-known/ard.json` and `/.well-known/ai-catalog.json` (ARD v0.91 §5.1, AI-35): the same manifest at both names, which every
 * conformant consumer reads alike. It lists the llms.txt files, so it is off whenever they are (seo.llms_txt_enabled).
 */
final readonly class ArdManifestController
{
    public function __invoke(SeoSettings $seo, ArdManifest $manifest): JsonResponse
    {
        abort_unless($seo->llms_txt_enabled, 404);

        return response()->json($manifest->document(), 200, ['Content-Type' => ArdManifest::MEDIA_TYPE], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
