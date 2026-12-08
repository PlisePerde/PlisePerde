<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * Q-105 recommended defaults, taken until the owner or the lawyer (Q-14) changes them in the panel: 14 days to withdraw from the
 * delivery date (the statutory minimum of distance selling) and 30 days to report a defect on the site before a report is labelled
 * `late` (a late report is still read by staff, IAD-11). A value already set is never overwritten.
 */
return new class extends SettingsMigration
{
    private const int WITHDRAWAL_DAYS = 14;

    private const int DEFECT_REPORT_DAYS = 30;

    public function up(): void
    {
        $this->migrator->update('returns.withdrawal_days', static fn (?int $days): int => $days ?? self::WITHDRAWAL_DAYS);
        $this->migrator->update('returns.defect_report_days', static fn (?int $days): int => $days ?? self::DEFECT_REPORT_DAYS);
    }
};
