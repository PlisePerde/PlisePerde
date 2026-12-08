<?php

declare(strict_types=1);

namespace App\Services\Backup\Restore;

use Carbon\CarbonImmutable;

/**
 * Append-only JSON-lines record of restore rehearsals (BCK-10, MON-08). A file, not the database, because the
 * record must survive the very restore it documents.
 */
final readonly class RehearsalLog
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function append(array $report): void
    {
        $path = $this->path();
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        file_put_contents($path, json_encode($report, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public function last(): ?CarbonImmutable
    {
        $report = $this->lastSuccessful();

        return $report === null ? null : CarbonImmutable::parse($report['at']);
    }

    /**
     * The newest successful rehearsal with its measured recovery time and data-loss window (MON-08, AC-OPS-12).
     *
     * @return array{at: string, rto_seconds: float|null, rpo_minutes: int|null}|null
     */
    public function lastSuccessful(): ?array
    {
        $path = $this->path();

        if (! is_file($path)) {
            return null;
        }

        $newest = null;

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $entry = json_decode($line, true);

            if (! is_array($entry) || ($entry['ok'] ?? false) !== true || ! is_string($entry['at'] ?? null)) {
                continue;
            }

            if ($newest !== null && CarbonImmutable::parse($newest['at'])->greaterThan(CarbonImmutable::parse($entry['at']))) {
                continue;
            }

            $total = $entry['seconds']['total'] ?? null;
            $newest = ['at' => $entry['at'], 'rto_seconds' => is_numeric($total) ? (float) $total : null, 'rpo_minutes' => is_int($entry['rpo_minutes'] ?? null) ? $entry['rpo_minutes'] : null];
        }

        return $newest;
    }

    private function path(): string
    {
        return (string) config('ops_backup.rehearsal_log');
    }
}
