<?php

declare(strict_types=1);

namespace App\Services\Analytics\MetaCapi;

use Illuminate\Support\Facades\Http;

final class HttpConversionsApiClient implements ConversionsApiClient
{
    public function send(string $pixelId, string $accessToken, array $event): void
    {
        $url = implode('/', [config()->string('analytics.meta_capi.graph_url'), config()->string('analytics.meta_capi.api_version'), $pixelId, 'events']);

        Http::timeout(config()->integer('analytics.meta_capi.timeout_seconds'))
            ->withToken($accessToken)
            ->asJson()
            ->post($url, ['data' => [$event]])
            ->throw();
    }
}
