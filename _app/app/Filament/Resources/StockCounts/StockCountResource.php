<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockCounts;

use App\Filament\Resources\StockCounts\Actions\StockCountActions;
use App\Filament\Resources\StockCounts\Pages\ListStockCounts;
use App\Filament\Resources\StockCounts\Pages\ViewStockCount;
use App\Models\StockCountSession;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\StockCountService;
use App\Services\Localization\ShopClock;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

/**
 * Stock count sessions (STK-35, docs/06-panels/blueprints/admin-inventory-production-shipping.md): enter counted
 * quantities, see the difference against the books and approve. No cost or customer data is shown.
 */
final class StockCountResource extends Resource
{
    #[\Override]
    protected static ?string $model = StockCountSession::class;

    #[\Override]
    protected static ?string $slug = 'stock-count';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('admin_operations.stock_count.started'))->dateTime()->sortable(),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => __('admin_operations.stock_count.statuses.'.$state)),
                TextColumn::make('summary')->label(__('order_ops.stock.summary'))->state(static function (StockCountSession $record): string {
                    $summary = app(StockCountService::class)->summary($record->id);

                    return self::seesBooks($record) ? (string) __('order_ops.stock.count_summary', $summary) : (string) __('stock_count_control.lines_only', $summary);
                }),
                TextColumn::make('note')->label(__('admin.orders.note'))->limit(60),
                TextColumn::make('closed_at')->label(__('admin_operations.stock_count.closed'))->dateTime()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin_operations.stock_count.title'))->columns(3)->schema([
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => __('admin_operations.stock_count.statuses.'.$state)),
                TextEntry::make('created_at')->label(__('admin_operations.stock_count.started'))->dateTime(),
                TextEntry::make('note')->label(__('admin.orders.note'))->placeholder('—'),
                TextEntry::make('started_by')->label(__('order_ops.stock.started_by'))->placeholder('—')->state(static fn (StockCountSession $record): ?string => self::staffName($record, 'started_by_user_id')),
                TextEntry::make('closed_by')->label(__('order_ops.stock.closed_by'))->placeholder('—')->state(static fn (StockCountSession $record): ?string => self::staffName($record, 'closed_by_user_id')),
                TextEntry::make('closed_at')->label(__('admin_operations.stock_count.closed'))->dateTime()->placeholder('—'),
            ]),
            Section::make(__('admin_operations.stock_count.preview'))
                ->description(static fn (StockCountSession $record): ?string => self::seesBooks($record) ? null : (string) __('stock_count_control.blind_hint'))
                ->schema([
                    RepeatableEntry::make('lines')->hiddenLabel()->contained(false)->columns(5)
                        ->state(static fn (StockCountSession $record): array => self::rows($record))
                        ->schema([
                            TextEntry::make('material')->label(__('admin.materials.code')),
                            TextEntry::make('expected')->label(__('admin_operations.stock_count.expected'))->visible(static fn (StockCountSession $record): bool => self::seesBooks($record)),
                            TextEntry::make('counted')->label(__('admin_operations.stock_count.counted')),
                            TextEntry::make('difference')->label(__('admin_operations.stock_count.difference'))->visible(static fn (StockCountSession $record): bool => self::seesBooks($record)),
                            TextEntry::make('warning')->label(__('admin_operations.stock_count.check'))->color('danger')->visible(static fn (StockCountSession $record): bool => self::seesBooks($record)),
                            TextEntry::make('counter')->label(__('stock_count_control.counted_by'))->placeholder('—'),
                        ]),
                ]),
        ]);
    }

    /**
     * While a count is open, the booked quantities and the differences are shown only to who may approve it: a counter who sees
     * them tends to write them down (blind count, ADR 0321).
     */
    private static function seesBooks(StockCountSession $session): bool
    {
        return StockCountSession::query()->whereKey($session->id)->value('status') !== 'open' || StockCountActions::mayApprove();
    }

    private static function staffName(StockCountSession $session, string $column): ?string
    {
        $name = DB::table('users')->where('id', DB::table('stock_count_sessions')->where('id', $session->id)->value($column))->value('name');

        return $name === null ? null : (string) $name;
    }

    /**
     * The figures a blind counter may not see are not even put into the rows, so nothing hidden can reach the browser.
     *
     * @return list<array{material: string, counted: string, counter: string|null, expected?: string, difference?: string, warning?: string}>
     */
    private static function rows(StockCountSession $session): array
    {
        $books = self::seesBooks($session);
        $clock = app(ShopClock::class);

        return array_map(static function (array $line) use ($session, $books, $clock): array {
            $row = [
                'material' => $line['code'].($line['lot_code'] === null ? '' : ' · '.$line['lot_code']),
                'counted' => MaterialQuantity::format($line['counted'], $line['unit']),
                'counter' => $line['counter'] === null ? null : $line['counter'].($line['counted_at'] === null ? '' : ' · '.$clock->panelDateTime($line['counted_at'].' UTC')),
            ];

            return $books ? $row + [
                'expected' => MaterialQuantity::format($line['expected'], $line['unit']),
                'difference' => ($line['difference'] > 0 ? '+' : '').MaterialQuantity::format($line['difference'], $line['unit']),
                'warning' => implode(', ', array_filter([
                    $line['below_reserved'] && $session->status === 'open' ? (string) __('admin_operations.stock_count.below_reserved') : null,
                    $line['large'] && $session->status === 'open' ? (string) __('stock_count_control.large') : null,
                ])) ?: '—',
            ] : $row;
        }, app(StockCountService::class)->preview($session->id));
    }

    public static function getPages(): array
    {
        return ['index' => ListStockCounts::route('/'), 'view' => ViewStockCount::route('/{record}')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('admin_operations.stock_count.session');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin_operations.stock_count.title');
    }
}
