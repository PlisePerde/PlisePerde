<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use Illuminate\Support\Facades\DB;

/**
 * The display name of a carrier code ("aras" prints as "Aras Kargo"): every printed document and picker reads it from
 * here, so a raw driver key never reaches a customer, a courier or a settings screen. A code without a carrier row keeps
 * the code itself, except the test driver, which is labelled as one.
 */
final class CarrierNames
{
    /** @var array<string, string>|null names by code, read once per request */
    private ?array $names = null;

    public function of(?string $code): string
    {
        if ($code === null || $code === '') {
            return '—';
        }

        return $this->all()[$code] ?? ($this->isTest($code) ? (string) __('shipping_label.test_carrier') : $code);
    }

    /**
     * @return array<string, string> carrier code => name, the carriers of the shop
     */
    public function all(): array
    {
        return $this->names ??= array_map(strval(...), DB::table('shipping_carriers')->orderBy('sort_order')->orderBy('name')->pluck('name', 'code_key')->all());
    }

    /**
     * Every carrier a screen may offer: the drivers and the manual carriers by their name; the test driver is left out in production.
     *
     * @return array<string, string> carrier code => name
     */
    public function selectable(): array
    {
        $codes = [...array_keys(config()->array('shipping.carriers')), ...config()->array('shipping.manual_delivery_carriers'), ...array_keys($this->all())];

        if (app()->isProduction()) {
            $codes = array_diff($codes, config()->array('shipping.test_carriers'));
        }

        $options = [];

        foreach (array_unique(array_map(strval(...), $codes)) as $code) {
            $options[$code] = $this->of($code);
        }

        return $options;
    }

    private function isTest(string $code): bool
    {
        return in_array($code, config()->array('shipping.test_carriers'), true);
    }
}
