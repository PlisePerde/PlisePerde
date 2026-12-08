<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use Illuminate\Support\Facades\Cache;

/**
 * The result of the last `ops:health` run, kept so the dashboard shows it without running any probe (admin-dashboard-widgets.md §6.14).
 * Only metric codes, severities and the UTC moment are stored; the English log messages stay in the log and the alert mail.
 */
final readonly class HealthSnapshot
{
    public const string CACHE_KEY = 'ops:health:snapshot';

    /**
     * @param  list<HealthFinding>  $findings
     */
    public function store(array $findings): void
    {
        Cache::forever(self::CACHE_KEY, [
            'checked_at' => now('UTC')->toIso8601String(),
            'findings' => array_map(static fn (HealthFinding $finding): array => ['code' => $finding->code, 'severity' => $finding->severity], $findings),
        ]);
    }

    /**
     * Null before the first run.
     *
     * @return array{checked_at: string, findings: list<array{code: string, severity: string}>}|null
     */
    public function read(): ?array
    {
        $stored = Cache::get(self::CACHE_KEY);

        if (! is_array($stored) || ! is_string($stored['checked_at'] ?? null) || ! is_array($stored['findings'] ?? null)) {
            return null;
        }

        /** @var list<array{code: string, severity: string}> $findings */
        $findings = array_values($stored['findings']);

        return ['checked_at' => $stored['checked_at'], 'findings' => $findings];
    }
}
