<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Enums\OrderStatus;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Schemas\FormLayout;
use App\Filament\Support\MaskedName;
use App\Filament\Support\PanelMoney;
use App\Filament\Support\PhoneSearch;
use App\Filament\Support\ShopDayRange;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\ServiceRequest;
use App\Services\Customers\CustomerConsents;
use App\Services\Customers\CustomerNotes;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Customers for staff, with the 360 view (docs/06-panels/blueprints/admin-customer.md): identity, spend, orders, returns
 * and service requests. Personal data needs `view_personal_data`; opening a customer is audited (KVG-26).
 */
final class CustomerResource extends Resource
{
    #[\Override]
    protected static ?string $model = Customer::class;

    #[\Override]
    protected static ?string $slug = 'customer';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'name';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    /**
     * Customer results carry personal data, so only a role with `view_personal_data` searches them (admin-map.md §1).
     */
    #[\Override]
    public static function canGloballySearch(): bool
    {
        return parent::canGloballySearch() && (bool) Auth::user()?->can('view_personal_data');
    }

    /**
     * The page title and breadcrumb carry the name too, so they follow the same masking as the list.
     */
    #[\Override]
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Customer ? MaskedName::of($record->name) : parent::getRecordTitle($record);
    }

    /**
     * @return list<string>
     */
    #[\Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'phone'];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return $record instanceof Customer ? [(string) __('admin.customers.email') => $record->email] : [];
    }

    /**
     * Sold orders only (cancelled and unpaid ones are not counted); the spend adds the base currency alone (V-05).
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private static function withValue(Builder $query): Builder
    {
        $sold = static fn (Builder $orders) => $orders->getQuery()->whereIn('status', OrderStatus::soldValues());

        return $query->withCount(['orders as sold_orders_count' => $sold])
            ->withMax(['orders as sold_orders_max_placed_at' => $sold], 'placed_at')
            ->withSum(['orders as sold_orders_sum_total_minor' => static function (Builder $orders): void {
                $orders->getQuery()->whereIn('status', OrderStatus::soldValues())->where('currency_code', app(BaseCurrency::class)->code());
            }], 'total_minor');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.customers.name'))->formatStateUsing(static fn (?string $state): ?string => MaskedName::of($state))
                    ->searchable(condition: static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('email')->label(__('admin.customers.email'))->searchable()->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('phone')->label(__('admin.customers.phone'))->placeholder('—')->toggleable()
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))
                    ->searchable(condition: static fn (): bool => (bool) Auth::user()?->can('view_personal_data'), query: static fn (Builder $query, string $search): Builder => PhoneSearch::apply($query, $search)),
                TextColumn::make('group.name')->label(__('admin_list_filters.customer_group'))->placeholder('—')->sortable(),
                TextColumn::make('orders_count')->label(__('admin.customers.orders'))->numeric()->sortable(),
                TextColumn::make('sold_orders_count')->label(__('order_ops.customer_value.sold'))->numeric()->sortable(),
                TextColumn::make('sold_orders_max_placed_at')->label(__('order_ops.customer_value.last'))->date()->placeholder('—')->sortable(),
                TextColumn::make('sold_orders_sum_total_minor')->label(static fn (): string => (string) __('order_ops.customer_value.spend', ['currency' => app(BaseCurrency::class)->code()]))->sortable()->placeholder('—')
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
                    ->formatStateUsing(static fn (mixed $state): string => PanelMoney::format((int) $state, app(BaseCurrency::class)->code())),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => trans()->has('admin.customers.statuses.'.$state) ? (string) __('admin.customers.statuses.'.$state) : $state)->color(static fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('created_at')->label(__('admin.customers.registered'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => self::withValue($query->with('group')->withCount('orders')))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(static fn (): array => array_filter((array) __('admin.customers.statuses'), is_string(...))),
                SelectFilter::make('customer_group_id')->label(__('admin_list_filters.customer_group'))->options(static fn (): array => CustomerGroup::query()->orderBy('name')->pluck('name', 'id')->all()),
                Filter::make('registered')->label(__('admin_list_filters.created_range'))
                    ->schema([
                        DatePicker::make('from')->label(__('admin_list_filters.from'))->native(false),
                        DatePicker::make('until')->label(__('admin_list_filters.until'))->native(false),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => ShopDayRange::apply($query, 'users.created_at', $data['from'] ?? null, $data['until'] ?? null)),
            ])
            ->recordActions([ViewAction::make()]);
    }

    /**
     * The address carried by the row of a repeatable entry; its items hold their state as constants, not as form state.
     */
    private static function rowUrl(TextEntry $entry): ?string
    {
        $row = $entry->getContainer()->getConstantState();
        $url = is_array($row) ? ($row['url'] ?? null) : null;

        return is_string($url) ? $url : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            Section::make(__('admin.customers.orders'))->visible(static fn (): bool => self::mayList(Order::class))->schema([
                RepeatableEntry::make('order_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(100)->placeholder('—')
                    ->state(static fn (Customer $record): array => CustomerRecordRows::orders($record))
                    ->schema([
                        TextEntry::make('number')->label(__('admin.orders.number'))->url(static fn (TextEntry $component): ?string => self::rowUrl($component)),
                        TextEntry::make('date')->label(__('customer_rows.date')),
                        TextEntry::make('status')->label(__('admin_common.status')),
                        TextEntry::make('total')->label(__('admin.orders.total')),
                    ]),
            ]),
            Section::make(__('admin.returns.title'))->visible(static fn (): bool => self::mayList(ReturnRequest::class))->schema([
                RepeatableEntry::make('return_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(100)->placeholder('—')
                    ->state(static fn (Customer $record): array => CustomerRecordRows::returns($record))
                    ->schema([
                        TextEntry::make('number')->label(__('admin.orders.number'))->url(static fn (TextEntry $component): ?string => self::rowUrl($component)),
                        TextEntry::make('date')->label(__('customer_rows.date')),
                        TextEntry::make('status')->label(__('admin_common.status')),
                        TextEntry::make('reason')->label(__('admin.returns.reason')),
                    ]),
            ]),
            Section::make(__('admin.service.title'))->visible(static fn (): bool => self::mayList(ServiceRequest::class))->schema([
                RepeatableEntry::make('service_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(100)->placeholder('—')
                    ->state(static fn (Customer $record): array => CustomerRecordRows::serviceRequests($record))
                    ->schema([
                        TextEntry::make('number')->label(__('admin.orders.number'))->url(static fn (TextEntry $component): ?string => self::rowUrl($component)),
                        TextEntry::make('date')->label(__('customer_rows.date')),
                        TextEntry::make('status')->label(__('admin_common.status')),
                        TextEntry::make('fault')->label(__('admin.service.fault')),
                    ]),
            ]),
            ...CustomerProfileSections::make(),
            Section::make(__('admin_customer.consents'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->schema([
                RepeatableEntry::make('consent_rows')->hiddenLabel()->contained(false)->columns(4)
                    ->state(static fn (Customer $record): array => array_map(
                        static fn (array $row): array => ['channel' => (string) __('admin_customer.channels.'.$row['channel']), 'permission' => (string) __('admin_customer.actions.'.$row['action']), 'source' => $row['source'], 'at' => $row['at']],
                        app(CustomerConsents::class)->current($record),
                    ))->placeholder(__('admin_customer.no_consent'))
                    ->schema([TextEntry::make('channel')->label(__('admin_customer.channel')), TextEntry::make('permission')->label(__('admin_customer.permission')), TextEntry::make('source')->label(__('admin_customer.source')), TextEntry::make('at')->label(__('admin_customer.decided_at'))]),
            ]),
            Section::make(__('admin_customer.notes'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->schema([
                RepeatableEntry::make('note_rows')->hiddenLabel()->contained(false)->columns(3)->maxItemsForProcessing(50)->placeholder('—')
                    ->state(static fn (Customer $record): array => app(CustomerNotes::class)->recent($record))
                    ->schema([TextEntry::make('author')->label(__('admin_customer.note_author')), TextEntry::make('at')->label(__('admin_customer.decided_at')), TextEntry::make('body')->label(__('admin_customer.note_body'))->columnSpanFull()]),
            ]),
        ], [
            Section::make(__('form_layout.cards.account'))->columns(1)->schema([
                TextEntry::make('name')->label(__('admin.customers.name'))->formatStateUsing(static fn (?string $state): ?string => MaskedName::of($state)),
                TextEntry::make('email')->label(__('admin.customers.email'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextEntry::make('phone')->label(__('admin.customers.phone'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->placeholder('—'),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => trans()->has('admin.customers.statuses.'.$state) ? (string) __('admin.customers.statuses.'.$state) : $state)->color(static fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
                TextEntry::make('group.name')->label(__('admin_list_filters.customer_group'))->placeholder('—'),
                TextEntry::make('spend')->label(__('admin.customers.spend'))->state(static fn (Customer $record): string => self::spend($record))->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
            ]),
            CustomerTimelineSection::make(),
        ]);
    }

    /**
     * The 360 lists follow the module permissions of the listed records (ADR 0028), so a role without `ViewAny:Order` never reads orders here.
     *
     * @param  class-string  $model
     */
    private static function mayList(string $model): bool
    {
        return (bool) Auth::user()?->can('viewAny', $model);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.customer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.customers.title');
    }

    /**
     * Gross spend of sold orders per currency; currencies are never added together (ADR-0009).
     */
    private static function spend(Customer $record): string
    {
        $parts = [];

        foreach (DB::table('orders')->where('user_id', $record->id)->whereIn('status', OrderStatus::soldValues())->selectRaw('currency_code, SUM(total_minor) as total')->groupBy('currency_code')->orderBy('currency_code')->get() as $row) {
            $parts[] = app(MoneyFormatter::class)->formatMinor((int) $row->total, (string) $row->currency_code, app()->getLocale());
        }

        return $parts === [] ? '—' : implode(' · ', $parts);
    }
}
