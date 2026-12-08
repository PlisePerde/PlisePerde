<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The default validity of a new quote moves from config/b2b.php to the settings screen (O-08, hardcode rule).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('b2b.default_quote_validity_days', 15);
    }

    public function down(): void
    {
        $this->migrator->delete('b2b.default_quote_validity_days');
    }
};
