<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Contracts\CustomerPanelPageSlugs;
use App\Services\Routing\CustomerPanelPaths;
use Filament\Facades\Filament;

final readonly class FilamentCustomerPanelPageSlugs implements CustomerPanelPageSlugs
{
    public function firstSegments(): array
    {
        $panel = Filament::getPanel(CustomerPanelPaths::PANEL_ID);
        $segments = [];

        foreach ($panel?->getPages() ?? [] as $page) {
            $segment = explode('/', trim($page::getSlug($panel), '/'))[0];

            if ($segment !== '') {
                $segments[] = $segment;
            }
        }

        return array_values(array_unique($segments));
    }
}
