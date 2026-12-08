<?php

declare(strict_types=1);

namespace App\Filament\Resources\BankTransfers\Pages;

use App\Enums\BankTransferStatus;
use App\Filament\Resources\BankTransfers\BankTransferResource;
use App\Filament\Widgets\Lists\BankTransferStatusChartWidget;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListBankTransfers extends ListRecords
{
    #[\Override]
    protected static string $resource = BankTransferResource::class;

    /**
     * The queue that waits for a decision opens first; the rest is one tab away (H-07).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $only = static fn (BankTransferStatus $status): Tab => Tab::make(__('admin.bank_transfer.statuses.'.$status->value))
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->tap(static fn (Builder $filtered) => $filtered->getQuery()->where('bank_transfer_payments.status', $status->value)));

        return [
            'review' => $only(BankTransferStatus::TransferReceived),
            'awaiting' => $only(BankTransferStatus::AwaitingTransfer),
            'all' => Tab::make(__('order_ops.bank.all_tab')),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [BankTransferStatusChartWidget::class];
    }
}
