<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The dealership page's network (spec 108, ADR-0846, user decision 18.12.2026): besides the sales zones, a dealer may apply from the
 * European countries the shop does not sell to itself (the EFTA states and the United Kingdom), and the page shows the main markets
 * first, in the order the user named them.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.dealer_extra_countries', ['CH', 'LI', 'NO', 'IS', 'GB']);
        $this->migrator->add('general.dealer_featured_countries', ['DE', 'NL', 'FR', 'BE', 'AT', 'CH', 'LU', 'IT', 'ES', 'LI']);
    }

    public function down(): void
    {
        $this->migrator->delete('general.dealer_extra_countries');
        $this->migrator->delete('general.dealer_featured_countries');
    }
};
