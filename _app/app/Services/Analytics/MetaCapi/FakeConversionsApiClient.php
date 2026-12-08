<?php

declare(strict_types=1);

namespace App\Services\Analytics\MetaCapi;

/**
 * Records what would have been sent; used by tests and while no Meta account exists.
 */
final class FakeConversionsApiClient implements ConversionsApiClient
{
    /** @var list<array{pixel_id: string, event: array<string, mixed>}> */
    public array $sent = [];

    public function send(string $pixelId, string $accessToken, array $event): void
    {
        $this->sent[] = ['pixel_id' => $pixelId, 'event' => $event];
    }
}
