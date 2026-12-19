<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The year the shop was founded (owner's statement 19.12.2026: 2022): the structured data's `foundingDate` and the home page's about section.
 * It is changed in the general settings.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.founding_year', 2022);
    }

    public function down(): void
    {
        $this->migrator->delete('general.founding_year');
    }
};
