<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\MenuLocation;

/**
 * "Hizmetlerimiz" in the top bar with the five service pages under it (spec 099, ADR-0825): the same heading, hub and links the
 * footer group had, now opened from the strip above the header. Like every page group it leaves a menu alone where the heading is
 * already written.
 */
final class TopBarServicesSeeder extends FooterServicesGroupSeeder
{
    #[\Override]
    protected function location(): MenuLocation
    {
        return MenuLocation::TopBar;
    }

    #[\Override]
    protected function position(): int
    {
        return 0;
    }
}
