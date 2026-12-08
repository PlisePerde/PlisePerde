<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Contracts\CustomerLinks;
use App\Filament\Customer\Pages\Orders;
use App\Filament\Customer\Pages\Security;
use App\Services\Routing\CustomerPanelPaths;

final class FilamentCustomerLinks implements CustomerLinks
{
    public function orders(?string $locale = null): string
    {
        return Orders::getUrl(panel: $this->panelId($locale));
    }

    public function security(?string $locale = null): string
    {
        return Security::getUrl(panel: $this->panelId($locale));
    }

    private function panelId(?string $locale): string
    {
        $paths = app(CustomerPanelPaths::class);

        return $paths->panelId($paths->memberLocale($locale ?? $paths->defaultLocale()));
    }
}
