<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Http\Requests\Store\StoreBannerClickRequest;
use App\Services\Consent\AnalyticsConsent;
use App\Services\Content\BannerClicks;
use Illuminate\Http\JsonResponse;

/**
 * Receives one banner button press from the browser. The browser sends it only after analytics consent; the server checks the
 * stored consent again, drops a press without it, and stores a day count only.
 */
final readonly class BannerClickController
{
    public function __invoke(StoreBannerClickRequest $request, BannerClicks $clicks, AnalyticsConsent $consent): JsonResponse
    {
        if ($consent->granted($request)) {
            $clicks->record((string) $request->validated('banner'));
        }

        return response()->json(null, 204);
    }
}
