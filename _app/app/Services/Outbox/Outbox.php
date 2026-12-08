<?php

declare(strict_types=1);

namespace App\Services\Outbox;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes an outbox message. Call it inside the transaction that changes the business data so both commit together;
 * payloads carry identifiers, never personal data (SSY-02).
 */
final class Outbox
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function publish(string $topic, string $aggregateKey, array $payload, ?int $aggregateVersion = null): string
    {
        $eventId = Str::upper((string) Str::ulid());

        DB::table('outbox_messages')->insert([
            'event_id' => $eventId,
            'topic' => $topic,
            'aggregate_key' => $aggregateKey,
            'aggregate_version' => $aggregateVersion,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'available_at' => now(),
            'created_at' => now(),
        ]);

        return $eventId;
    }
}
