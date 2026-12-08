<?php

declare(strict_types=1);

namespace App\Services\Analytics\MetaCapi;

use Illuminate\Container\Attributes\Bind;

/**
 * Sends one server event to the Meta Conversions API. The HTTP driver is the default; tests swap in the fake.
 */
#[Bind(HttpConversionsApiClient::class)]
interface ConversionsApiClient
{
    /**
     * @param  array<string, mixed>  $event
     */
    public function send(string $pixelId, string $accessToken, array $event): void;
}
