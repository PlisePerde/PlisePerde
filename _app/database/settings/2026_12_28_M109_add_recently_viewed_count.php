<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * How many recently viewed products the visitor's browser remembers and the "Recently Viewed" list shows.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.recently_viewed_count', 12);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.recently_viewed_count');
    }
};
