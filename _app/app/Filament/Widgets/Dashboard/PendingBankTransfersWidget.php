<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\BankTransferStatus;
use App\Filament\Resources\BankTransfers\BankTransferResource;
use App\Filament\Support\RowLookup;
use App\Filament\Widgets\Dashboard\Concerns\ShowsTableFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Models\BankTransferPayment;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Payments\TransferReviewDeadline;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * W3: bank transfers that still wait for the customer or for a reviewer, the ones that expire first on top
 * (admin-dashboard-widgets.md §6.4). Order number, amount, status and the time left; never a name, an IBAN or an account holder.
 */
final class PendingBankTransfersWidget extends TableWidget
{
    use ShowsTableFailure;

    private const int ROWS = 8;

    #[\Override]
    protected static ?int $sort = 4;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:PendingBankTransfersWidget', 'view_prices');
    }

    public function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->heading(__('admin_dashboard.transfers.heading'))
            ->query(fn (): Builder => TransferReviewDeadline::withOverdueColumn(BankTransferPayment::query()
                ->select(['bank_transfer_payments.id', 'order_id', 'amount_minor', 'currency_code', 'status', 'expires_at'])
                ->addSelect(['order_number' => RowLookup::value('orders', 'order_number', 'bank_transfer_payments', 'order_id')]))
                ->whereIn('status', array_map(static fn (BankTransferStatus $status): string => $status->value, array_filter(BankTransferStatus::cases(), static fn (BankTransferStatus $status): bool => $status->isOpen())))
                ->orderBy('expires_at')
                ->orderBy('bank_transfer_payments.id')
                ->limit(self::ROWS))
            ->columns([
                TextColumn::make('order_number')->label(__('admin_dashboard.transfers.order')),
                TextColumn::make('amount_minor')->label(__('admin_dashboard.transfers.amount'))
                    ->state(static fn (BankTransferPayment $record): string => app(MoneyFormatter::class)->formatMinor($record->amount_minor, $record->currency_code, app()->getLocale())),
                TextColumn::make('status')->label(__('admin_dashboard.transfers.status'))->badge()
                    ->state(static fn (BankTransferPayment $record): string => __('admin.bank_transfer.statuses.'.$record->status))
                    ->color(static fn (BankTransferPayment $record): string => $record->status === BankTransferStatus::AwaitingTransfer->value ? 'warning' : 'info'),
                TextColumn::make('remaining')->label(__('admin_dashboard.transfers.remaining'))
                    ->state(fn (BankTransferPayment $record): string => $this->remaining($record))
                    // A payment deadline is also written as an absolute date and time (turkish-writing.md 8.2).
                    ->description(static fn (BankTransferPayment $record): string => app(ShopClock::class)->panelDateTime($record->expires_at)),
            ])
            ->recordUrl(static fn (BankTransferPayment $record): ?string => BankTransferResource::canViewAny() && BankTransferResource::canView($record) ? BankTransferResource::getUrl('index', ['filters' => ['status' => ['value' => $record->status]], 'search' => (string) $record->getAttribute('order_number')]) : null)
            ->headerActions([
                Action::make('all')->label(__('admin_dashboard.see_all'))->color('gray')->url(BankTransferResource::getUrl('index'))->visible(BankTransferResource::canViewAny()),
            ])
            ->paginated(false)
            ->poll('60s.visible')
            ->emptyStateHeading(fn (): string => $this->emptyOrFailedHeading((string) __('admin_dashboard.transfers.empty')));
    }

    /**
     * An unpaid transfer counts down to its expiry; a reported one waits for a person (the review deadline is the one of the bank transfer list).
     */
    private function remaining(BankTransferPayment $record): string
    {
        if ($record->status === BankTransferStatus::AwaitingTransfer->value) {
            return $record->expires_at->isPast()
                ? __('admin_dashboard.transfers.expired')
                : $record->expires_at->diffForHumans(now(), ['parts' => 2, 'short' => true, 'syntax' => CarbonInterface::DIFF_ABSOLUTE]);
        }

        return (bool) $record->getAttribute('review_overdue') ? __('admin_dashboard.transfers.review_overdue') : __('admin_dashboard.transfers.in_review');
    }
}
