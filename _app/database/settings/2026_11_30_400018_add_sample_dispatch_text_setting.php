<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * When fabric samples are sent, shown next to the sample buttons (G-03). Empty: nothing is promised.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('services.sample_dispatch_text', []);
    }

    public function down(): void
    {
        $this->migrator->delete('services.sample_dispatch_text');
    }
};
