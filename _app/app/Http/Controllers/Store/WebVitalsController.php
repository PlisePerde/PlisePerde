<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Http\Requests\Store\StoreWebVitalRequest;
use App\Services\Analytics\WebVitalsRecorder;
use App\Services\Consent\AnalyticsConsent;
use Illuminate\Http\JsonResponse;

/**
 * Receives one real-user Core Web Vitals report from the browser (T-4.8.03). The browser only sends it after analytics consent
 * and inside the sample; the server checks the stored consent again, drops a report without it, and stores nothing that identifies a visitor.
 */
final readonly class WebVitalsController
{
    public function __invoke(StoreWebVitalRequest $request, WebVitalsRecorder $recorder, AnalyticsConsent $consent): JsonResponse
    {
        if (! $consent->granted($request)) {
            return response()->json(null, 204);
        }

        $data = $request->validated();

        $recorder->record((string) $data['metric'], (float) $data['value'], (string) $data['page_type'], (string) $data['device'], app()->getLocale());

        return response()->json(null, 204);
    }
}
