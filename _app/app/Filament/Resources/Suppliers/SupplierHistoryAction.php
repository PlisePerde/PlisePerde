<?php

declare(strict_types=1);

namespace App\Filament\Resources\Suppliers;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\Purchasing\SupplierRecord;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use stdClass;

/**
 * Open and late orders, delivery performance and the latest orders of a supplier, read only (AZ-03).
 */
final class SupplierHistoryAction
{
    public static function make(): Action
    {
        return Action::make('history')
            ->label(__('order_ops.supplier.history'))
            ->color('gray')
            ->visible(static function (Supplier $record): bool {
                $user = Auth::user();

                return $user !== null && $user->can('viewAny', PurchaseOrder::class) && $user->can('view', $record);
            })
            ->slideOver()
            ->modalSubmitAction(false)
            ->schema(static fn (Supplier $record): array => self::sections($record));
    }

    /**
     * @return list<Section>
     */
    private static function sections(Supplier $supplier): array
    {
        $record = app(SupplierRecord::class);
        $figures = $record->performance($supplier->id);
        $rows = array_map(static function (stdClass $order): array {
            $model = PurchaseOrder::query()->where('public_id', $order->public_id)->first();

            return [
                'number' => (string) $order->po_number, 'status' => (string) __('admin.purchasing.statuses.'.$order->status),
                'expected' => $order->expected_date === null ? '—' : CarbonImmutable::parse((string) $order->expected_date)->format(config()->string('regional.date_format')),
                'url' => $model instanceof PurchaseOrder && PurchaseOrderResource::canView($model) ? PurchaseOrderResource::getUrl('view', ['record' => $model]) : null,
            ];
        }, $record->recentOrders($supplier->id));

        return [
            Section::make(__('order_ops.supplier.performance'))->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('open')->label(__('order_ops.supplier.open'))->state($figures['open']),
                TextEntry::make('overdue')->label(__('order_ops.supplier.overdue'))->state($figures['overdue'])->color($figures['overdue'] > 0 ? 'danger' : null),
                TextEntry::make('on_time')->label(__('order_ops.supplier.on_time'))->helperText(__('order_ops.supplier.on_time_hint'))->state($figures['judged'] === 0 ? '—' : (string) __('order_ops.supplier.ratio', ['on_time' => $figures['on_time'], 'judged' => $figures['judged']])),
                TextEntry::make('average_days')->label(__('order_ops.supplier.average_days'))->state($figures['average_days'] === null ? '—' : (string) __('order_ops.suggestions.lead_days', ['days' => $figures['average_days']])),
            ]),
            Section::make(__('order_ops.supplier.recent'))->schema([
                $rows === []
                    ? TextEntry::make('none')->hiddenLabel()->state(__('order_ops.material.none'))
                    : RepeatableEntry::make('orders')->hiddenLabel()->state($rows)
                        ->table([TableColumn::make(__('admin.purchasing.number')), TableColumn::make(__('admin_common.status')), TableColumn::make(__('admin.purchasing.expected'))])
                        ->schema([
                            TextEntry::make('number')->url(static fn (TextEntry $component): ?string => data_get($component->getContainer()->getConstantState(), 'url')),
                            TextEntry::make('status'),
                            TextEntry::make('expected'),
                        ]),
            ]),
        ];
    }
}
