<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Settings\ShippingSettings;

/**
 * The carrier drivers by code, from `config/shipping.php`. The fake driver never exists in production; a real driver is
 * available only when the shop has switched that carrier on (`shipping.enabled_carriers`).
 */
final readonly class CarrierRegistry
{
    public function __construct(private ShippingSettings $settings) {}

    public function find(string $code): ?ShippingProvider
    {
        $class = config()->array('shipping.carriers')[$code] ?? null;

        if (! is_string($class) || ! $this->usable($code)) {
            return null;
        }

        $driver = app($class);

        return $driver instanceof ShippingProvider ? $driver : null;
    }

    /**
     * @return array<string, ShippingProvider> keyed by carrier code
     */
    public function all(): array
    {
        $drivers = [];

        foreach (array_keys(config()->array('shipping.carriers')) as $code) {
            $driver = $this->find((string) $code);

            if ($driver instanceof ShippingProvider) {
                $drivers[(string) $code] = $driver;
            }
        }

        return $drivers;
    }

    /**
     * Whether the shop has switched this carrier on, so its offers may be sold at checkout (`shipping.enabled_carriers`);
     * the fake carrier counts as on outside production only.
     */
    public function usable(string $code): bool
    {
        if ($code === 'fake') {
            return ! app()->isProduction();
        }

        return in_array($code, $this->settings->enabled_carriers, true);
    }
}
