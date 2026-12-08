<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The brand colour of the shop becomes a setting (ADR-0765); it starts as the colour the stylesheet was built with.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.brand_colour', '#2563eb');
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.brand_colour');
    }
};
