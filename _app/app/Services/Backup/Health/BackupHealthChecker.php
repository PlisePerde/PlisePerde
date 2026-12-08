<?php

declare(strict_types=1);

namespace App\Services\Backup\Health;

use App\Enums\BackupType;
use App\Services\Backup\BackupConfig;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\BackupFile;
use App\Services\Backup\Drive\DriveState;
use App\Services\Backup\Drive\DriveStatus;
use App\Services\Backup\Restore\RehearsalLog;
use App\Services\Localization\ShopClock;
use App\Settings\BackupSettings;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * `backup:monitor` core (BCK-05, MON-08): the newest daily archive on every destination must exist, be young enough and not deviate
 * in size from the recent average; total size may not approach the quota. Local-only destinations and a stale
 * restore rehearsal are warnings, not failures.
 */
final readonly class BackupHealthChecker
{
    public const string DRIVE = 'google_drive';

    public function __construct(
        private BackupConfig $config,
        private BackupDestinations $destinations,
        private RehearsalLog $rehearsals,
        private BackupSettings $settings,
        private DriveState $driveState,
        private ShopClock $clock,
    ) {}

    public function check(?CarbonImmutable $now = null): HealthReport
    {
        $now ??= CarbonImmutable::now('UTC');
        $issues = [];
        $warnings = [];
        $listings = [];

        foreach ($this->config->destinations() as $destination) {
            array_push($issues, ...$this->checkOne($this->config->dailyType(), $destination, $now, $listings));
        }

        array_push($issues, ...$this->checkQuota($listings));
        $drive = $this->checkDrive($now);
        array_push($issues, ...$drive['issues']);
        array_push($warnings, ...$drive['warnings']);

        if ($this->config->onlyLocal()) {
            $warnings[] = (string) __('backup.health.offsite_missing');
        }

        $lastRehearsal = $this->rehearsals->last();
        $maxDays = (int) config('ops_backup.health.rehearsal_max_age_days');

        if (! $lastRehearsal instanceof CarbonImmutable || $lastRehearsal->lessThan($now->subDays($maxDays))) {
            $warnings[] = (string) __('backup.health.restore_stale', ['days' => $maxDays]);
        }

        return new HealthReport($issues, $warnings);
    }

    /**
     * The Drive copy: switched off or not yet configured is a warning; a configured copy that is older than the
     * interval plus `ops_backup.drive.grace_hours` is a failure.
     *
     * @return array{issues: list<HealthIssue>, warnings: list<string>}
     */
    private function checkDrive(CarbonImmutable $now): array
    {
        $status = DriveStatus::read($this->settings, $this->driveState);

        if ($status->state === DriveStatus::DISABLED) {
            return ['issues' => [], 'warnings' => [(string) __('backup.health.drive_off')]];
        }

        if ($status->state === DriveStatus::NOT_CONFIGURED) {
            return ['issues' => [], 'warnings' => [(string) __('backup.health.drive_unconfigured')]];
        }

        $limit = $now->subDays($status->intervalDays)->subHours(config()->integer('ops_backup.drive.grace_hours'));
        $last = $status->lastSuccessAt;

        if ($last instanceof CarbonImmutable && $last->greaterThanOrEqualTo($limit)) {
            return ['issues' => [], 'warnings' => []];
        }

        $detail = $last instanceof CarbonImmutable ? (string) __('backup.health.drive_last_upload', ['at' => $this->clock->panelDateTime($last)]) : (string) __('backup.health.drive_no_upload');

        return ['issues' => [new HealthIssue(BackupType::Full->value, self::DRIVE, $last instanceof CarbonImmutable ? 'stale' : 'missing', $detail, $status->lastError)], 'warnings' => []];
    }

    /**
     * One listing of a type on a destination per check: a remote destination costs a call for the folder and one per file, so the
     * age check and the quota check share what was read.
     *
     * @param  array<string, list<BackupFile>>  $listings  what this check has read so far
     * @return list<BackupFile>
     */
    private function listing(BackupType $type, string $destination, array &$listings): array
    {
        return $listings[$destination.'|'.$type->value] ??= $this->destinations->list($type, $destination);
    }

    /**
     * @param  array<string, list<BackupFile>>  $listings
     * @return list<HealthIssue>
     */
    private function checkOne(BackupType $type, string $destination, CarbonImmutable $now, array &$listings): array
    {
        try {
            $files = $this->listing($type, $destination, $listings);
        } catch (Throwable $exception) {
            return [new HealthIssue($type->value, $destination, 'unreachable', (string) __('backup_health.unreachable_detail'), class_basename($exception))];
        }

        if ($files === []) {
            return [new HealthIssue($type->value, $destination, 'missing', (string) __('backup_health.no_archive'))];
        }

        $issues = [];
        $newest = $files[0];
        $ageHours = (int) floor($newest->createdAt->diffInMinutes($now) / 60);

        if ($ageHours > $this->config->maxAgeHours()) {
            $issues[] = new HealthIssue($type->value, $destination, 'stale', (string) __('backup.health.stale', ['hours' => $ageHours, 'limit' => $this->config->maxAgeHours()]), ageHours: $ageHours);
        }

        $deviation = $this->sizeDeviation($files);

        if ($deviation !== null) {
            $issues[] = new HealthIssue($type->value, $destination, 'size', (string) __('backup.health.size', ['deviation' => $deviation]));
        }

        return $issues;
    }

    /**
     * @param  list<BackupFile>  $files  newest first
     */
    private function sizeDeviation(array $files): ?int
    {
        $baseline = array_slice($files, 1, (int) config('ops_backup.health.size_baseline_count'));

        if (count($baseline) < (int) config('ops_backup.health.size_baseline_minimum')) {
            return null;
        }

        $average = array_sum(array_map(static fn (BackupFile $file): int => $file->sizeBytes, $baseline)) / count($baseline);

        if ($average <= 0) {
            return null;
        }

        $percent = (int) round(abs($files[0]->sizeBytes - $average) / $average * 100);

        return $percent > (int) config('ops_backup.health.size_deviation_percent') ? $percent : null;
    }

    /**
     * @param  array<string, list<BackupFile>>  $listings
     * @return list<HealthIssue>
     */
    private function checkQuota(array &$listings): array
    {
        $quota = config('ops_backup.health.quota_bytes');

        if (! is_int($quota) || $quota <= 0) {
            return [];
        }

        $issues = [];

        foreach ($this->config->destinations() as $destination) {
            $total = 0;

            try {
                foreach (BackupType::cases() as $type) {
                    $total += array_sum(array_map(static fn (BackupFile $file): int => $file->sizeBytes, $this->listing($type, $destination, $listings)));
                }
            } catch (Throwable) {
                // An unreachable destination is already reported by the age check; its size cannot be told.
                continue;
            }

            if ($total >= $quota * (int) config('ops_backup.health.quota_warning_percent') / 100) {
                $issues[] = new HealthIssue('', $destination, 'quota', (string) __('backup.health.quota', ['percent' => round($total / $quota * 100)]));
            }
        }

        return $issues;
    }
}
