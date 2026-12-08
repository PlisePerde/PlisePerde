<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * ADR 0689: the margin report can subtract a flat labour cost per produced line. 0 keeps the report as it was.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('purchasing.labor_cost_per_line_minor', 0);
    }
};
