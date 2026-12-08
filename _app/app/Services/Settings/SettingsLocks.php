<?php

declare(strict_types=1);

namespace App\Services\Settings;

use Illuminate\Support\Facades\DB;

/**
 * Settings the panel shows but never accepts a new value for: the base currency is fixed at installation (order amounts and
 * `ck_orders_fx` depend on it, ADR 0077), old dealer prefixes are added by the system when the prefix changes, and the first
 * dealer number only matters until the first dealer exists, and the developer credit belongs to the developer (CK-025). The form, the form save and the JSON import all ask this class.
 */
final class SettingsLocks
{
    private const array ALWAYS = ['regions.base_currency', 'general.dealer_code_previous_prefixes'];

    private const string DEALER_START = 'general.dealer_number_start';

    public function isLocked(string $key): bool
    {
        if (in_array($key, self::ALWAYS, true) || DeveloperCredit::isCredit($key)) {
            return true;
        }

        return $key === self::DEALER_START && DB::table('users')->whereNotNull('dealer_number')->exists();
    }
}
