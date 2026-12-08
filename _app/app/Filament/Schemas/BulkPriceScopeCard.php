<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Filament\Support\BulkPriceTargetOptions;
use App\Services\Catalog\ProductTags;
use App\Services\Pricing\BulkPriceScope;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

/**
 * The selection card of the bulk price page: category, brand, supplier, tag, hand-picked products, option groups and the count they reach.
 */
final class BulkPriceScopeCard
{
    public static function make(): Section
    {
        return
        FormLayout::card(__('form_layout.cards.bulk_scope'), [
            Select::make('category_id')->live()->label(__('admin.bulk_price.category'))->searchable()
                ->getSearchResultsUsing(static fn (string $search): array => app(BulkPriceTargetOptions::class)->categories($search))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => app(BulkPriceTargetOptions::class)->categories(null, [(int) $value])[(int) $value] ?? null),
            Select::make('brand')->live()->label(__('admin.bulk_price.brand'))->searchable()->options(static fn (): array => app(BulkPriceTargetOptions::class)->brands()),
            Select::make('supplier_id')->live()->label(__('admin.bulk_price.supplier'))->searchable()->options(static fn (): array => DB::table('suppliers')->orderBy('name')->pluck('name', 'id')->all()),
            Select::make('tag')->live()->label(__('admin.bulk_price.tag'))->searchable()->options(static fn (): array => app(ProductTags::class)->all()),
            Select::make('product_ids')->live()->label(__('admin.bulk_price.products'))->multiple()->searchable()
                ->getSearchResultsUsing(static fn (string $search): array => app(BulkPriceTargetOptions::class)->products($search))
                ->getOptionLabelsUsing(static fn (array $values): array => app(BulkPriceTargetOptions::class)->products(null, array_map(intval(...), $values)))->columnSpanFull(),
            Select::make('option_group_ids')->label(__('admin.bulk_price.option_groups'))->helperText(__('admin.bulk_price.option_groups_help'))->multiple()->searchable()->options(static fn (): array => app(BulkPriceTargetOptions::class)->optionGroups())->columnSpanFull(),
            TextEntry::make('affected')->label(__('order_ops.bulk_price.affected'))->helperText(__('order_ops.bulk_price.union_help'))->columnSpanFull()
                ->state(static fn (Get $get): string => (string) __('order_ops.bulk_price.affected_count', ['count' => count(app(BulkPriceScope::class)->productIds(
                    filled($get('category_id')) ? (int) $get('category_id') : null,
                    filled($get('brand')) ? (string) $get('brand') : null,
                    filled($get('tag')) ? (string) $get('tag') : null,
                    filled($get('supplier_id')) ? (int) $get('supplier_id') : null,
                    array_values(array_map(intval(...), (array) $get('product_ids'))),
                ))]))->columnSpanFull(),
        ]);
    }
}
