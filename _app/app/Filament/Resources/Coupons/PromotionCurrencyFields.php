<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Enums\PromotionFxMode;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\MinorUnitInput;
use App\Services\Regions\BaseCurrency;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

/**
 * How a campaign reaches carts in other currencies (KMP-05, KMP-12, SMK-14) and the carriers a free shipping one covers (KMP-58).
 * An empty choice means: base currency carts only.
 */
final class PromotionCurrencyFields
{
    /**
     * @return list<Field>
     */
    public static function components(): array
    {
        $explicit = static fn (Get $get): bool => $get('fixed_amount_fx_mode') === PromotionFxMode::Explicit->value;
        $fixedExplicit = static fn (Get $get): bool => $get('../../discount_type') === 'fixed_amount';

        return [
            Select::make('fixed_amount_fx_mode')->label(__('campaigns.fx_mode'))->options(EnumOptions::for(PromotionFxMode::class))
                ->placeholder(__('campaigns.fx_mode_none', ['currency' => app(BaseCurrency::class)->code()]))->helperText(__('campaigns.fx_mode_help'))->live(),
            Repeater::make('amounts')->label(__('campaigns.amounts'))->helperText(__('price_entry.net_only'))->columnSpanFull()->columns(['default' => 1, 'md' => 2])->defaultItems(0)->addActionLabel(__('campaigns.add_amount'))
                ->visible($explicit)->required($explicit)->minItems(static fn (Get $get): int => $get('fixed_amount_fx_mode') === PromotionFxMode::Explicit->value ? 1 : 0)
                ->schema([
                    Select::make('currency_code')->label(__('campaigns.currency'))->required()->distinct()->options(static fn (): array => self::foreignCurrencies()),
                    TextInput::make('amount')->label(__('campaigns.amount'))->inputMode('decimal')->regex(MinorUnitInput::PATTERN)->required($fixedExplicit)->visible($fixedExplicit),
                    TextInput::make('min_subtotal')->label(__('campaigns.min_subtotal'))->inputMode('decimal')->regex(MinorUnitInput::PATTERN),
                    TextInput::make('max_subtotal')->label(__('campaigns.max_subtotal'))->inputMode('decimal')->regex(MinorUnitInput::PATTERN),
                ]),
            CheckboxList::make('free_shipping_carriers')->label(__('campaigns.carriers'))->helperText(__('campaigns.carriers_help'))->columnSpanFull()->columns(3)
                ->options(static fn (): array => DB::table('shipping_carriers')->orderBy('sort_order')->orderBy('name')->pluck('name', 'code_key')->all())
                ->visible(static fn (Get $get): bool => $get('discount_type') === 'free_shipping'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function foreignCurrencies(): array
    {
        return DB::table('currencies')->where('code', '<>', app(BaseCurrency::class)->code())->orderBy('code')->pluck('code', 'code')->all();
    }
}
