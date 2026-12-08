<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Recently viewed products also on category, product and cart pages (K-09).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.recently_viewed_everywhere', true);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.recently_viewed_everywhere');
    }
};
