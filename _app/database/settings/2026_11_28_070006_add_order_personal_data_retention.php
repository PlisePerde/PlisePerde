<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * How many years after the end of the year an order closed its contact and address copies are anonymised (data-retention.md §4.2,
 * MUS-85). Empty keeps them: the period is the counsel's confirmation (RET-02, RET-03); until then the task only reports.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('retention.order_personal_data_retention_years');
    }
};
