<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\ShippingCarriers\RateTrialAction;
use App\Filament\Resources\ShippingCarriers\ShippingCarrierResource;
use App\Services\Shipping\RateTrial;
use App\Settings\ShippingSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Number;

/**
 * Shipping settings. The desi divisor changes every shipping price at once, so it is confirmed with an example parcel (CX-01).
 */
final class ShippingSettingsPage extends GroupSettingsPage
{
    use ShowsMenuTabs;

    /** The example parcel of the confirmation, in centimetres. */
    private const array EXAMPLE_PARCEL_CM = [150, 15, 15];

    #[\Override]
    protected static ?string $slug = 'shipping-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    #[\Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('order_ops.shipping_setup.no_carrier'))->warning()->description(__('order_ops.shipping_setup.no_carrier_help'))
                ->visible(static fn (): bool => app(ShippingSettings::class)->enabled_carriers === []),
            $this->settingsForm(),
        ]);
    }

    /**
     * The price rules live on each carrier; a parcel can be tried against them there and here (CX-04).
     *
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            Action::make('openCarriers')->label(__('order_ops.shipping_setup.rules'))->color('gray')
                ->visible(static fn (): bool => ShippingCarrierResource::canViewAny())->url(static fn (): string => ShippingCarrierResource::getUrl('index')),
            RateTrialAction::make(null, static fn (): array => app(RateTrial::class)->zoneChoices()),
        ];
    }

    protected static function group(): string
    {
        return 'shipping';
    }

    #[\Override]
    protected function separateConfirmation(): ?string
    {
        $typed = data_get($this->data, 'shipping.desi_divisor');

        if (! in_array('desi_divisor', $this->typedChanges(self::group()), true) || ! is_numeric($typed) || (int) $typed < 1) {
            return null;
        }

        [$length, $width, $height] = self::EXAMPLE_PARCEL_CM;
        $volume = $length * $width * $height;
        $desi = static fn (int $divisor): string => (string) Number::format($volume / max(1, $divisor), maxPrecision: 2, locale: app()->getLocale());

        return (string) __('settings_flow.desi_example', ['size' => implode(' x ', self::EXAMPLE_PARCEL_CM), 'old' => $desi(app(ShippingSettings::class)->desi_divisor), 'new' => $desi((int) $typed)]);
    }
}
