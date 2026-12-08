<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support;

use App\Filament\Customer\Support\Overview\ActiveOrderSection;
use App\Filament\Customer\Support\Overview\ArrivalsSection;
use App\Filament\Customer\Support\Overview\HelpSection;
use App\Filament\Customer\Support\Overview\PendingActionCallouts;
use App\Filament\Customer\Support\Overview\ProfileCompletionSection;
use App\Filament\Customer\Support\Overview\QuickLinksSection;
use App\Filament\Customer\Support\Overview\RecentOrdersSection;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;

/**
 * Lays out the /hesabim/ overview from what AccountDashboard collected (CP-01: the panel content is Filament components).
 * Sections with nothing to show are left out.
 */
final readonly class AccountOverview
{
    /**
     * @param  array<string, mixed>  $dashboard
     * @return list<Component>
     */
    public static function components(array $dashboard): array
    {
        return array_values(array_filter([
            ...PendingActionCallouts::make($dashboard['pending_actions']),
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Grid::make(1)->columnSpan(['lg' => 2])->schema([
                    ActiveOrderSection::make($dashboard['active_order'], $dashboard['store_url']),
                    RecentOrdersSection::make($dashboard['recent_orders']),
                    QuickLinksSection::make($dashboard['quick_links']),
                ]),
                Grid::make(1)->extraAttributes(['class' => 'account-aside'])->schema(array_values(array_filter([
                    ProfileCompletionSection::make($dashboard['profile']),
                    HelpSection::make($dashboard['help']),
                ]))),
            ]),
            ArrivalsSection::make($dashboard['arrivals']),
        ]));
    }
}
