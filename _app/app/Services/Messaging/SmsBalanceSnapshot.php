<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Cache;

/**
 * The last SMS credit the scheduled check read from the carrier, kept so the dashboard shows it without any outgoing request.
 * Only the provider code, the credit and two UTC moments are stored; credentials never enter it. A failed read keeps the last good
 * value and only notes when it failed.
 */
final readonly class SmsBalanceSnapshot
{
    public const string CACHE_KEY = 'sms:balance:snapshot';

    /**
     * @return array{provider: string|null, balance: int|null, checked_at: string|null, last_error_at: string|null}
     */
    public function read(): array
    {
        $stored = Cache::get(self::CACHE_KEY);
        $stored = is_array($stored) ? $stored : [];

        return [
            'provider' => is_string($stored['provider'] ?? null) ? $stored['provider'] : null,
            'balance' => is_int($stored['balance'] ?? null) ? $stored['balance'] : null,
            'checked_at' => is_string($stored['checked_at'] ?? null) ? $stored['checked_at'] : null,
            'last_error_at' => is_string($stored['last_error_at'] ?? null) ? $stored['last_error_at'] : null,
        ];
    }

    /**
     * A null balance is a failed read: the last good value stays and only the failure moment is written.
     */
    public function store(string $provider, ?int $balance): void
    {
        $now = now('UTC')->toIso8601String();
        $current = $this->read();

        Cache::forever(self::CACHE_KEY, $balance === null
            ? ['provider' => $provider, 'balance' => $current['balance'], 'checked_at' => $current['checked_at'], 'last_error_at' => $now]
            : ['provider' => $provider, 'balance' => $balance, 'checked_at' => $now, 'last_error_at' => null]);
    }
}
