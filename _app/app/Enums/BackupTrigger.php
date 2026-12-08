<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a backup ran (backup_runs.trigger).
 */
enum BackupTrigger: string
{
    case Schedule = 'schedule';
    case Manual = 'manual';
    case PreMigration = 'pre_migration';
}
