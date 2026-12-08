<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Cache\RequestMemo;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The product lines staff type for the replacement order of an exchange (T-3.5.03) or a free warranty part.
 */
final class OrderLineFields
{
    private const int SEARCH_LIMIT = 50;

    public static function repeater(int $maxLines): Repeater
    {
        return Repeater::make('lines')->label(__('admin_exchange.lines'))->minItems(1)->maxItems($maxLines)->addActionLabel(__('admin_exchange.add_line'))->columns(2)->schema([
            Select::make('product_id')->label(__('admin.orders.product'))->required()->live()->searchable()
                ->getSearchResultsUsing(static fn (string $search): array => self::productOptions($search))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => self::productLabel((int) $value)),
            Select::make('variant_id')->label(__('admin_exchange.variant'))->required()->live()->options(static fn (Get $get): array => self::variantOptions((int) $get('product_id'))),
            TextInput::make('width_cm')->label(__('admin_exchange.width'))->numeric()->minValue(1)->step('0.1')->live(onBlur: true)->suffix('cm')
                ->helperText(static fn (Get $get): ?string => implode(' · ', array_filter([OrderSizeHint::range($get, 'width'), OrderSizeHint::echo($get)])) ?: null)
                ->hint(static fn (Get $get): ?string => OrderSizeHint::warning($get, 'width'))->hintColor('warning')->visible(static fn (Get $get): bool => self::isMeasured((int) $get('product_id')))->required(static fn (Get $get): bool => self::isMeasured((int) $get('product_id'))),
            TextInput::make('height_cm')->label(__('admin_exchange.height'))->numeric()->minValue(1)->step('0.1')->live(onBlur: true)->suffix('cm')
                ->helperText(static fn (Get $get): ?string => implode(' · ', array_filter([OrderSizeHint::range($get, 'height'), OrderSizeHint::echo($get)])) ?: null)
                ->hint(static fn (Get $get): ?string => OrderSizeHint::warning($get, 'height'))->hintColor('warning')->visible(static fn (Get $get): bool => self::isMeasured((int) $get('product_id')))->required(static fn (Get $get): bool => self::isMeasured((int) $get('product_id'))),
            TextInput::make('quantity')->label(__('admin.orders.quantity'))->required()->integer()->minValue(1)->maxValue(99)->live(onBlur: true),
            Section::make(__('admin_exchange.options'))->columnSpanFull()->columns(['default' => 1, 'md' => 2])
                ->visible(static fn (Get $get): bool => self::optionFields((int) $get('product_id')) !== [])->schema(static fn (Get $get): array => self::optionFields((int) $get('product_id'))),
        ]);
    }

    /**
     * @param  array<int|string, mixed>  $rows  the repeater state
     * @return list<array{product_id: int, variant_id: int, width_mm: ?int, height_mm: ?int, option_ids: list<int>, quantity: int}>
     */
    public static function linesFrom(array $rows): array
    {
        $lines = [];

        foreach ($rows as $line) {
            $lines[] = [
                'product_id' => (int) $line['product_id'], 'variant_id' => (int) $line['variant_id'],
                'width_mm' => self::millimetres($line['width_cm'] ?? null), 'height_mm' => self::millimetres($line['height_cm'] ?? null),
                'option_ids' => array_values(array_map(intval(...), array_filter((array) ($line['options'] ?? []), static fn (mixed $id): bool => $id !== null && $id !== ''))), 'quantity' => (int) $line['quantity'],
            ];
        }

        return $lines;
    }

    /**
     * Centimetres typed with up to one decimal (dot or comma) as whole millimetres, with decimal-string maths so no float rounding enters a size.
     */
    public static function millimetres(mixed $centimetres): ?int
    {
        $number = str_replace(',', '.', trim((string) $centimetres));

        if ($number === '' || preg_match('/^\d{1,6}(\.\d+)?$/', $number) !== 1 || ! is_numeric($number)) {
            return null;
        }

        return (int) bcadd(bcmul($number, '10', 4), '0.5', 0);
    }

    /**
     * Published products by name, at most SEARCH_LIMIT at a time: the select asks the server while the user types instead of loading the catalogue.
     *
     * @return array<int, string>
     */
    private static function productOptions(string $search = ''): array
    {
        $locale = app(Locales::class)->default()->code;
        $folded = app(TurkishText::class)->fold($search, $locale);

        return Product::query()->where('status', PublicationStatus::Published)->whereIn('type', [ProductType::MadeToMeasure, ProductType::Standard])
            ->when($folded !== '', static fn ($query) => $query->whereHas('translations', static fn ($translations) => $translations->where('locale', $locale)->whereLike('name_folded', '%'.$folded.'%')))
            ->orderBy('id')->limit(self::SEARCH_LIMIT)->with('translations')->get()
            ->mapWithKeys(static fn (Product $product): array => [$product->id => (string) ($product->translated('name', $locale) ?? '#'.$product->id)])->all();
    }

    /**
     * @return array<int, string>
     */
    private static function variantOptions(int $productId): array
    {
        $locale = app(Locales::class)->default()->code;

        // The fabric name is what staff recognise; the SKU only stands in when the variant has no named fabric (TD-044).
        return DB::table('product_variants as v')
            ->leftJoin('option_translations as t', static function ($join) use ($locale): void {
                $join->on('t.option_id', '=', 'v.fabric_option_id')->where('t.locale', $locale);
            })
            ->where('v.product_id', $productId)->where('v.status', 'active')->orderBy('v.sort_order')->orderBy('v.id')
            ->get(['v.id', 'v.sku_key', 't.name'])
            ->mapWithKeys(static fn (stdClass $variant): array => [(int) $variant->id => (string) ($variant->name ?? $variant->sku_key)])->all();
    }

    private static function productLabel(int $productId): ?string
    {
        $product = Product::query()->with('translations')->find($productId);

        return $product instanceof Product ? (string) ($product->translated('name', app(Locales::class)->default()->code) ?? '#'.$product->id) : null;
    }

    private static function isMeasured(int $productId): bool
    {
        // Every size field of a row asks this several times while the form is built; one read per product is enough.
        return app(RequestMemo::class)->remember('order-line:measured:'.$productId, static function () use ($productId): bool {
            $type = $productId > 0 ? Product::query()->whereKey($productId)->value('type') : null;

            return $type instanceof ProductType && $type->requiresDimensions();
        });
    }

    /**
     * One select per option group of the product, with the group's active values.
     *
     * @return list<Select>
     */
    private static function optionFields(int $productId): array
    {
        $locale = app(Locales::class)->default()->code;
        $groups = DB::table('product_option_groups as pg')->join('option_groups as g', 'g.id', '=', 'pg.option_group_id')->where('pg.product_id', $productId)->where('g.is_active', true)->where('g.is_feature_only', false)->orderBy('pg.sort_order')->get(['g.id', 'g.code_key', 'pg.is_required']);

        if ($groups->isEmpty()) {
            return [];
        }

        $groupIds = $groups->pluck('id')->all();
        $labels = DB::table('option_group_translations')->whereIn('option_group_id', $groupIds)->where('locale', $locale)->pluck('name', 'option_group_id');
        $optionsByGroup = DB::table('options as o')->leftJoin('option_translations as t', static function ($join) use ($locale): void {
            $join->on('t.option_id', '=', 'o.id')->where('t.locale', $locale);
        })
            // Only the values the product itself offers: the price check refuses every other one (TD-044).
            ->join('product_options as po', static function ($join) use ($productId): void {
                $join->on('po.option_id', '=', 'o.id')->where('po.product_id', $productId)->where('po.is_active', true);
            })
            ->whereIn('o.option_group_id', $groupIds)->where('o.is_active', true)->orderBy('po.sort_order')->orderBy('o.sort_order')->get(['o.id', 'o.option_group_id', 'o.value_key', 't.name'])->groupBy('option_group_id');

        return array_values($groups->map(static fn (stdClass $group): Select => Select::make('options.'.$group->id)
            ->label((string) ($labels[$group->id] ?? $group->code_key))
            ->options(($optionsByGroup[$group->id] ?? collect())->mapWithKeys(static fn (stdClass $option): array => [(int) $option->id => (string) ($option->name ?? $option->value_key)])->all())
            ->required((bool) $group->is_required)->live())->all());
    }
}
