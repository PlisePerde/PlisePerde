<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Services\Catalog\CatalogImpact;
use Filament\Forms\Components\Checkbox;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Taking a published category offline is said and confirmed before it is saved
 * (docs/06-panels/blueprints/admin-catalog.md, AF-03).
 */
final class CategoryUnpublishFields
{
    /**
     * @return array{Callout, Checkbox}
     */
    public static function make(): array
    {
        $shown = static fn (?Category $record, Get $get): bool => self::impact($record, $get) !== null;

        return [
            Callout::make(__('order_ops.catalog.unpublish_title'))->warning()->columnSpanFull()->visible($shown)
                ->description(static fn (?Category $record, Get $get): string => (string) __('order_ops.catalog.unpublish_impact', self::impact($record, $get) ?? ['products' => 0, 'children' => 0, 'menus' => 0])),
            Checkbox::make('unpublish_seen')->label(__('order_ops.catalog.unpublish_seen'))->accepted()->dehydrated(false)->columnSpanFull()->visible($shown),
        ];
    }

    /**
     * @return array{products: int, children: int, menus: int}|null null while nothing visitors see is taken away
     */
    private static function impact(?Category $record, Get $get): ?array
    {
        if (! $record instanceof Category || $record->status !== PublicationStatus::Published) {
            return null;
        }

        $chosen = $get('status');
        $chosen = $chosen instanceof PublicationStatus ? $chosen : PublicationStatus::tryFrom((string) $chosen);

        if ($chosen === null || $chosen === PublicationStatus::Published) {
            return null;
        }

        $impact = app(CatalogImpact::class)->category($record->id);

        return array_sum($impact) > 0 ? $impact : null;
    }
}
