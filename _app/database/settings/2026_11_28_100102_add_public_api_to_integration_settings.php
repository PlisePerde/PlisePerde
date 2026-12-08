<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The public read-only API stays closed until its release is decided (ADR-0063).
        $this->migrator->add('integrations.public_api_enabled', false);
    }
};
