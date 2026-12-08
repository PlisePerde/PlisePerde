<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests;

use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Filament\Resources\ReturnRequests\Actions\ReturnActionGuard;
use App\Filament\Resources\ReturnRequests\Actions\ReturnFileActions;
use App\Filament\Resources\ReturnRequests\Actions\ReturnMoneyActions;
use App\Filament\Resources\ReturnRequests\Actions\ReturnReviewActions;
use App\Filament\Resources\ReturnRequests\Pages\ListReturnRequests;
use App\Filament\Resources\ReturnRequests\Pages\ViewReturnRequest;
use App\Filament\Resources\ReturnRequests\Schemas\ReturnRequestInfolist;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\QueueBulkAction;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Filament\Support\WaitingQueue;
use App\Models\ReturnRequest;
use App\Services\Localization\MoneyFormatter;
use App\Services\Returns\ReturnHistory;
use App\Services\Returns\ReturnRefunds;
use App\Services\Returns\ReturnReview;
use App\ValueObjects\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Return requests for staff (docs/06-panels/blueprints/admin-return-request.md). Review steps go through ReturnReview,
 * stock through ReturnInspection, money through ReturnRefunds; every action re-checks its permission inside the action.
 */
final class ReturnRequestResource extends Resource implements WaitingQueue
{
    #[\Override]
    protected static ?string $model = ReturnRequest::class;

    #[\Override]
    protected static ?string $slug = 'return-request';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order')->label(__('admin.orders.number'))->state(static fn (ReturnRequest $record): string => (string) $record->getAttribute('order_number'))->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'order_id', 'orders', 'order_number', $search)),
                TextColumn::make('customer')->label(__('admin.orders.customer'))->placeholder('—')
                    ->state(static fn (ReturnRequest $record): ?string => is_string($record->getAttribute('customer_name')) ? trim($record->getAttribute('customer_name')) : null)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => ReturnContactSearch::apply($query, $search))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('product')->label(__('admin.orders.product'))->placeholder('—')->wrap()->toggleable()
                    ->state(static fn (ReturnRequest $record): ?string => is_string($record->getAttribute('product_name')) ? $record->getAttribute('product_name') : null),
                TextColumn::make('reason_code')->label(__('admin.returns.reason'))->formatStateUsing(static fn (string $state): string => (string) __('customer.returns.reasons.'.$state)),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state, ReturnRequest $record): string => ReturnStatusLabel::for($state, (bool) $record->getAttribute('resolved_without_pickup'))),
                IconColumn::make('is_late')->label(__('admin.returns.late'))->boolean(),
                TextColumn::make('excess_pending')->label(__('admin_exchange.excess_pending_column'))->badge()->color('danger')->placeholder('—')
                    ->state(static fn (ReturnRequest $record): ?string => self::pendingExcessLabel($record))->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextColumn::make('refund_due')->label(__('refund_due.label'))->badge()->placeholder('—')
                    ->state(static fn (ReturnRequest $record): ?string => RefundDueColumn::text($record))
                    ->color(static fn (ReturnRequest $record): string => RefundDueColumn::color($record)),
                TextColumn::make('age')->label(__('order_ops.opened_at'))->state(static fn (ReturnRequest $record): mixed => $record->getAttribute('requested_at'))->since(),
                TextColumn::make('requested_at')->label(__('admin.stock.when'))->dateTime()->sortable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'order_number' => RowLookup::value('orders', 'order_number', 'returns', 'order_id'),
                'has_refund' => DB::table('refunds')->selectRaw('count(*) > 0')->whereColumn('refunds.return_id', 'returns.id'),
                'resolved_without_pickup' => app(ReturnHistory::class)->resolvedWithoutPickupSubSelect(),
                'customer_name' => ReturnContactSearch::nameSubSelect(),
                'product_name' => DB::table('return_items as ri')->join('order_items as oi', 'oi.id', '=', 'ri.order_item_id')->select('oi.product_title_snapshot')->whereColumn('ri.return_id', 'returns.id')->orderBy('ri.order_item_id')->limit(1),
            ]))
            // A work view serves the longest wait first; the full list shows the newest first.
            ->defaultSort(static function (Builder $query, ListReturnRequests $livewire): Builder {
                $query->getQuery()->orderBy('returns.id', in_array($livewire->activeTab, [null, 'all'], true) ? 'desc' : 'asc');

                return $query;
            })
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(ReturnStatus::class)),
                Filter::make('refund_due')->label(__('refund_due.filter'))->toggle()
                    ->query(static fn (Builder $query): Builder => $query->tap(static function (Builder $returns): void {
                        $returns->getQuery()->where('reason_code', 'withdrawal')->whereNotIn('status', ['rejected', 'cancelled_by_customer', 'closed'])
                            ->whereNotExists(static fn ($refund) => $refund->from('refunds')->whereColumn('refunds.return_id', 'returns.id'));
                    })),
                Filter::make('excess_pending')->label(__('admin_exchange.excess_pending_filter'))->toggle()
                    ->query(static fn (Builder $query): Builder => $query->tap(static fn (Builder $returns) => app(ReturnRefunds::class)->whereExcessPending($returns->getQuery()))),
            ])
            ->toolbarActions([BulkActionGroup::make([self::startReviewSelected()])])
            // One menu keeps every step within reach without a row of buttons side by side.
            ->recordActions([ViewAction::make(), ActionGroup::make(self::actions())->label(__('order_ops.return_groups.row'))->button()->color('gray')]);
    }

    private static function startReviewSelected(): BulkAction
    {
        return QueueBulkAction::make(
            'startReviewSelected',
            static fn (Model $record): bool => $record instanceof ReturnRequest && ReturnActionGuard::may($record, ReturnActionGuard::DECIDE) && $record->status === 'requested',
            static function (Model $record): void {
                assert($record instanceof ReturnRequest);
                app(ReturnReview::class)->move($record->public_id, 'under_review', ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE)->id);
            },
            static fn (): bool => Auth::user()?->can('Update:ReturnRequest') === true && Auth::user()->can(ReturnActionGuard::DECIDE),
            ReturnRequestException::class,
        )->label(__('admin_queue_tables.start_review_selected'));
    }

    /**
     * The credit of an exchange that is still owed to the customer, formatted in the order currency; null when nothing is owed.
     */
    private static function pendingExcessLabel(ReturnRequest $record): ?string
    {
        if ((int) $record->exchange_excess_minor === 0) {
            return null;
        }

        $pending = app(ReturnRefunds::class)->pendingExchangeExcess($record->public_id);

        if ($pending === 0) {
            return null;
        }

        $order = DB::table('orders as o')->join('currencies as c', 'c.code', '=', 'o.currency_code')->where('o.id', $record->order_id)->first(['c.code', 'c.exponent']);

        return $order === null ? null : app(MoneyFormatter::class)->format(Money::ofMinor($pending, (string) $order->code, (int) $order->exponent), app()->getLocale());
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(self::waitingQuery());
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<ReturnRequest>
     */
    public static function waitingQuery(): Builder
    {
        return ReturnListViews::actionable();
    }

    public static function infolist(Schema $schema): Schema
    {
        return ReturnRequestInfolist::configure($schema);
    }

    /**
     * Every step of a return as table and header actions (docs/06-panels/blueprints/admin-return-request.md).
     *
     * @return list<Action>
     */
    public static function actions(): array
    {
        return [...ReturnReviewActions::all(), ...ReturnMoneyActions::all(), ...ReturnFileActions::all()];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReturnRequests::route('/'),
            'view' => ViewReturnRequest::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.return_request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.returns.title');
    }
}
