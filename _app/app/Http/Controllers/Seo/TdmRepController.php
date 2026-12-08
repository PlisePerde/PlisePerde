<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\ContentSignals;
use Illuminate\Http\JsonResponse;

/**
 * `/.well-known/tdmrep.json` (ai-llm.md AI-23, W3C TDM Reservation Protocol): whether text and data mining rights are reserved
 * for the whole site; 404 while the signals are off.
 */
final readonly class TdmRepController
{
    public function __invoke(ContentSignals $signals): JsonResponse
    {
        abort_unless($signals->isEnabled(), 404);

        return response()->json($signals->tdmRep(), 200, [], JSON_UNESCAPED_SLASHES);
    }
}
