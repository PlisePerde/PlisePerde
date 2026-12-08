<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Settings\ServiceSettings;

/**
 * Combinations that would leave a switched-on service unusable (CW-03): without a product no line can be sold, without a
 * province nobody can book, a notice period past the booking horizon leaves no day, and a sample limit of zero allows none.
 */
final readonly class ServiceSettingRules
{
    private const array PRODUCTS = ['installation_enabled' => 'installation_product_id', 'measurement_enabled' => 'measurement_product_id'];

    public function __construct(private ServiceSettings $settings) {}

    /**
     * @param  list<string>  $changed
     * @param  array<string, mixed>  $submitted
     */
    public function refusal(array $changed, array $submitted): ?string
    {
        $value = fn (string $name): mixed => array_key_exists($name, $submitted) ? $submitted[$name] : $this->settings->{$name};
        $touched = static fn (string ...$names): bool => array_intersect($names, $changed) !== [];

        foreach (self::PRODUCTS as $switch => $product) {
            if ($touched($switch, $product) && $value($switch) && blank($value($product))) {
                return (string) __('settings_rules.service_without_product', ['service' => __('settings_fields.services.'.$switch), 'product' => __('settings_fields.services.'.$product)]);
            }
        }

        if ($touched('installation_product_id', 'measurement_product_id') && filled($value('installation_product_id')) && (string) $value('installation_product_id') === (string) $value('measurement_product_id')) {
            return (string) __('settings_rules.service_same_product');
        }

        if ($touched('installation_enabled', 'measurement_enabled', 'service_provinces') && ($value('installation_enabled') || $value('measurement_enabled')) && (array) $value('service_provinces') === []) {
            return (string) __('settings_rules.service_without_province');
        }

        $horizon = is_numeric($value('booking_horizon_days')) ? (int) $value('booking_horizon_days') : config()->integer('appointments.request_horizon_days');

        if ($touched('appointment_lead_days', 'booking_horizon_days') && is_numeric($value('appointment_lead_days')) && (int) $value('appointment_lead_days') >= $horizon) {
            return (string) __('settings_rules.lead_past_horizon', ['days' => $horizon]);
        }

        return $touched('sample_enabled', 'sample_max_per_order') && $value('sample_enabled') && is_numeric($value('sample_max_per_order')) && (int) $value('sample_max_per_order') < 1
            ? (string) __('settings_rules.sample_limit')
            : null;
    }
}
