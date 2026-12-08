<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Enums\PromotionChannel;
use App\Services\Catalog\ProductTags;
use App\Services\Localization\Locales;
use App\Services\Pricing\PriceEntry;
use App\Services\Promotions\PromotionRowKeys;
use App\Services\Regions\BaseCurrency;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The conditions part of a campaign or coupon form: upper limits, the area requirement in m², the products it applies to and the
 * audience it is limited to. Shared by both screens (docs/06-panels/blueprints/admin-campaign.md section 7).
 */
final class PromotionTargetingFields
{
    private const int SEARCH_LIMIT = 50;

    /**
     * @return list<Component|Field>
     */
    public static function components(): array
    {
        return [
            TextInput::make('max_subtotal')->label(__('targeting.max_subtotal', ['currency' => app(BaseCurrency::class)->code()]))->helperText(static fn (): string => app(PriceEntry::class)->hint())->numeric()->minValue(0),
            TextInput::make('max_quantity')->label(__('targeting.max_quantity'))->integer()->minValue(1),
            TextInput::make('min_area_m2')->label(__('targeting.min_area_m2'))->numeric()->minValue(0),
            TextInput::make('max_area_m2')->label(__('targeting.max_area_m2'))->numeric()->minValue(0),
            self::targets(),
            self::eligibilities(),
        ];
    }

