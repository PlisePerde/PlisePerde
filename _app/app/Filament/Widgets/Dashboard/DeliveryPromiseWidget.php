<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Widgets\Dashboard\Concerns\ShowsTableFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Models\Order;
use App\Services\Localization\ShopClock;
use App\Services\Production\DeliveryPromises;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orders whose promised delivery day has passed or is at risk, the oldest promise first (admin-dashboard-widgets.md, D-02):
 * on made-to-measure goods a delay found late ends in a cancellation. No name and no amount is read.
 */
final class DeliveryPromiseWidget extends TableWidget
{
    use ShowsTableFailure;

    private const int ROWS = 8;

    #[\Override]
    protected static ?int $sort = 1;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    /** @var array{overdue: array<int, string>, at_risk: array<int, string>}|null worked out once per request */
    private ?array $broken = null;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:DeliveryPromiseWidget');
    }

    public function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->heading(__('order_ops.delivery_promises.heading'))
            ->description(fn (): string => (string) __('order_ops.delivery_promises.summary', ['overdue' => count($this->broken()['overdue']), 'risk' => count($this->broken()['at_risk'])]))
            ->query(fn (): Builder => Order::query()->select(['id', 'public_id', 'order_number', 'promised_delivery_date', 'status'])
                ->whereKey([...array_keys($this->broken()['overdue']), ...array_keys($this->broken()['at_risk'])])
                ->orderBy('promised_delivery_date')->orderBy('id')->limit(self::ROWS))
            ->columns([
                TextColumn::make('order_number')->label(__('admin.orders.number')),
                TextColumn::make('promised')->label(__('order_ops.delivery_promises.promised'))->state(fn (Order $record): string => CarbonImmutable::parse($this->promisedDay($record))->format(config()->string('regional.date_format'))),
                TextColumn::make('delay')->label(__('order_ops.delivery_promises.state'))->badge()
                    ->state(fn (Order $record): string => $this->delay($record))
                    ->color(fn (Order $record): string => isset($this->broken()['overdue'][$record->id]) ? 'danger' : 'warning'),
            ])
            ->recordUrl(static fn (Order $record): ?string => OrderResource::canView($record) ? OrderResource::getUrl('view', ['record' => $record]) : null)
            ->paginated(false)
            ->poll('60s.visible')
            ->emptyStateHeading(fn (): string => $this->emptyOrFailedHeading((string) __('order_ops.delivery_promises.empty')));
    }

    /**
     * @return array{overdue: array<int, string>, at_risk: array<int, string>}
     */
    private function broken(): array
    {
        return $this->broken ??= app(DeliveryPromises::class)->broken();
    }

    private function promisedDay(Order $record): string
    {
        return $this->broken()['overdue'][$record->id] ?? $this->broken()['at_risk'][$record->id] ?? '';
    }

    private function delay(Order $record): string
    {
        if (! isset($this->broken()['overdue'][$record->id])) {
            return (string) __('order_ops.delivery_promises.at_risk');
        }

        $days = (int) CarbonImmutable::parse($this->promisedDay($record))->diffInDays(CarbonImmutable::parse(app(ShopClock::class)->today()));

        return (string) __('order_ops.delivery_promises.overdue', ['days' => $days]);
    }
}
