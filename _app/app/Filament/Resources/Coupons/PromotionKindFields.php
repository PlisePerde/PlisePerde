<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Filament\Schemas\MinorUnitInput;
use App\Services\Pricing\PriceEntry;
use App\Services\Regions\BaseCurrency;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The discount-kind part of a campaign or coupon form: type, percent (flat or tiered by quantity), fixed amount, buy X get Y
 * and the minimum quantity. Shared so both screens stay identical (docs/06-panels/blueprints/admin-campaign.md).
 */
final class PromotionKindFields
{
    /**
     * @return list<Component|Field>
     */
    public static function components(): array
    {
        $is = static fn (string $type): \Closure => static fn (Get $get): bool => $get('discount_type') === $type;
        $tiered = static fn (Get $get): bool => $get('discount_type') === 'percent' && (bool) $get('is_tiered');
        $flatPercent = static fn (Get $get): bool => $get('discount_type') === 'percent' && ! (bool) $get('is_tiered');

        return [
            Select::make('discount_type')->label(__('admin.coupons.type'))->required()->live()->options([
                'percent' => __('admin.coupons.percent'),
                'fixed_amount' => __('admin.coupons.fixed'),
                'free_shipping' => __('promotions.free_shipping'),
                'buy_x_get_y' => __('promotions.buy_x_get_y'),
            ]),
            Toggle::make('is_tiered')->label(__('promotions.tiered'))->live()->visible($is('percent')),
            Select::make('tier_basis')->label(__('targeting.tier_basis'))->default('quantity')->live()->visible($tiered)->required($tiered)
                ->options(['quantity' => __('targeting.tier_bases.quantity'), 'amount' => __('targeting.tier_bases.amount')]),
            TextInput::make('discount_percent')->label(__('admin.coupons.percent_value'))->numeric()->minValue(1)->maxValue(100)->required($flatPercent)->visible($flatPercent),
            Repeater::make('tiers')->label(__('promotions.tiers'))->relationship()->columnSpanFull()->minItems(1)
                ->visible($tiered)
                ->required($tiered)
                ->schema([
                    TextInput::make('threshold_value')->label(static fn (Get $get): string => (string) __($get('../../tier_basis') === 'amount' ? 'targeting.tier_amount' : 'promotions.tier_quantity', ['currency' => app(BaseCurrency::class)->code()]))->numeric()->integer(static fn (Get $get): bool => $get('../../tier_basis') !== 'amount')->minValue(0.01)->required()->distinct()
                        ->formatStateUsing(static fn (mixed $state, Get $get): mixed => $state !== null && $get('../../tier_basis') === 'amount' ? MinorUnitInput::format((int) $state) : $state)
                        ->dehydrateStateUsing(static fn (mixed $state, Get $get): int => $get('../../tier_basis') === 'amount' ? MinorUnitInput::parse((string) $state) : (int) $state),
                    TextInput::make('discount_bp')->label(__('admin.coupons.percent_value'))->numeric()->minValue(0.01)->maxValue(100)->required()
                        ->formatStateUsing(static fn (mixed $state): mixed => $state === null ? null : MinorUnitInput::format((int) $state))
                        ->dehydrateStateUsing(static fn (mixed $state): int => MinorUnitInput::parse((string) $state)),
                ])->columns(2),
            TextInput::make('fixed_amount')->label(__('admin.coupons.fixed_value', ['currency' => app(BaseCurrency::class)->code()]))->helperText(static fn (): string => app(PriceEntry::class)->hint())->numeric()->minValue(0.01)->required($is('fixed_amount'))->visible($is('fixed_amount')),
            TextInput::make('buy_quantity')->label(__('promotions.buy_quantity'))->integer()->minValue(1)->required($is('buy_x_get_y'))->visible($is('buy_x_get_y')),
            TextInput::make('get_quantity')->label(__('promotions.get_quantity'))->integer()->minValue(1)->required($is('buy_x_get_y'))->visible($is('buy_x_get_y')),
            TextInput::make('get_discount_percent')->label(__('promotions.get_discount_percent'))->numeric()->minValue(1)->maxValue(100)->default(100)->visible($is('buy_x_get_y')),
            TextInput::make('min_quantity')->label(__('promotions.min_quantity'))->integer()->minValue(1),
        ];
    }
}
