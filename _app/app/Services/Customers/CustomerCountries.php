<?php

declare(strict_types=1);

namespace App\Services\Customers;

use Illuminate\Support\Facades\DB;
use Locale;

/**
 * The countries a member can name as their own (MUS-06): the active rows of the `countries` reference table, in the page language.
 */
final readonly class CustomerCountries
{
    /**
     * @return array<string, string> ISO code => name
     */
    public function options(): array
    {
        $names = [];

        foreach (DB::table('countries')->where('is_active', true)->orderBy('code')->pluck('code') as $code) {
            $name = Locale::getDisplayRegion('-'.$code, app()->getLocale());
            $names[(string) $code] = in_array($name, ['', false], true) ? (string) $code : $name;
        }

        asort($names, SORT_LOCALE_STRING);

        return $names;
    }
}
