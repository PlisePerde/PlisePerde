<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupTrigger;
use App\Enums\BackupType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One `backup_runs` row per run and destination (SSY-08). Writing the history never decides whether a backup succeeds:
 * a database that cannot take the row (or does not have the table yet, before the first migration) must not stop the
 * backup that protects it, so every write is rescued and reported.
 */
final class BackupRunLog
{
    private const int ERROR_LENGTH = 1000;

    /**
     * @param  list<string>  $destinations
     * @return array<string, int> destination => row id
     */
    public function start(BackupType $type, BackupTrigger $trigger, array $destinations): array
    {
        return rescue(static function () use ($type, $trigger, $destinations): array {
            $rows = [];

            foreach ($destinations as $destination) {
                $rows[$destination] = (int) DB::table('backup_runs')->insertGetId([
                    'kind' => $type->value, 'trigger' => $trigger->value, 'status' => 'running', 'destination_key' => $destination, 'is_encrypted' => true, 'started_at' => now(),
                ]);
            }

            return $rows;
        }, []);
    }

    public function succeeded(int $rowId, string $archiveName, int $sizeBytes, ?string $checksum = null): void
    {
        $this->finish($rowId, ['status' => 'succeeded', 'archive_name' => $archiveName, 'size_bytes' => $sizeBytes, 'checksum_sha256' => $checksum]);
    }

    public function failed(int $rowId, string $error): void
    {
        $this->finish($rowId, ['status' => 'failed', 'error_message' => Str::limit($error, self::ERROR_LENGTH - 3)]);
    }

    public function restoreTested(string $archiveName): void
    {
        rescue(static fn () => DB::table('backup_runs')->where('archive_name', $archiveName)->update(['restore_tested_at' => now()]));
    }

    /**
     * Seconds the newest finished run of the type took; null when there is none.
     */
    public function lastDurationSeconds(BackupType $type): ?int
    {
        return rescue(static function () use ($type): ?int {
            $row = DB::table('backup_runs')->where('kind', $type->value)->where('status', 'succeeded')->orderByDesc('started_at')->orderByDesc('id')->first(['started_at', 'finished_at']);

            return $row === null || $row->finished_at === null ? null : (int) CarbonImmutable::parse((string) $row->started_at)->diffInSeconds(CarbonImmutable::parse((string) $row->finished_at));
        });
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function finish(int $rowId, array $values): void
    {
        rescue(static fn () => DB::table('backup_runs')->where('id', $rowId)->update($values + ['finished_at' => now()]));
    }
}
