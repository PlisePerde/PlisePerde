<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * `tax.prices_include_tax` was stored as true but read by nothing: every price was treated as net. Now that the setting works
 * (spec 062), it starts at the value that keeps every amount exactly as before (KK-01); the shop owner switches it on knowingly.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('tax.prices_include_tax', static fn (): bool => false);
    }

    public function down(): void
    {
        $this->migrator->update('tax.prices_include_tax', static fn (): bool => true);
    }
};
