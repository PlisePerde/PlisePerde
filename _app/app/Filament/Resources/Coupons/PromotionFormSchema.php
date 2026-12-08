<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Enums\PromotionStatus;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Models\Promotion;
use App\Services\Pricing\PriceEntry;
use App\Services\Regions\BaseCurrency;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * The fields a coupon and a campaign share, in one order (docs/06-panels/blueprints/admin-campaign.md §8).
 */
final class PromotionFormSchema
{
    /**
     * The wide column holds what the discount is and when it applies; the narrow one its state, period and usage limits.
     *
     * @param  list<Component>  $identity  fields only one of the two records has (the coupon's code)
     */
    public static function layout(Schema $schema, array $identity = []): Schema
    {
        return FormLayout::split($schema, [
            ...($identity === [] ? [] : [FormLayout::card(__('form_layout.cards.general'), $identity)]),
            PromotionTextFields::section(),
            FormLayout::card(__('form_layout.cards.discount'), [...PromotionKindFields::components(), ...PromotionCurrencyFields::components()])
                ->description($identity === [] ? __('campaigns.kind_help') : __('coupon_hints.kind_help')),
            FormLayout::card(__('form_layout.cards.conditions'), [
                TextInput::make('min_subtotal')->label(__('admin.coupons.minimum', ['currency' => app(BaseCurrency::class)->code()]))->helperText(static fn (): string => app(PriceEntry::class)->hint())->numeric()->minValue(0),
                ...PromotionTargetingFields::components(),
            ]),
            FormLayout::card(__('form_layout.cards.scope'), PromotionScopeFields::components()),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Hidden::make('version')->default(1),
                Select::make('status')->label(__('admin_common.status'))->required()->default(PromotionStatus::Draft->value)->options(EnumOptions::for(PromotionStatus::class)),
                Toggle::make('is_combinable')->label(__('admin.coupons.combinable'))->helperText(__('order_ops.campaign.combine_rule')),
                ...PromotionGuardFields::components(),
            ]),
            FormLayout::aside(__('form_layout.cards.schedule'), [
                DateTimePicker::make('starts_at')->label(__('admin.coupons.starts')),
                DateTimePicker::make('ends_at')->label(__('admin.coupons.ends'))->helperText(__('campaigns.endless_hint'))->after('starts_at'),
            ]),
            FormLayout::aside(__('form_layout.cards.usage_limits'), [
                TextInput::make('usage_limit')->label(__('admin.coupons.usage_limit'))->integer()
                    ->minValue(static fn (?Promotion $record): int => max(1, $record instanceof Promotion ? $record->usage_count : 0))
                    ->helperText(static fn (?Promotion $record): ?string => $record instanceof Promotion && $record->usage_count > 0 ? (string) __('coupon_hints.usage_limit_floor', ['used' => $record->usage_count]) : null),
                TextInput::make('per_customer_limit')->label(__('admin.coupons.per_customer'))->integer()->minValue(1)->live(onBlur: true)
                    ->helperText(static fn (Get $get): ?string => filled($get('per_customer_limit')) ? (string) __('coupon_hints.per_customer') : null),
            ]),
        ]);
    }
}
