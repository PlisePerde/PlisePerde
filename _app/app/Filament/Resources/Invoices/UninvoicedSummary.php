<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Invoicing\UninvoicedOrders;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The sums, filters, document link and file of the "orders without an invoice" list (DN-02, DN-03). Read only.
 */
final class UninvoicedSummary
{
    public static function section(): Section
    {
        $summary = once(static fn (): array => app(UninvoicedOrders::class)->summary());

        return Section::make(__('order_ops.uninvoiced.summary'))->columns(['default' => 1, 'md' => 2])->schema([
            TextEntry::make('totals')->label(__('order_ops.uninvoiced.totals'))->listWithLineBreaks()->placeholder('—')
                ->state(array_map(static fn (string $currency, int $minor): string => app(MoneyFormatter::class)->formatMinor($minor, $currency, app()->getLocale(), exact: true), array_keys($summary['totals']), array_values($summary['totals']))),
            TextEntry::make('reasons')->label(__('order_ops.uninvoiced.reasons'))->listWithLineBreaks()->placeholder('—')
                ->state(array_map(static fn (string $reason, int $count): string => __('admin_uninvoiced.reasons.'.$reason).': '.$count, array_keys($summary['reasons']), array_values($summary['reasons']))),
        ]);
    }

    /**
     * @return list<BaseFilter>
     */
    public static function filters(): array
    {
        return [
            SelectFilter::make('reason')->label(__('admin_uninvoiced.reason'))
                ->options(static fn (): array => array_combine(UninvoicedOrders::REASONS, array_map(static fn (string $reason): string => (string) __('admin_uninvoiced.reasons.'.$reason), UninvoicedOrders::REASONS)))
                ->query(static function (Builder $query, array $data): Builder {
                    $reason = $data['value'] ?? null;

                    if (is_string($reason) && $reason !== '') {
                        $query->getQuery()->whereIn('orders.id', app(UninvoicedOrders::class)->idsWithReason($reason));
                    }

                    return $query;
                }),
            Filter::make('placed')
                ->schema([DatePicker::make('from')->label(__('order_ops.uninvoiced.placed_from')), DatePicker::make('until')->label(__('order_ops.uninvoiced.placed_until'))])
                ->query(static function (Builder $query, array $data): Builder {
                    $timezone = app(GeneralSettings::class)->timezone;
                    $day = static fn (mixed $date): ?CarbonImmutable => is_string($date) && $date !== '' ? CarbonImmutable::parse(substr($date, 0, 10), $timezone) : null;

                    if (($from = $day($data['from'] ?? null)) instanceof CarbonImmutable) {
                        $query->getQuery()->where('orders.placed_at', '>=', $from->startOfDay()->utc());
                    }

                    if (($until = $day($data['until'] ?? null)) instanceof CarbonImmutable) {
                        $query->getQuery()->where('orders.placed_at', '<=', $until->endOfDay()->utc());
                    }

                    return $query;
                }),
        ];
    }

    /**
     * The document that is waiting or failed, where it can be dealt with.
     */
    public static function documentAction(): Action
    {
        return Action::make('openDocument')->label(__('order_ops.uninvoiced.open_document'))
            ->visible(static fn (Order $record): bool => self::documentOf($record) instanceof Invoice && InvoiceResource::canViewAny())
            ->url(static fn (Order $record): ?string => ($document = self::documentOf($record)) instanceof Invoice ? InvoiceResource::getUrl('view', ['record' => $document]) : null);
    }

    public static function export(): Action
    {
        return Action::make('exportUninvoiced')->label(__('order_ops.stock.export'))->color('gray')
            ->visible(static fn (): bool => InvoiceResource::canViewAny() && (bool) Auth::user()?->can('export_data'))
            ->action(static function (): StreamedResponse {
                abort_unless(InvoiceResource::canViewAny() && (bool) Auth::user()?->can('export_data'), 403);
                app(AuditLogger::class)->record('export', 'uninvoiced_orders_exported', 'Orders without an invoice exported', [], null, Auth::user());

                return response()->streamDownload(static function (): void {
                    $out = fopen('php://output', 'wb');

                    if ($out === false) {
                        return;
                    }

                    $orders = app(UninvoicedOrders::class);
                    CsvFile::begin($out);
                    fputcsv($out, array_map(static fn (string $column): string => (string) __('admin_uninvoiced.export_columns.'.$column), ['order_number', 'placed_at', 'status', 'currency', 'total', 'reason']), CsvFile::DELIMITER, '"', '');

                    foreach ($orders->query()->lazyById() as $order) {
                        fputcsv($out, SpreadsheetText::row([$order->order_number, $order->placed_at === null ? '' : app(ShopClock::class)->panelDateTime($order->placed_at), (string) __('order_statuses.'.$order->getRawOriginal('status')), $order->currency_code, CsvFile::amount($order->total_minor), (string) __('admin_uninvoiced.reasons.'.$orders->reason($order))]), CsvFile::DELIMITER, '"', '');
                    }

                    fclose($out);
                }, 'uninvoiced-orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }

    private static function documentOf(Order $order): ?Invoice
    {
        return Invoice::query()->where('order_id', $order->id)->where('kind', 'sale')->orderByDesc('id')->first();
    }
}
