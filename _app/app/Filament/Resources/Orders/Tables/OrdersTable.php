<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\ShopDayRange;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Orders\PendingCancellations;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static function (Builder $query): Builder {
                $query->addSelect([
                    'contact_first_name' => self::contactColumn('first_name'),
                    'contact_last_name' => self::contactColumn('last_name'),
                ]);
                OrderListColumns::select($query);

                return $query;
            })
            ->columns([
                TextColumn::make('order_number')->label(__('admin.orders.number'))->searchable(query: static fn (Builder $query, string $search): Builder => self::whereAnyNumber($query, $search)),
                TextColumn::make('status')->label(__('admin.orders.status'))->badge(),
                TextColumn::make('customer')->label(__('admin.orders.customer'))
                    ->state(static fn (Order $record): string => self::customerName($record))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereIn('id', DB::table('order_contacts')->select('order_id')->where(static fn (QueryBuilder $contact): QueryBuilder => $contact
                        ->whereLike('first_name', '%'.$search.'%')->orWhereLike('last_name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%')->orWhereLike('phone', '%'.$search.'%'))))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('total_minor')->label(__('admin.orders.total'))->sortable()
                    ->state(static fn (Order $record): string => app(MoneyFormatter::class)->formatMinor($record->total_minor, $record->currency_code, app()->getLocale()))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextColumn::make('created_at')->label(__('admin.orders.created'))->dateTime()->sortable(),
                ...OrderListColumns::columns(),
            ])
            ->stackedOnMobile()
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin.orders.status'))->multiple()->options(EnumOptions::for(OrderStatus::class)),
                ...OrderListViews::filters(),
                Filter::make('pending_cancellation')->label(__('queue_hints.pending_cancellation'))->toggle()
                    ->query(static fn (Builder $query): Builder => $query->whereIn('id', PendingCancellations::orderIds())),
                Filter::make('created')->label(__('admin_queue_tables.period'))
                    ->schema([DatePicker::make('from')->label(__('admin_queue_tables.from')), DatePicker::make('until')->label(__('admin_queue_tables.until'))])
                    ->query(static fn (Builder $query, array $data): Builder => ShopDayRange::apply($query, 'orders.created_at', $data['from'] ?? null, $data['until'] ?? null))
                    ->indicateUsing(static fn (array $data): array => array_values(array_filter([
                        filled($data['from'] ?? null) ? __('admin_queue_tables.from').': '.$data['from'] : null,
                        filled($data['until'] ?? null) ? __('admin_queue_tables.until').': '.$data['until'] : null,
                    ]))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    /**
     * The order number, a parcel's tracking number or the number printed on an invoice (M-10).
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private static function whereAnyNumber(Builder $query, string $search): Builder
    {
        $term = '%'.addcslashes($search, '%_\\').'%';

        return $query->where(static fn (Builder $any) => $any->whereLike('order_number', '%'.app(OrderNumberFormat::class)->searchTerm($search).'%')
            ->orWhereIn('orders.id', DB::table('shipments')->select('order_id')->whereLike('tracking_number', $term))
            ->orWhereIn('orders.id', DB::table('invoices')->select('order_id')->whereLike('document_number', $term)));
    }

    /**
     * The first contact row of the order as a subselect column, so a page of orders needs no query per row.
     */
    private static function contactColumn(string $column): QueryBuilder
    {
        return DB::table('order_contacts')->select($column)->whereColumn('order_contacts.order_id', 'orders.id')->orderBy('order_contacts.id')->limit(1);
    }

    private static function customerName(Order $order): string
    {
        $name = trim($order->getAttributeValue('contact_first_name').' '.$order->getAttributeValue('contact_last_name'));

        return $name === '' ? '—' : $name;
    }
}
