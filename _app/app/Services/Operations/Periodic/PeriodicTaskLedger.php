<?php

declare(strict_types=1);

namespace App\Services\Operations\Periodic;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Append-only JSON-lines record of recurring operations work. A file, not the database, like the restore rehearsal log, so it
 * survives a restore it may itself document.
 */
final class PeriodicTaskLedger
{
    public function record(string $task, ?string $note = null, ?CarbonImmutable $validUntil = null, ?CarbonImmutable $at = null): void
    {
        $entry = ['task' => $task, 'at' => ($at ?? CarbonImmutable::now('UTC'))->toIso8601String(), 'note' => $note, 'valid_until' => $validUntil?->toDateString()];
        $disk = Storage::disk('local');
        $path = config()->string('periodic_tasks.log_file');
        $disk->append($path, json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /**
     * @return array{at: CarbonImmutable, note: string|null, valid_until: CarbonImmutable|null}|null the newest entry of the task
     */
    public function last(string $task): ?array
    {
        $disk = Storage::disk('local');
        $path = config()->string('periodic_tasks.log_file');

        if (! $disk->exists($path)) {
            return null;
        }

        $last = null;

        foreach (explode("\n", (string) $disk->get($path)) as $line) {
            $entry = json_decode($line, true);

            if (! is_array($entry) || ($entry['task'] ?? null) !== $task || ! is_string($entry['at'] ?? null)) {
                continue;
            }

            $at = CarbonImmutable::parse($entry['at']);

            if ($last === null || $at->greaterThanOrEqualTo($last['at'])) {
                $last = [
                    'at' => $at,
                    'note' => is_string($entry['note'] ?? null) ? $entry['note'] : null,
                    'valid_until' => is_string($entry['valid_until'] ?? null) ? CarbonImmutable::parse($entry['valid_until'], 'UTC') : null,
                ];
            }
        }

        return $last;
    }
}
