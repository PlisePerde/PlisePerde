<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * What the alerter remembers between runs, kept in the file cache so it works while the database is down: the alerts that were
 * mailed and are still open (for the repeat window and the "resolved" mail) and the P3 findings collected for the weekly digest.
 */
final class AlertState
{
    private const string OPEN = 'ops.alert.open';

    private const string DIGEST = 'ops.alert.digest';

    private const string NOTICED = 'ops.alert.noticed.';

    /**
     * @return array<string, array{severity: string, line: string, mailed_at: int}> keyed by metric code
     */
    public function open(): array
    {
        /** @var array<string, array{severity: string, line: string, mailed_at: int}> $open */
        $open = $this->store()->get(self::OPEN, []);

        return $open;
    }

    /**
     * @param  array<string, array{severity: string, line: string, mailed_at: int}>  $open
     */
    public function keepOpen(array $open): void
    {
        $this->store()->forever(self::OPEN, $open);
    }

    public function collect(HealthFinding $finding): void
    {
        $digest = $this->digest();
        $entry = $digest[$finding->code] ?? ['count' => 0, 'line' => ''];
        $digest[$finding->code] = ['count' => $entry['count'] + 1, 'line' => $finding->line()];
        $this->store()->forever(self::DIGEST, $digest);
    }

    /**
     * @return array<string, array{count: int, line: string}> keyed by metric code
     */
    public function digest(): array
    {
        /** @var array<string, array{count: int, line: string}> $digest */
        $digest = $this->store()->get(self::DIGEST, []);

        return $digest;
    }

    public function clearDigest(): void
    {
        $this->store()->forget(self::DIGEST);
    }

    /**
     * True the first time today a panel notice is wanted for this key.
     */
    public function firstNoticeToday(string $key): bool
    {
        return $this->store()->add(self::NOTICED.$key.'.'.now('UTC')->toDateString(), true, now()->addDay());
    }

    private function store(): Repository
    {
        return Cache::store(config()->string('ops_alert.throttle_cache_store'));
    }
}