    private static function targets(): Repeater
    {
        $is = static fn (string $kind): \Closure => static fn (Get $get): bool => $get('target_kind') === $kind;

        return Repeater::make('targets')->label(__('targeting.targets'))->relationship()->defaultItems(0)->columnSpanFull()->columns(3)->addActionLabel(__('targeting.add_target'))
            ->mutateRelationshipDataBeforeCreateUsing(static fn (array $data): array => PromotionRowKeys::target($data))
            ->mutateRelationshipDataBeforeSaveUsing(static fn (array $data): array => PromotionRowKeys::target($data))
            ->schema([
                Select::make('target_kind')->label(__('targeting.target_kind'))->required()->live()->default('product')->options(self::translated('targeting.target_kinds', ['product', 'category', 'variant', 'brand', 'tag'])),
                Select::make('brand')->label(__('targeting.brand'))->searchable()->options(static fn (): array => self::brands())->distinct()->required($is('brand'))->visible($is('brand')),
                Select::make('tag')->label(__('targeting.tag'))->searchable()->options(static fn (): array => app(ProductTags::class)->all())->distinct()->required($is('tag'))->visible($is('tag')),
                Select::make('product_id')->label(__('targeting.product'))->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => self::searchNames('products', 'product_translations', 'product_id', $search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => self::nameOf('products', 'product_translations', 'product_id', $value))->distinct()->required($is('product'))->visible($is('product')),
                Select::make('category_id')->label(__('targeting.category'))->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => self::searchNames('categories', 'category_translations', 'category_id', $search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => self::nameOf('categories', 'category_translations', 'category_id', $value))->distinct()->required($is('category'))->visible($is('category')),
                Select::make('variant_id')->label(__('targeting.variant'))->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => DB::table('product_variants')->where('sku_key', 'like', '%'.addcslashes($search, '%_\\').'%')->orderBy('sku_key')->limit(self::SEARCH_LIMIT)->pluck('sku_key', 'id')->all())
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => DB::table('product_variants')->where('id', $value)->value('sku_key'))->distinct()->required($is('variant'))->visible($is('variant')),
                Toggle::make('is_excluded')->label(__('targeting.excluded'))->default(false),
            ]);
    }

    private static function eligibilities(): Repeater
    {
        $is = static fn (string $kind): \Closure => static fn (Get $get): bool => $get('eligibility_kind') === $kind;

        return Repeater::make('eligibilities')->label(__('targeting.eligibilities'))->relationship()->defaultItems(0)->columnSpanFull()->columns(2)->addActionLabel(__('targeting.add_eligibility'))
            ->mutateRelationshipDataBeforeCreateUsing(static fn (array $data): array => PromotionRowKeys::eligibility($data))
            ->mutateRelationshipDataBeforeSaveUsing(static fn (array $data): array => PromotionRowKeys::eligibility($data))
            ->schema([
                Select::make('eligibility_kind')->label(__('targeting.eligibility_kind'))->required()->live()->default('customer_group')->options(self::translated('targeting.eligibility_kinds', ['zone', 'customer_group', 'segment', 'user', 'channel'])),
                // KMP-20: a zone that is switched off cannot be chosen.
                Select::make('zone_id')->label(__('targeting.zone'))->options(static fn (): array => self::activeZones())->distinct()->required($is('zone'))->visible($is('zone')),
                Select::make('customer_group_id')->label(__('targeting.customer_group'))->options(static fn (): array => DB::table('customer_groups')->orderBy('name')->pluck('name', 'id')->all())->distinct()->required($is('customer_group'))->visible($is('customer_group')),
                Select::make('segment_id')->label(__('targeting.segment'))->options(static fn (): array => DB::table('segments')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())->distinct()->required($is('segment'))->visible($is('segment')),
                Select::make('user_id')->label(__('targeting.user'))->searchable()->getSearchResultsUsing(static fn (string $search): array => self::customers($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => DB::table('users')->where('id', $value)->value('email'))->distinct()->required($is('user'))->visible($is('user')),
                Select::make('channel_key')->label(__('targeting.channel'))->options(self::translated('targeting.channels', array_map(static fn (PromotionChannel $channel): string => $channel->value, PromotionChannel::cases())))->distinct()->required($is('channel'))->visible($is('channel')),
            ]);
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private static function translated(string $prefix, array $keys): array
    {
        return collect($keys)->mapWithKeys(static fn (string $key): array => [$key => (string) __($prefix.'.'.$key)])->all();
    }

    /**
     * The names of one kind in the shop's default language, the first matches of a search (never the whole table).
     *
     * @return array<int, string>
     */
    private static function searchNames(string $table, string $translations, string $foreignKey, string $search): array
    {
        return self::namesQuery($table, $translations, $foreignKey)
            ->where($translations.'.name', 'like', '%'.addcslashes($search, '%_\\').'%')
            ->orderBy($translations.'.name')->limit(self::SEARCH_LIMIT)->pluck($translations.'.name', $table.'.id')->all();
    }

    /**
     * @return array<int, string>
     */
    private static function activeZones(): array
    {
        return self::namesQuery('zones', 'zone_translations', 'zone_id')->where('zones.is_active', true)->orderBy('zone_translations.name')->pluck('zone_translations.name', 'zones.id')->all();
    }

    /**
     * @return array<string, string>
     */
    private static function brands(): array
    {
        $brands = DB::table('products')->whereNotNull('brand')->where('brand', '<>', '')->distinct()->orderBy('brand')->pluck('brand')->map(static fn (mixed $brand): string => (string) $brand)->all();

        return array_combine($brands, $brands);
    }

    private static function nameOf(string $table, string $translations, string $foreignKey, mixed $id): ?string
    {
        $name = self::namesQuery($table, $translations, $foreignKey)->where($table.'.id', $id)->value($translations.'.name');

        return is_string($name) ? $name : null;
    }

    private static function namesQuery(string $table, string $translations, string $foreignKey): Builder
    {
        return DB::table($table)->join($translations, $translations.'.'.$foreignKey, '=', $table.'.id')
            ->where($translations.'.locale', app(Locales::class)->default()->code);
    }

    /**
     * @return array<int, string>
     */
    private static function customers(string $search): array
    {
        return DB::table('users')->where('email', 'like', '%'.addcslashes($search, '%_\\').'%')->orderBy('email')->limit(50)->pluck('email', 'id')->all();
    }
}
