<?php

declare(strict_types=1);

namespace App\Filament\Resources\CashOnDelivery;

use App\Data\Payments\CashCollection;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Filament\Resources\CashOnDelivery\Pages\ListCashOnDelivery;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Shipments\ShipmentQueues;
use App\Filament\Support\WaitingQueue;
use App\Models\Order;
use App\Models\User;
use App\Services\Cache\RequestMemo;
use App\Services\Localization\MinorUnits;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Payments\CashOnDeliveryPayments;
use App\Services\Payments\CashOnDeliveryRefusals;
use App\ValueObjects\Money;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * Cash on delivery at /admin/cash-on-delivery/: confirm the order, record the collected money, mark a refused delivery
 * (docs/06-panels/blueprints/admin-cash-on-delivery.md, ODM-38, ODM-39).
 */
final class CashOnDeliveryResource extends Resource implements WaitingQueue
{
    private const string CONFIRM_PERMISSION = 'confirm_cash_on_delivery';

    private const string COLLECT_PERMISSION = 'record_cash_collection';

    private const string AMOUNT_PATTERN = '/^\d{1,12}([.,]\d{1,2})?$/';

    #[Override]
    protected static ?string $model = Order::class;

    #[Override]
    protected static ?string $slug = 'cash-on-delivery';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    /**
     * Orders waiting to be confirmed by phone (I-06).
     */
    public static function getNavigationBadge(): ?string
    {
        $count = (int) app(RequestMemo::class)->remember('queue-badge:cash-on-delivery', static fn (): int => self::waitingQuery()->count());

        return $count > 0 ? (string) $count : null;
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<Order>
     */
    public static function waitingQuery(): Builder
    {
        return self::waitingConfirmation(Order::query()->where('payment_method', PaymentMethod::CashOnDelivery->value));
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    /**
     * @return Builder<Order>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        $query = Order::query()->select('orders.*')->where('payment_method', PaymentMethod::CashOnDelivery->value);

        if (self::seesContacts()) {
            CashOnDeliveryContacts::select($query);
        }

        $shipment = static fn (string $column): QueryBuilder => DB::table('shipments')->select($column)->whereColumn('shipments.order_id', 'orders.id')->orderByDesc('id')->limit(1);

        return $query
            ->addSelect([
                'call_count' => CashOnDeliveryFollowUp::callCount(),
                'earlier_refusals' => CashOnDeliveryFollowUp::earlierRefusals(),
                'tracking_number' => $shipment('tracking_number'),
                'shipment_status' => $shipment('status'),
                'delivered_on' => $shipment('delivered_at'),
            ])
            ->withExists([
                'cashCollections as is_collected',
                'cashRefusals as is_refused',
                'cashRefusals as is_stock_returned' => static fn (Builder $refusals): Builder => $refusals->whereNotNull('stock_returned_at'),
            ]);
    }

    private static function seesContacts(): bool
    {
        return (bool) Auth::user()?->can('view_personal_data');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')->label(__('admin.orders.number'))->url(static fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereLike('order_number', '%'.app(OrderNumberFormat::class)->searchTerm($search).'%')),
                TextColumn::make('customer_name')->label(__('admin.orders.customer'))->wrap()->visible(static fn (): bool => self::seesContacts())
                    ->searchable(condition: static fn (): bool => self::seesContacts(), query: static fn (Builder $query, string $search): Builder => CashOnDeliveryContacts::search($query, $search)),
                TextColumn::make('customer_phone')->label(__('admin.customers.phone'))->visible(static fn (): bool => self::seesContacts())->placeholder('—')
                    ->url(static fn (Order $record): ?string => filled($record->getAttribute('customer_phone')) ? 'tel:'.$record->getAttribute('customer_phone') : null),
                TextColumn::make('customer_district')->label(__('admin_dashboard.appointments.district'))->visible(static fn (): bool => self::seesContacts())->placeholder('—')->toggleable(),
                TextColumn::make('status')->label(__('admin_common.status'))->badge(),
                TextColumn::make('total_minor')->label(__('admin.orders.total'))->sortable()
                    ->summarize(Summarizer::make()->label(__('order_ops.cod.listed_total'))->using(static fn (QueryBuilder $query): string => self::totalOf($query)))
                    ->state(static fn (Order $record): string => app(MoneyFormatter::class)->formatMinor($record->total_minor, $record->currency_code, app()->getLocale()))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextColumn::make('is_collected')->label(__('payments_admin.cod.collection'))->badge()->placeholder('—')
                    // "Waiting" only where money can still come in: not before confirmation and never on a cancelled order.
                    ->state(static fn (Order $record): ?bool => $record->getAttribute('is_collected') ? true : (in_array($record->status->value, self::collectibleStatuses(), true) ? false : null))
                    ->formatStateUsing(static fn (mixed $state): string => __('payments_admin.cod.'.($state ? 'collected' : 'waiting')))
                    ->color(static fn (mixed $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('since_delivery')->label(__('order_ops.cod.since_delivery'))->placeholder('—')
                    ->state(static fn (Order $record): ?string => self::daysSinceDelivery($record)),
                TextColumn::make('tracking_number')->label(__('order_ops.cod.tracking'))->placeholder('—')->toggleable(),
                TextColumn::make('shipment_problem')->label(__('order_ops.cod.shipment'))->badge()->color('danger')->placeholder('—')
                    ->state(static fn (Order $record): ?string => in_array($record->getAttribute('shipment_status'), ShipmentQueues::PROBLEM_STATUSES, true) ? (string) __('order_ops.cod.shipment_problem') : null),
                TextColumn::make('call_count')->label(__('order_ops.cod.calls'))->numeric()->toggleable(),
                TextColumn::make('earlier_refusals')->label(__('order_ops.cod.earlier_refusals'))->numeric()->placeholder('—')->toggleable()
                    ->visible(static fn (): bool => self::seesContacts())
                    ->state(static fn (Order $record): ?int => $record->user_id === null ? null : (int) $record->getAttribute('earlier_refusals')),
                TextColumn::make('is_refused')->label(__('payments_admin.cod.refusal'))->badge()
                    ->formatStateUsing(static fn (mixed $state): ?string => $state ? trans()->string('payments_admin.cod.refused') : null)
                    ->color('danger')->placeholder('—'),
                TextColumn::make('payment_due_at')->label(__('payments_admin.cod.deadline'))->dateTime()->sortable()->placeholder('—')
                    ->state(static fn (Order $record): mixed => $record->status === OrderStatus::PendingPayment ? $record->getAttribute('payment_due_at') : null),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(collect(OrderStatus::cases())->mapWithKeys(static fn (OrderStatus $status): array => [$status->value => __('admin.orders.statuses.'.$status->value)])->all())
                    ->multiple(),
                Filter::make('pending_collection')->label(__('payments_admin.cod.filter_pending_collection'))
                    ->query(static fn (Builder $query): Builder => self::waitingCollection($query)),
                Filter::make('refused')->label(__('payments_admin.cod.filter_refused'))->query(static fn (Builder $query): Builder => $query->whereHas('cashRefusals')),
            ])
            ->recordActions([
                ViewAction::make()->url(static fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
                self::confirmAction(),
                CashOnDeliveryFollowUp::logCallAction(self::CONFIRM_PERMISSION),
                CashOnDeliveryFollowUp::cancelAction(),
                self::collectionAction(),
                self::refusalAction(),
                self::returnStockAction(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCashOnDelivery::route('/')];
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return parent::canViewAny()
            && $user instanceof User
            && ($user->can(self::CONFIRM_PERMISSION) || $user->can(self::COLLECT_PERMISSION));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.cash_on_delivery');
    }

    public static function getPluralModelLabel(): string
    {
        return __('payments_admin.cod.title');
    }

    /**
     * Everything still waiting for staff: a confirmation, a parcel on its way, a delivery, or money that is not recorded.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function openWork(Builder $query): Builder
    {
        return $query->where(static function (Builder $open): void {
            $open->whereIn('orders.status', [OrderStatus::PendingPayment->value, OrderStatus::Shipped->value, OrderStatus::Delivered->value])
                ->orWhere(static fn (Builder $unpaid): Builder => self::waitingCollection($unpaid))
                // A refused parcel stays open until its goods are back in stock.
                ->orWhereHas('cashRefusals', static fn (Builder $refusals): Builder => $refusals->whereNull('stock_returned_at'));
        });
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function waitingConfirmation(Builder $query): Builder
    {
        return $query->whereIn('orders.status', [OrderStatus::PendingPayment->value]);
    }

    /**
     * Sent parcels without a recorded collection, whatever happened to the order since.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function waitingCollection(Builder $query): Builder
    {
        return $query->whereIn('orders.status', self::collectibleStatuses())->whereDoesntHave('cashCollections')->whereDoesntHave('cashRefusals');
    }

    /**
     * @return list<string>
     */
    private static function collectibleStatuses(): array
    {
        return [OrderStatus::Shipped->value, OrderStatus::Delivered->value, OrderStatus::Completed->value];
    }

    private static function confirmAction(): Action
    {
        return Action::make('confirm')
            ->label(__('payments_admin.cod.confirm'))
            ->color('success')
            ->visible(static fn (Order $record): bool => $record->status === OrderStatus::PendingPayment && (bool) Auth::user()?->can(self::CONFIRM_PERMISSION))
            ->schema([Textarea::make('note')->label(__('payments_admin.cod.note'))->required()->maxLength(500)])
            ->action(static function (Order $record, array $data): void {
                $actor = self::actor(self::CONFIRM_PERMISSION);

                self::attempt(static function () use ($record, $actor, $data): bool {
                    app(CashOnDeliveryPayments::class)->confirm($record, $actor->id, (string) $data['note']);

                    return true;
                }, 'payments_admin.cod.confirmed', 'payments_admin.cod.confirmed');
            });
    }

    private static function collectionAction(): Action
    {
        $open = static fn (Order $record): int => app(CashOnDeliveryPayments::class)->openMinor($record);
        $differs = static function (Get $get, Order $record) use ($open): int {
            $typed = trim((string) $get('amount'));

            return preg_match(self::AMOUNT_PATTERN, $typed) === 1 ? MinorUnits::parse($typed) - $open($record) : 0;
        };

        return Action::make('recordCollection')
            ->label(__('payments_admin.cod.record_collection'))
            ->color('success')
            ->visible(static fn (Order $record): bool => in_array($record->status->value, self::collectibleStatuses(), true) && ! (bool) $record->getAttribute('is_collected') && (bool) Auth::user()?->can(self::COLLECT_PERMISSION))
            ->schema(static fn (Order $record): array => [
                // Nothing is filled in: the amount is read from the carrier's report, not assumed from the order.
                TextInput::make('amount')->label(__('payments_admin.cod.amount'))->required()->suffix($record->currency_code)->live(onBlur: true)->rule('regex:'.self::AMOUNT_PATTERN)
                    ->helperText(static fn (): ?string => Auth::user()?->can('view_prices') ? (string) __('payments_admin.cod.open_amount', ['amount' => app(MoneyFormatter::class)->formatMinor($open($record), $record->currency_code, app()->getLocale())]) : null),
                DatePicker::make('received_on')->label(__('payments_admin.cod.received_on'))->native(false)->displayFormat('d.m.Y')->required()
                    ->default(static fn (): string => app(ShopClock::class)->today())->maxDate(static fn (): string => app(ShopClock::class)->today()),
                TextInput::make('reference')->label(__('payments_admin.cod.reference'))->maxLength(100),
                Callout::make(__('payments_admin.cod.short_warning'))->danger()->visible(static fn (Get $get): bool => $differs($get, $record) < 0),
                Callout::make(__('payments_admin.cod.over_warning'))->warning()->visible(static fn (Get $get): bool => $differs($get, $record) > 0),
                Textarea::make('note')->label(__('payments_admin.cod.note'))->maxLength(500)->required(static fn (Get $get): bool => $differs($get, $record) !== 0),
            ])
            ->action(static function (Order $record, array $data): void {
                $actor = self::actor(self::COLLECT_PERMISSION);
                $collection = new CashCollection(
                    MinorUnits::parse((string) $data['amount']),
                    substr((string) $data['received_on'], 0, 10),
                    isset($data['reference']) ? (string) $data['reference'] : null,
                    isset($data['note']) ? (string) $data['note'] : null,
                );

                self::attempt(static fn (): bool => app(CashOnDeliveryPayments::class)->recordCollection($record, $actor->id, $collection), 'payments_admin.cod.collection_recorded', 'payments_admin.cod.collection_already');
            });
    }

    private static function refusalAction(): Action
    {
        return Action::make('markRefusal')
            ->label(__('payments_admin.cod.mark_refusal'))
            ->color('danger')
            ->visible(static fn (Order $record): bool => $record->status === OrderStatus::Shipped && ! (bool) $record->getAttribute('is_refused') && ! (bool) $record->getAttribute('is_collected') && (bool) Auth::user()?->can(self::CONFIRM_PERMISSION))
            ->schema([Textarea::make('note')->label(__('payments_admin.cod.note'))->required()->maxLength(500)])
            ->action(static function (Order $record, array $data): void {
                $actor = self::actor(self::CONFIRM_PERMISSION);

                self::attempt(static fn (): bool => app(CashOnDeliveryRefusals::class)->record($record, $actor->id, (string) $data['note']), 'payments_admin.cod.refusal_recorded', 'payments_admin.cod.refusal_already');
            });
    }

    private static function returnStockAction(): Action
    {
        return Action::make('returnStock')
            ->label(__('cod_refusal.return_stock'))
            ->color('gray')
            ->requiresConfirmation()
            ->visible(static fn (Order $record): bool => (bool) $record->getAttribute('is_refused') && ! (bool) $record->getAttribute('is_stock_returned') && (bool) Auth::user()?->can(self::CONFIRM_PERMISSION))
            ->action(static function (Order $record): void {
                $actor = self::actor(self::CONFIRM_PERMISSION);

                self::attempt(static fn (): bool => app(CashOnDeliveryRefusals::class)->returnStock($record, $actor->id), 'cod_refusal.stock_returned', 'cod_refusal.stock_already');
            });
    }

    /**
     * The sum of the listed orders, shown only when they share one currency (a sum over two currencies means nothing).
     */
    private static function totalOf(QueryBuilder $query): string
    {
        $totals = $query->selectRaw('currency_code, currency_exponent, sum(total_minor) as total')->groupBy('currency_code', 'currency_exponent')->get();

        $row = $totals->first();

        if ($totals->count() !== 1 || $row === null) {
            return '—';
        }

        return app(MoneyFormatter::class)->format(Money::ofMinor((int) $row->total, (string) $row->currency_code, (int) $row->currency_exponent), app()->getLocale());
    }

    private static function daysSinceDelivery(Order $record): ?string
    {
        $delivered = $record->getAttribute('delivered_on');

        if ($delivered === null || $record->getAttribute('is_collected') || ! in_array($record->status->value, self::collectibleStatuses(), true)) {
            return null;
        }

        return (string) __('order_ops.cod.days', ['days' => (int) CarbonImmutable::parse((string) $delivered, 'UTC')->diffInDays(now())]);
    }

    private static function actor(string $permission): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can($permission), 403);

        return $actor;
    }

    /**
     * @param  callable(): bool  $operation  true when the change was applied, false when it had already been applied
     */
    private static function attempt(callable $operation, string $appliedKey, string $alreadyKey): void
    {
        try {
            $applied = $operation();
            $notification = Notification::make()->title(__($applied ? $appliedKey : $alreadyKey));
            ($applied ? $notification->success() : $notification->warning())->send();
        } catch (PaymentNotAllowedException $refusal) {
            Notification::make()->title(__('payments_admin.cod.reasons.'.$refusal->reason()))->warning()->send();
        }
    }
}
