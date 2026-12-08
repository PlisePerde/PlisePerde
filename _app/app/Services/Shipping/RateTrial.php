<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Shipping\Parcel;
use App\Services\Localization\Locales;
use App\Services\Localization\MoneyFormatter;
use App\Settings\ShippingSettings;
use App\ValueObjects\Dimensions;
use Illuminate\Support\Facades\DB;

/**
 * One typed parcel against a carrier's stored rules, priced exactly as the shop prices it (DH-02).
 */
final readonly class RateTrial
{
    private const int GRAMS_PER_KG = 1000;

    public function __construct(private RateTablePricing $pricing, private PackageCalculator $packages, private ShippingSettings $settings, private MoneyFormatter $money) {}

    /**
     * @return array<int, string> carrier id => name
     */
    public function carrierChoices(): array
    {
        return DB::table('shipping_carriers')->orderBy('sort_order')->pluck('name', 'id')->map(static fn (mixed $name): string => (string) $name)->all();
    }

    /**
     * @return array<int, string> id of an active zone => its name, or its code while it has none
     */
    public function zoneChoices(): array
    {
        $names = DB::table('zone_translations')->where('locale', app(Locales::class)->default()->code)->pluck('name', 'zone_id');

        return DB::table('zones')->where('is_active', true)->orderBy('sort_order')->pluck('code_key', 'id')->map(static fn (mixed $code, int $id): string => (string) ($names[$id] ?? $code))->all();
    }

    public function describe(int $carrierId, int $zoneId, int $lengthCm, int $widthCm, int $heightCm, int $weightKg): string
    {
        $carrier = DB::table('shipping_carriers')->where('id', $carrierId)->first(['id', 'desi_divisor', 'rounding', 'max_length_mm', 'max_weight_g']);
        $currency = DB::table('zones')->where('id', $zoneId)->value('currency_code');

        if ($carrier === null || ! is_string($currency)) {
            return (string) __('order_ops.rates.trial.fill');
        }

        $divisor = (int) ($carrier->desi_divisor ?? $this->settings->desi_divisor);
        $parcel = new Parcel($lengthCm * Dimensions::MM_PER_CM, $widthCm * Dimensions::MM_PER_CM, $heightCm * Dimensions::MM_PER_CM, $weightKg * self::GRAMS_PER_KG);
        $result = $this->pricing->price($carrier, $zoneId, $currency, $divisor, [$parcel]);
        $desi = (string) __('order_ops.rates.trial.desi', ['desi' => RateTierForm::fromMilli($this->packages->desiMilli($parcel, $divisor)), 'chargeable' => RateTierForm::fromMilli($this->packages->chargeableMilli($parcel, $divisor, (string) $carrier->rounding))]);

        return $result['amount'] === null
            ? $desi.' '.__('order_ops.rates.trial.reasons.'.$result['reason'])
            : $desi.' '.__('order_ops.rates.trial.price', ['basis' => __('admin.shipping.basis_options.'.$result['basis']), 'price' => $this->money->formatMinor($result['amount'], $currency, app()->getLocale())]);
    }
}
