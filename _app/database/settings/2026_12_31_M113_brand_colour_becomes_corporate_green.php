<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The shop's own colours replace the blue the stylesheet was first built with: the brand colour is the green `#83bd81`, the colour the
 * stylesheet is built with now. A shop whose panel still holds the old blue default follows; a colour chosen by hand stays.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('appearance.brand_colour', static fn (string $colour): string => strtolower($colour) === '#2563eb' ? '#83bd81' : $colour);
    }

    public function down(): void
    {
        $this->migrator->update('appearance.brand_colour', static fn (string $colour): string => strtolower($colour) === '#83bd81' ? '#2563eb' : $colour);
    }
};
