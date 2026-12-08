<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * How many years a decided dealer application is kept before it is anonymised (data-retention.md "Bayi başvuruları"). Empty
 * keeps the rows as they are: the counsel-confirmed period (recommendation: 3 years, Q-14) is entered here (RET-02, RET-03).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('retention.dealer_application_retention_years');
    }
};
