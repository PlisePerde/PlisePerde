<?php

declare(strict_types=1);

namespace App\Filament\Resources\BackInStockSubscriptions\Pages;

use App\Filament\Pages\PurchaseSuggestionsPage;
use App\Filament\Resources\BackInStockSubscriptions\BackInStockSubscriptionResource;
use App\Models\BackInStockSubscription;
use App\Services\Automations\StockDemand;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * How many people wait for each product and variant, and since when (docs/06-panels/blueprints/admin-subscribers.md, T-01).
 * Read only; no address is on this page.
 */
final class ListStockDemand extends Page implements HasTable
{
    use InteractsWithTable;

    #[\Override]
    protected static string $resource = BackInStockSubscriptionResource::class;

    public function mount(): void
    {
        abort_unless(BackInStockSubscriptionResource::canViewAny(), 403);
    }

    public function getTitle(): string
    {
        return __('order_ops.stock_alert.demand');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(static fn () => app(StockDemand::class)->query())
            ->columns([
                TextColumn::make('product_name')->label(__('admin_lists.product'))->placeholder('—')
                    ->description(static fn (BackInStockSubscription $record): ?string => is_string($record->getAttribute('sku_key')) ? $record->getAttribute('sku_key') : null),
                TextColumn::make('waiting')->label(__('order_ops.stock_alert.waiting'))->numeric()->sortable(),
                TextColumn::make('oldest')->label(__('order_ops.stock_alert.oldest'))->dateTime()->sortable(),
            ])
            ->defaultSort('waiting', 'desc')
            ->emptyStateHeading(__('order_ops.stock_alert.nobody'));
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('suggestions')->label(__('order_ops.shortage.suggestions'))->color('gray')
                ->visible(static fn (): bool => PurchaseSuggestionsPage::canAccess())
                ->url(static fn (): string => PurchaseSuggestionsPage::getUrl()),
        ];
    }
}
