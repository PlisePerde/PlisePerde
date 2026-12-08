<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Enums\PromotionKind;
use App\Models\Promotion;
use App\Services\Promotions\CampaignReach;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * What the editor is told before saving: what the campaign meets (BE-02) and, for a very large percentage, a second
 * confirmation (BE-03).
 */
final class PromotionGuardFields
{
    private const int HUNDREDTHS = 100;

    /**
     * @return list<Component|Field>
     */
    public static function components(): array
    {
        return [
            Callout::make(__('order_ops.campaign.reach'))->info()->columnSpanFull()
                ->visible(static fn (?Promotion $record): bool => $record instanceof Promotion && $record->offer_id === null && $record->kind === PromotionKind::Automatic->value)
                ->description(static fn (?Promotion $record): ?string => $record instanceof Promotion ? self::reach($record) : null),
            Callout::make(__('order_ops.campaign.large'))->warning()->columnSpanFull()
                ->visible(static fn (Get $get): bool => self::isLarge($get))
                ->description(static fn (Get $get): string => (string) __(blank($get('usage_limit')) ? 'order_ops.campaign.large_unlimited' : 'order_ops.campaign.large_limited')),
            Checkbox::make('confirm_large')->label(__('order_ops.campaign.large_confirm'))->accepted()->dehydrated(false)->columnSpanFull()
                ->visible(static fn (Get $get): bool => self::isLarge($get)),
        ];
    }

    private static function reach(Promotion $promotion): string
    {
        $reach = app(CampaignReach::class);
        $others = $reach->overlapping($promotion);

        return __('order_ops.campaign.products', ['count' => $reach->productCount($promotion)]).' '.($others === [] ? __('order_ops.campaign.no_overlap') : __('order_ops.campaign.overlap', ['titles' => implode(', ', $others)]));
    }

    private static function isLarge(Get $get): bool
    {
        $percent = str_replace(',', '.', trim((string) $get('discount_percent')));

        // Above 100 % the field's own limit already refuses the value; a confirmation box for it would only add a second, misleading error.
        return $get('discount_type') === 'percent' && ! $get('is_tiered') && is_numeric($percent)
            && bccomp($percent, bcdiv((string) config()->integer('promotions.confirm_above_bp'), (string) self::HUNDREDTHS, 2), 2) >= 0
            && bccomp($percent, '100', 2) <= 0;
    }
}
