<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials\Actions;

use App\Filament\Resources\Recipes\RecipeResource;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Filament\Support\CatalogOptions;
use App\Filament\Support\PanelMoney;
use App\Models\BillOfMaterial;
use App\Models\Material;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\MaterialUsage;
use App\Services\Localization\ShopClock;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use stdClass;

/**
 * The read-only side of a material card: stock, open lots, latest movements, recipes and supplier prices
 * (docs/06-panels/blueprints/admin-material.md, AQ-02). Prices are for those who may see costs.
 */
final class MaterialUsageAction
{
    public static function make(): Action
    {
        return Action::make('usage')
            ->label(__('order_ops.material.usage'))
            ->color('gray')
            ->visible(static fn (Material $record): bool => (bool) Auth::user()?->can('view', $record))
            ->slideOver()
            ->modalSubmitAction(false)
            ->schema(static fn (Material $record): array => self::sections($record));
    }

    /**
     * @return list<Section>
     */
    private static function sections(Material $material): array
    {
        $usage = app(MaterialUsage::class);
        $quantity = static fn (int $value): string => MaterialQuantity::format($value, $material->unit);
        $stock = $usage->stock($material->id);

        $sections = [
            Section::make(__('order_ops.material.stock'))->columns(['default' => 1, 'md' => 2])->schema(array_map(
                static fn (string $key, int $value): TextEntry => TextEntry::make($key)->label(__('order_ops.material.'.$key))->state($quantity($value)),
                array_keys($stock),
                $stock,
            )),
            self::table('lots', ['lot', 'quantity', 'received'], array_map(static fn (stdClass $lot): array => [
                'lot' => (string) $lot->lot_code, 'quantity' => $quantity((int) $lot->on_hand_qty), 'received' => app(ShopClock::class)->panelDateTime((string) $lot->received_at),
            ], $usage->openLots($material->id))),
            self::table('movements', ['when', 'reason', 'quantity'], array_map(static fn (stdClass $movement): array => [
                'when' => app(ShopClock::class)->panelDateTime((string) $movement->occurred_at), 'reason' => (string) __('admin.stock.reasons.'.$movement->reason),
                'quantity' => $quantity((int) $movement->delta_on_hand !== 0 ? (int) $movement->delta_on_hand : (int) $movement->delta_reserved),
            ], $usage->latestMovements($material->id)))
                ->headerActions([Action::make('allMovements')->label(__('order_ops.material.all_movements'))->link()
                    ->visible(static fn (): bool => StockMovementResource::canViewAny())
                    ->url(StockMovementResource::getUrl('index', ['search' => $material->code_key]))]),
            self::table('recipes', ['product', 'version'], array_map(static function (stdClass $recipe): array {
                $record = RecipeResource::canViewAny() ? BillOfMaterial::query()->where('public_id', $recipe->public_id)->first() : null;

                return [
                    'product' => (string) CatalogOptions::productLabel((int) $recipe->product_id),
                    'version' => $recipe->version.' · '.__('admin.recipes.statuses.'.$recipe->status),
                    'url' => $record === null ? null : RecipeResource::getUrl('view', ['record' => $record]),
                ];
            }, $usage->recipes($material->id))),
        ];

        if ((bool) Auth::user()?->can('view_costs')) {
            $sections[] = self::table('offers', ['supplier', 'price'], array_map(static fn (stdClass $offer): array => [
                'supplier' => $offer->name.($offer->is_preferred ? ' · '.__('order_ops.material.preferred') : ''),
                'price' => PanelMoney::format((int) $offer->unit_price_minor, (string) $offer->currency_code).' / '.$quantity((int) $offer->price_unit_qty),
            ], $usage->offers($material->id)));
        }

        return $sections;
    }

    /**
     * @param  list<string>  $columns
     * @param  list<array<string, string|null>>  $rows
     */
    private static function table(string $key, array $columns, array $rows): Section
    {
        return Section::make(__('order_ops.material.'.$key))->schema([
            $rows === []
                ? TextEntry::make($key.'_empty')->hiddenLabel()->state(__('order_ops.material.none'))
                : RepeatableEntry::make($key)->hiddenLabel()->state($rows)
                    ->table(array_map(static fn (string $column): TableColumn => TableColumn::make(__('order_ops.material.columns.'.$column)), $columns))
                    ->schema(array_map(static fn (string $column): TextEntry => $column === 'product'
                        ? TextEntry::make($column)->url(static fn (TextEntry $component): ?string => data_get($component->getContainer()->getConstantState(), 'url'))
                        : TextEntry::make($column), $columns)),
        ]);
    }
}
