<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Concerns\HasSavedViews;
use App\Filament\Concerns\KeepsFiltersOutOfTheAddress;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Widgets\Lists\CustomersRegistrationChartWidget;
use Filament\Resources\Pages\ListRecords;

final class ListCustomers extends ListRecords
{
    use HasSavedViews;
    use KeepsFiltersOutOfTheAddress;

    protected function getHeaderActions(): array
    {
        return [$this->savedViewActions()];
    }

    #[\Override]
    protected static string $resource = CustomerResource::class;

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [CustomersRegistrationChartWidget::class];
    }
}
