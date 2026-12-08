<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShippingCarriers;

use App\Services\Shipping\RateTrial;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;

/**
 * "What would this parcel cost" against the stored rules, without a cart (DH-02). Nothing is written.
 */
final class RateTrialAction
{
    private const array SIZES = ['length' => 'cm', 'width' => 'cm', 'height' => 'cm', 'weight' => 'kg'];

    /**
     * @param  Closure|null  $carrierId  the carrier being looked at; without one it is chosen in the window
     */
    public static function make(?Closure $carrierId, Closure $zones): Action
    {
        $fields = array_map(static fn (string $name, string $unit): TextInput => TextInput::make($name)->label((string) __('order_ops.rates.trial.'.$name))->suffix($unit)->integer()->minValue(1)->required()->live(onBlur: true), array_keys(self::SIZES), array_values(self::SIZES));

        return Action::make('tryRate')->label(__('order_ops.rates.trial.action'))->color('gray')->modalSubmitAction(false)
            ->visible(static fn (): bool => ShippingCarrierResource::canViewAny())
            ->schema([
                ...($carrierId instanceof Closure ? [] : [Select::make('carrier_id')->label(__('order_ops.shipping_setup.carrier'))->options(static fn (): array => app(RateTrial::class)->carrierChoices())->required()->live()]),
                Select::make('zone_id')->label(__('admin.shipping.zone'))->options($zones)->required()->live(),
                ...$fields,
                TextEntry::make('result')->label(__('order_ops.rates.trial.result'))->state(static function (Get $get) use ($carrierId): string {
                    $typed = array_map(static fn (string $name): mixed => $get($name), ['zone_id', ...array_keys(self::SIZES)]);
                    $carrier = $carrierId instanceof Closure ? $carrierId() : $get('carrier_id');

                    if (array_any([$carrier, ...$typed], static fn (mixed $value): bool => ! is_numeric($value) || (int) $value < 1)) {
                        return (string) __('order_ops.rates.trial.fill');
                    }

                    return app(RateTrial::class)->describe((int) $carrier, ...array_map(intval(...), $typed));
                }),
            ]);
    }
}
