<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BackupType;
use App\Services\Backup\BackupException;
use App\Services\Backup\Restore\RestoreRehearsal;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:restore-rehearsal {type=db : db or full} {--destination= : Take the archive from this destination only} {--incident-at= : UTC time of the rehearsed loss (ISO 8601); the measured RPO counts from it}')]
#[Description('Verify the newest archive, restore it into a scratch database and report the measured RTO (never touches the live database; refused when APP_ENV=production)')]
final class OpsRestoreRehearsal extends Command
{
    public function handle(RestoreRehearsal $rehearsal): int
    {
        $type = BackupType::tryFrom((string) $this->argument('type'));

        if (! $type instanceof BackupType || ! $type->includesDatabase()) {
            $this->components->error('Type must be db or full.');

            return self::INVALID;
        }

        if (app()->isProduction()) {
            $this->components->error('Refusing to run in production: rehearse on staging or locally (BCK-10).');

            return self::FAILURE;
        }

        $destination = $this->option('destination');
        $incident = $this->option('incident-at');

        try {
            $incidentAt = is_string($incident) && $incident !== '' ? CarbonImmutable::parse($incident, 'UTC') : null;
        } catch (InvalidFormatException) {
            $this->components->error('--incident-at must be a date and time, e.g. 2026-12-15T09:00:00.');

            return self::INVALID;
        }

        try {
            $report = $rehearsal->run($type, is_string($destination) && $destination !== '' ? $destination : null, $incidentAt);
        } catch (BackupException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if ($report['ok'] !== true) {
            $this->components->error('Rehearsal failed.');

            return self::FAILURE;
        }

        $this->components->info('Rehearsal passed.');

        return self::SUCCESS;
    }
}
