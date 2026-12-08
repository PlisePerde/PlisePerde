<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * SET-16: size keys carry their unit as a whole word. The value is kept; only the key changes.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->rename('seo.html_budget_kb', 'seo.html_budget_kilobytes');
    }

    public function down(): void
    {
        $this->migrator->rename('seo.html_budget_kilobytes', 'seo.html_budget_kb');
    }
};
