<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.announcement_starts_at');
        $this->migrator->add('appearance.announcement_ends_at');
        $this->migrator->add('appearance.announcement_link', []);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.announcement_starts_at');
        $this->migrator->delete('appearance.announcement_ends_at');
        $this->migrator->delete('appearance.announcement_link');
    }
};
