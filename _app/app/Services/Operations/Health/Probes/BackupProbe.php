<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Backup\BackupConfig;
use App\Services\Backup\BackupRunLog;
use App\Services\Backup\Drive\DriveState;
use App\Services\Backup\Drive\DriveStatus;
use App\Services\Backup\Health\BackupHealthChecker;
use App\Services\Backup\Health\HealthIssue;
use App\Services\Backup\Restore\RehearsalLog;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use App\Settings\BackupSettings;
use Carbon\CarbonImmutable;

/**
 * M13 (daily backup, including a run that takes longer than `ops_backup.health.max_duration_minutes`), M14 (Google Drive copy) and M15 (restore rehearsal). A backup that is only older than the allowed age is
 * yellow until `backup_age_red_hours`; every other backup problem is P1. A late Drive copy is yellow until a further day passes.
 */
final readonly class BackupProbe implements HealthProbe
{
    private const string STALE = 'stale';

    public function __construct(private BackupHealthChecker $checker, private RehearsalLog $rehearsals, private BackupSettings $settings, private DriveState $driveState, private BackupRunLog $runs, private BackupConfig $config) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $findings = [];

        foreach ($this->checker->check()->issues as $issue) {
            $findings[] = $issue->destination === BackupHealthChecker::DRIVE ? $this->drive($issue) : $this->daily($issue);
        }

        return array_values(array_filter([...$findings, $this->slowRun(), $this->rehearsal()]));
    }

    private function slowRun(): ?HealthFinding
    {
        $seconds = $this->runs->lastDurationSeconds($this->config->dailyType());
        $limit = config()->integer('ops_backup.health.max_duration_minutes');

        return $seconds !== null && $seconds > $limit * 60
            ? new HealthFinding(HealthFinding::P3, 'M13', 'The last daily backup took '.intdiv($seconds, 60).' minutes (limit '.$limit.'): review its window and type.')
            : null;
    }

    private function daily(HealthIssue $issue): HealthFinding
    {
        $onlyYellow = $issue->code === self::STALE && $issue->ageHours !== null && $issue->ageHours <= config()->integer('ops_alert.backup_age_red_hours');

        return new HealthFinding($onlyYellow ? HealthFinding::P3 : HealthFinding::P1, 'M13', 'Backup problem: '.$issue->line());
    }

    private function drive(HealthIssue $issue): HealthFinding
    {
        $status = DriveStatus::read($this->settings, $this->driveState);
        $redAfter = CarbonImmutable::now('UTC')->subDays($status->intervalDays)->subHours(config()->integer('ops_alert.drive_red_grace_hours'));
        $red = ! $status->lastSuccessAt instanceof CarbonImmutable || $status->lastSuccessAt->lessThan($redAfter);

        return new HealthFinding($red ? HealthFinding::P2 : HealthFinding::P3, 'M14', 'Google Drive copy is late: '.$issue->line());
    }

    private function rehearsal(): ?HealthFinding
    {
        $last = $this->rehearsals->last();

        // No rehearsal at all counts as older than every limit.
        $days = $last instanceof CarbonImmutable ? (int) $last->diffInDays(CarbonImmutable::now('UTC')) : PHP_INT_MAX;

        return Threshold::above('rehearsal_days')->judge($days, 'M15', HealthFinding::P3, $last instanceof CarbonImmutable ? 'The last restore rehearsal is :value days old (limit :limit).' : 'No restore rehearsal has been recorded.');
    }
}
