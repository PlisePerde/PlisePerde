<?php

declare(strict_types=1);

namespace App\Filament\Resources\BackInStockSubscriptions\Pages;

use App\Filament\Resources\BackInStockSubscriptions\BackInStockSubscriptionResource;
use App\Services\Automations\AutomationRegistry;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

final class ListBackInStockSubscriptions extends ListRecords
{
    #[\Override]
    protected static string $resource = BackInStockSubscriptionResource::class;

    #[\Override]
    public function getSubheading(): ?string
    {
        $registry = app(AutomationRegistry::class);

        return $registry->isOn($registry->find('back_in_stock')) ? null : (string) __('order_ops.stock_alert.automation_off');
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [Action::make('demand')->label(__('order_ops.stock_alert.demand'))->color('gray')->url(static fn (): string => BackInStockSubscriptionResource::getUrl('demand'))];
    }
}
