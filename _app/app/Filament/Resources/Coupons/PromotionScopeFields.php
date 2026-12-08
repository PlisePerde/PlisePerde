<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Enums\PromotionPriceBasis;
use App\Filament\Schemas\EnumOptions;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Which lines and buyers take part (KMP-09, KMP-10, spec 036): already discounted lines and what they are measured on, service
 * lines (left out unless chosen) and a members-only audience.
 */
final class PromotionScopeFields
{
    /**
     * @return list<Field>
     */
    public static function components(): array
    {
        $included = static fn (Get $get): bool => (bool) $get('includes_discounted_products');

        return [
            Toggle::make('includes_discounted_products')->label(__('campaigns.includes_discounted'))->helperText(__('campaigns.includes_discounted_help'))->default(true)->live(),
            Select::make('price_basis')->label(__('campaigns.price_basis'))->options(EnumOptions::for(PromotionPriceBasis::class))->default(PromotionPriceBasis::ListPrice->value)->required($included)->visible($included),
            Toggle::make('includes_services')->label(__('campaigns.includes_services'))->helperText(__('campaigns.includes_services_help'))->default(false),
            Toggle::make('members_only')->label(__('campaigns.members_only'))->default(false),
            Toggle::make('is_combinable_with_group_discount')->label(__('promotions.combinable_with_dealer')),
        ];
    }
}
