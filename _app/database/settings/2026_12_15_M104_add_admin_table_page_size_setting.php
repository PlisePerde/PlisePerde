<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * How many rows an admin table lists per page (spec 077): it was a fixed 25; the shop now chooses it, starting at 25.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.admin_table_page_size', 25);
    }

    public function down(): void
    {
        $this->migrator->delete('general.admin_table_page_size');
    }
};
