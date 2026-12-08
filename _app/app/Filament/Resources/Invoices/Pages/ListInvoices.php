<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Services\Invoicing\UninvoicedOrders;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListInvoices extends ListRecords
{
    #[\Override]
    protected static string $resource = InvoiceResource::class;

    /**
     * Documents that wait for someone: a number to be cut by hand, or a failure at the integrator (J-05).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        /** @param Builder<Invoice> $query */
        $manual = static function (Builder $query): Builder {
            $query->getQuery()->where('status', InvoiceStatus::Pending->value)->where('provider', 'manual');

            return $query;
        };
        /** @param Builder<Invoice> $query */
        $failed = static function (Builder $query): Builder {
            $query->getQuery()->where('status', InvoiceStatus::Failed->value);

            return $query;
        };

        return [
            'all' => Tab::make(__('order_ops.invoice.tabs.all')),
            'manual' => Tab::make(__('order_ops.invoice.tabs.manual'))->modifyQueryUsing($manual)->badge(static fn (): ?int => $manual(Invoice::query())->count() ?: null)->badgeColor('warning'),
            'failed' => Tab::make(__('order_ops.invoice.tabs.failed'))->modifyQueryUsing($failed)->badge(static fn (): ?int => $failed(Invoice::query())->count() ?: null)->badgeColor('danger'),
        ];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('uninvoiced')
                ->label(__('admin_uninvoiced.title'))
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color('gray')
                ->badge(static fn (): ?int => app(UninvoicedOrders::class)->waitingCount() ?: null)
                ->url(static fn (): string => InvoiceResource::getUrl('uninvoiced')),
        ];
    }
}
