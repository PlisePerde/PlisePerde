<?php

declare(strict_types=1);

namespace App\Filament\Resources\QualityChecklistItems;

use App\Filament\Support\CatalogOptions;
use App\Services\Production\QualityChecklist;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The list the workshop will see for one product, from the same query production uses (AU-02).
 */
final class PreviewChecklistAction
{
    public static function make(): Action
    {
        return Action::make('previewList')
            ->label(__('order_ops.quality.preview'))
            ->color('gray')
            ->visible(static fn (): bool => QualityChecklistItemResource::canViewAny())
            ->modalSubmitAction(false)
            ->schema([
                Select::make('product_id')->label(__('admin.recipes.product'))->searchable()->live()
                    ->options(static fn (): array => CatalogOptions::products(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value)),
                TextEntry::make('list')->label(__('order_ops.quality.list'))->listWithLineBreaks()->placeholder(__('order_ops.quality.empty'))
                    ->state(static fn (Get $get): array => is_numeric($get('product_id')) ? array_values(app(QualityChecklist::class)->itemsForProduct((int) $get('product_id'))) : []),
            ]);
    }
}
